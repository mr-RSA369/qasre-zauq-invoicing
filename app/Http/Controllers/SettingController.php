<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\EventType;
use App\Models\Hall;
use App\Services\ApplicationBackupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SettingController extends Controller
{
    public function index()
    {
        $setting = AppSetting::first() ?? new AppSetting;
        $eventTypes = EventType::orderBy('name')->get();
        $halls = Hall::orderBy('name')->get();

        return view('settings.index', compact('setting', 'eventTypes', 'halls'));
    }

    // public function update(Request $request)
    // {
    //     $data = $request->validate([
    //         'company_name' => 'required|string|max:255',
    //         'phone' => 'nullable|string|max:50',
    //         'email' => 'nullable|email|max:255',
    //         'address' => 'nullable|string|max:500',
    //         'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:5120'],
    //     ]);

    //     $setting = AppSetting::first() ?? new AppSetting;

    //     if ($request->hasFile('logo')) {
    //         if (str_starts_with((string) $setting->logo, 'logos/')) {
    //             Storage::disk('public')->delete($setting->logo);
    //         }

    //         $upload = $request->file('logo');
    //         $filename = 'logo-'.now()->format('YmdHis').'-'.bin2hex(random_bytes(4)).'.'.$upload->extension();
    //         $storedPath = $upload->storeAs('logos', $filename, 'public');

    //         if (! $storedPath) {
    //             return back()->withErrors(['logo' => 'The logo could not be saved.'])->withInput();
    //         }

    //         $data['logo'] = $storedPath;
    //     } else {
    //         unset($data['logo']);
    //     }

    //     $setting->fill($data);
    //     $setting->save();

    //     return back()->with('success', 'Settings saved successfully.');
    // }


public function update(Request $request)
{
    $data = $request->validate([
        'company_name' => 'required|string|max:255',
        'phone' => 'nullable|string|max:50',
        'email' => 'nullable|email|max:255',
        'address' => 'nullable|string|max:500',
        'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:5120'],
    ]);

    $setting = AppSetting::first() ?? new AppSetting;

    $oldLogo = $setting->logo;
    $newLogo = null;

    if ($request->hasFile('logo')) {
        $upload = $request->file('logo');

        if (! $upload || ! $upload->isValid()) {
            return back()
                ->withErrors(['logo' => 'The uploaded image is invalid. Please select it again.'])
                ->withInput();
        }

        $disk = Storage::disk('public');

        try {
            // Ensure the persistent logo directory exists.
            $logoDirectory = $disk->path('logos');

            File::ensureDirectoryExists($logoDirectory);

            // Check write permissions.
            if (! is_writable($logoDirectory)) {
                throw new \RuntimeException(
                    'Logo directory is not writable: '.$logoDirectory
                );
            }

            // Generate a unique filename.
            $filename = 'logo-'.now()->format('YmdHis')
                .'-'.bin2hex(random_bytes(4))
                .'.'.$upload->extension();

            // Store the new logo.
            $newLogo = $upload->storeAs(
                'logos',
                $filename,
                'public'
            );

            if (! $newLogo) {
                throw new \RuntimeException(
                    'Laravel failed to store the logo. Storage path: '.$disk->path('')
                );
            }

            // Save company settings and the new logo path.
            $data['logo'] = $newLogo;

            $setting->fill($data);
            $setting->save();

            // Delete previous managed logo only after successful save.
            if (
                $oldLogo &&
                str_starts_with($oldLogo, 'logos/') &&
                $oldLogo !== $newLogo
            ) {
                $disk->delete($oldLogo);
            }

        } catch (Throwable $exception) {

            // Remove the newly uploaded file if saving settings failed.
            if ($newLogo) {
                $disk->delete($newLogo);
            }

            Log::error('Qasr E Zauq logo upload failed', [
                'message' => $exception->getMessage(),
                'storage_path' => $disk->path(''),
                'logo_directory' => $disk->path('logos'),
                'directory_exists' => is_dir($disk->path('logos')),
                'directory_writable' => is_writable($disk->path('logos')),
                'upload_error' => $upload->getError(),
                'upload_error_message' => $upload->getErrorMessage(),
            ]);

            report($exception);

            return back()
                ->withErrors([
                    'logo' => 'Logo upload failed. Please check application storage permissions or contact support.',
                ])
                ->withInput();
        }

    } else {
        unset($data['logo']);

        $setting->fill($data);
        $setting->save();
    }

    return back()->with('success', 'Settings saved successfully.');
}


    public function logo()
    {
        $setting = AppSetting::first();

        if (! $setting || ! $setting->logo) {
            abort(404);
        }

        if (str_starts_with($setting->logo, 'logos/') && Storage::disk('public')->exists($setting->logo)) {
            $mime = Storage::disk('public')->mimeType($setting->logo) ?: 'application/octet-stream';

            return response(Storage::disk('public')->get($setting->logo), 200, [
                'Content-Type' => $mime,
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
            ]);
        }

        $path = public_path($setting->logo);

        if (! is_file($path)) {
            abort(404);
        }

        return response()->file($path);
    }

    public function backupDatabase(ApplicationBackupService $backups)
    {
        try {
            $backupPath = $backups->createBackup();

            return response()->download($backupPath, basename($backupPath))->deleteFileAfterSend();
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['database' => 'The complete backup could not be created.']);
        }
    }

    public function restoreDatabase(Request $request, ApplicationBackupService $backups)
    {
        $request->validate([
            'database_file' => ['required', 'file', 'max:512000'],
        ]);

        try {
            $backups->restore($request->file('database_file'));

            return back()->with('success', 'Complete backup restored successfully.');
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['database' => 'The backup could not be restored. Your existing data was kept unchanged.']);
        }
    }
}
