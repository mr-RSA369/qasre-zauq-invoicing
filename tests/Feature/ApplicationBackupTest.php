<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Hall;
use App\Models\ServiceDescription;
use App\Models\TermsTemplate;
use App\Models\TermsTemplatePoint;
use App\Services\ApplicationBackupService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class ApplicationBackupTest extends TestCase
{
    private string $temporaryDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->temporaryDirectory = storage_path('framework/testing/application-backup-'.bin2hex(random_bytes(8)));
        $databasePath = $this->temporaryDirectory.'/database/database.sqlite';
        $publicPath = $this->temporaryDirectory.'/storage/app/public';

        File::ensureDirectoryExists(dirname($databasePath));
        touch($databasePath);

        $this->app->useStoragePath($this->temporaryDirectory.'/storage');

        config([
            'app.debug' => false,
            'database.default' => 'nativephp',
            'database.connections.nativephp' => [
                'driver' => 'sqlite',
                'database' => $databasePath,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'filesystems.disks.public.root' => $publicPath,
            'nativephp-internal.database_path' => $databasePath,
        ]);

        Storage::forgetDisk('public');
        DB::purge('nativephp');
        DB::reconnect('nativephp');
        Artisan::call('migrate:fresh', ['--database' => 'nativephp', '--force' => true]);
    }

    protected function tearDown(): void
    {
        DB::disconnect('nativephp');
        File::deleteDirectory($this->temporaryDirectory);
        $this->app->useStoragePath(base_path('storage'));

        parent::tearDown();
    }

    public function test_complete_backup_and_restore_preserves_database_records_and_company_files(): void
    {
        $customer = Customer::create(['name' => 'Restored Customer', 'phone' => '03001234567']);
        ServiceDescription::create(['name' => 'Complete Catering', 'description' => 'Food and service']);
        Hall::create(['name' => 'Royal Hall', 'capacity' => 350]);
        EventType::create(['name' => 'Wedding']);
        $template = TermsTemplate::create(['name' => 'Standard Terms']);
        TermsTemplatePoint::create([
            'terms_template_id' => $template->id,
            'point' => 'Advance payment is non-refundable.',
            'sort_order' => 1,
        ]);
        AppSetting::create([
            'company_name' => 'Qasr E Zauq',
            'phone' => '03007654321',
            'address' => 'Karachi',
            'logo' => 'logos/company-logo.png',
        ]);
        Storage::disk('public')->put('logos/company-logo.png', 'company logo file');

        $backups = app(ApplicationBackupService::class);
        $backupPath = $backups->createBackup();

        $archive = new ZipArchive;
        $this->assertTrue($archive->open($backupPath) === true);
        $this->assertNotFalse($archive->locateName('database.sqlite'));
        $this->assertNotFalse($archive->locateName('storage-public/logos/company-logo.png'));
        $archive->close();

        Customer::query()->delete();
        ServiceDescription::query()->delete();
        Hall::query()->delete();
        EventType::query()->delete();
        TermsTemplate::query()->delete();
        AppSetting::query()->delete();
        Storage::disk('public')->deleteDirectory('logos');

        $backups->restore(new UploadedFile($backupPath, basename($backupPath), 'application/zip', null, true));

        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'name' => 'Restored Customer']);
        $this->assertDatabaseHas('service_descriptions', ['name' => 'Complete Catering']);
        $this->assertDatabaseHas('halls', ['name' => 'Royal Hall', 'capacity' => 350]);
        $this->assertDatabaseHas('event_types', ['name' => 'Wedding']);
        $this->assertDatabaseHas('terms_templates', ['id' => $template->id, 'name' => 'Standard Terms']);
        $this->assertDatabaseHas('terms_template_points', ['terms_template_id' => $template->id, 'sort_order' => 1]);
        $this->assertDatabaseHas('app_settings', ['company_name' => 'Qasr E Zauq', 'logo' => 'logos/company-logo.png']);
        $this->assertSame('company logo file', Storage::disk('public')->get('logos/company-logo.png'));
    }
}
