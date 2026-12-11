<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use SQLite3;
use Throwable;
use ZipArchive;

class ApplicationBackupService
{
    private const FORMAT = 'qasr-e-zauq-backup';

    private const VERSION = 1;

    /** @var array<string> */
    private const ALLOWED_ARCHIVE_FILES = ['manifest.json', 'database.sqlite'];

    public function createBackup(): string
    {
        $directory = $this->backupDirectory();
        $path = $directory.'/qasr-e-zauq-backup-'.now()->format('Y-m-d-His').'-'.bin2hex(random_bytes(4)).'.qez-backup';

        $this->createArchive($path);

        return $path;
    }

    public function restore(UploadedFile $backup): void
    {
        $stagingDirectory = $this->backupDirectory().'/restore-'.bin2hex(random_bytes(8));
        $stagedDatabase = $stagingDirectory.'/database.sqlite';
        $stagedPublicFiles = $stagingDirectory.'/storage-public';
        $databasePath = $this->databasePath();
        $publicPath = $this->publicStoragePath();
        $rollbackDirectory = $this->backupDirectory().'/rollback-'.bin2hex(random_bytes(8));
        $previousDatabase = $rollbackDirectory.'/database.sqlite';
        $previousPublicFiles = $rollbackDirectory.'/storage-public';
        try {
            $this->extractAndValidateArchive($backup->getRealPath(), $stagedDatabase, $stagedPublicFiles);
            $this->createArchive($this->backupDirectory().'/pre-restore-'.now()->format('Y-m-d-His').'.qez-backup');

            File::ensureDirectoryExists(dirname($databasePath));
            File::ensureDirectoryExists($rollbackDirectory);

            DB::disconnect();
            DB::purge();

            if (is_file($databasePath)) {
                File::move($databasePath, $previousDatabase);
            }

            $this->removeSqliteSidecars($databasePath);
            File::move($stagedDatabase, $databasePath);

            if (is_dir($publicPath)) {
                File::moveDirectory($publicPath, $previousPublicFiles);
            }

            File::moveDirectory($stagedPublicFiles, $publicPath);

            DB::reconnect();

            if (Artisan::call('migrate', ['--force' => true]) !== 0) {
                throw new RuntimeException('The restored database could not be upgraded to the current application version.');
            }
        } catch (Throwable $exception) {
            $this->restorePreviousData(
                $databasePath,
                $publicPath,
                $previousDatabase,
                $previousPublicFiles,
            );

            throw $exception;
        } finally {
            File::deleteDirectory($stagingDirectory);
            File::deleteDirectory($rollbackDirectory);
        }
    }

    private function createArchive(string $path): void
    {
        $databasePath = $this->databasePath();

        if (! is_file($databasePath)) {
            throw new RuntimeException('The application database was not found.');
        }

        File::ensureDirectoryExists(dirname($path));

        DB::statement('PRAGMA wal_checkpoint(FULL);');

        $archive = new ZipArchive;
        if ($archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('The backup archive could not be created.');
        }

        try {
            $archive->addFromString('manifest.json', json_encode([
                'format' => self::FORMAT,
                'version' => self::VERSION,
                'created_at' => now()->toIso8601String(),
            ], JSON_THROW_ON_ERROR));

            if (! $archive->addFile($databasePath, 'database.sqlite')) {
                throw new RuntimeException('The database could not be added to the backup archive.');
            }

            $this->addPublicFilesToArchive($archive);
        } catch (Throwable $exception) {
            $archive->close();
            File::delete($path);

            throw $exception;
        }

        if (! $archive->close()) {
            File::delete($path);

            throw new RuntimeException('The backup archive could not be finalized.');
        }
    }

    private function addPublicFilesToArchive(ZipArchive $archive): void
    {
        $publicPath = $this->publicStoragePath();

        if (! is_dir($publicPath)) {
            return;
        }

        foreach (File::allFiles($publicPath) as $file) {
            $relativePath = str_replace('\\', '/', $file->getRelativePathname());

            if ($relativePath === '' || str_contains($relativePath, '../')) {
                throw new RuntimeException('An unsafe storage file path was encountered.');
            }

            if (! $archive->addFile($file->getPathname(), 'storage-public/'.$relativePath)) {
                throw new RuntimeException('A stored application file could not be added to the backup archive.');
            }
        }
    }

    private function extractAndValidateArchive(string|false $source, string $databasePath, string $publicPath): void
    {
        if ($source === false || ! is_file($source)) {
            throw new RuntimeException('The uploaded backup could not be read.');
        }

        $archive = new ZipArchive;
        if ($archive->open($source) !== true) {
            throw new RuntimeException('Choose a complete Qasr E Zauq backup file.');
        }

        try {
            $manifest = json_decode((string) $archive->getFromName('manifest.json'), true, 512, JSON_THROW_ON_ERROR);

            if (($manifest['format'] ?? null) !== self::FORMAT || ($manifest['version'] ?? null) !== self::VERSION) {
                throw new RuntimeException('This file is not a compatible Qasr E Zauq backup.');
            }

            if ($archive->locateName('database.sqlite') === false) {
                throw new RuntimeException('The backup does not contain its database.');
            }

            $totalSize = 0;
            for ($index = 0; $index < $archive->numFiles; $index++) {
                $entry = $archive->statIndex($index);
                $name = $entry['name'] ?? '';
                $size = (int) ($entry['size'] ?? 0);

                if (! $this->isAllowedArchivePath($name)) {
                    throw new RuntimeException('The backup contains an unsupported file.');
                }

                $totalSize += $size;
                if ($totalSize > 1024 * 1024 * 1024) {
                    throw new RuntimeException('The backup is too large to restore safely.');
                }
            }

            File::ensureDirectoryExists(dirname($databasePath));
            File::ensureDirectoryExists($publicPath);

            $this->copyArchiveEntry($archive, 'database.sqlite', $databasePath);

            for ($index = 0; $index < $archive->numFiles; $index++) {
                $entry = $archive->statIndex($index);
                $name = $entry['name'] ?? '';

                if (! str_starts_with($name, 'storage-public/') || str_ends_with($name, '/')) {
                    continue;
                }

                $relativePath = substr($name, strlen('storage-public/'));
                $destination = $publicPath.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
                File::ensureDirectoryExists(dirname($destination));
                $this->copyArchiveEntry($archive, $name, $destination);
            }
        } catch (Throwable $exception) {
            File::deleteDirectory(dirname($databasePath));

            throw $exception;
        } finally {
            $archive->close();
        }

        $this->validateDatabase($databasePath);
    }

    private function isAllowedArchivePath(string $path): bool
    {
        if (in_array($path, self::ALLOWED_ARCHIVE_FILES, true)) {
            return true;
        }

        return str_starts_with($path, 'storage-public/')
            && ! str_starts_with($path, '/')
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\');
    }

    private function copyArchiveEntry(ZipArchive $archive, string $entry, string $destination): void
    {
        $input = $archive->getStream($entry);
        $output = fopen($destination, 'wb');

        if ($input === false || $output === false) {
            if (is_resource($input)) {
                fclose($input);
            }

            if (is_resource($output)) {
                fclose($output);
            }

            throw new RuntimeException('A backup file could not be extracted.');
        }

        try {
            stream_copy_to_stream($input, $output);
        } finally {
            fclose($input);
            fclose($output);
        }
    }

    private function validateDatabase(string $path): void
    {
        if (file_get_contents($path, false, null, 0, 16) !== "SQLite format 3\0") {
            throw new RuntimeException('The backup database is invalid.');
        }

        $database = new SQLite3($path, SQLITE3_OPEN_READONLY);

        try {
            if ($database->querySingle('PRAGMA integrity_check') !== 'ok') {
                throw new RuntimeException('The backup database failed its integrity check.');
            }
        } finally {
            $database->close();
        }
    }

    private function restorePreviousData(
        string $databasePath,
        string $publicPath,
        string $previousDatabase,
        string $previousPublicFiles,
    ): void {
        DB::disconnect();
        DB::purge();

        if (is_file($previousDatabase)) {
            File::delete($databasePath);
            $this->removeSqliteSidecars($databasePath);
            File::move($previousDatabase, $databasePath);
        }

        if (is_dir($previousPublicFiles)) {
            File::deleteDirectory($publicPath);
            File::moveDirectory($previousPublicFiles, $publicPath);
        }

        DB::reconnect();
    }

    private function removeSqliteSidecars(string $databasePath): void
    {
        File::delete([$databasePath.'-wal', $databasePath.'-shm']);
    }

    private function databasePath(): string
    {
        $databasePath = config('nativephp-internal.database_path');

        if (config('app.debug')) {
            $databasePath = database_path('nativephp.sqlite');
        }

        if (! is_string($databasePath) || $databasePath === '') {
            throw new RuntimeException('The application database location is unavailable.');
        }

        return $databasePath;
    }

    private function publicStoragePath(): string
    {
        return Storage::disk('public')->path('');
    }

    private function backupDirectory(): string
    {
        $directory = storage_path('app/backups');
        File::ensureDirectoryExists($directory);

        return $directory;
    }
}
