<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use ZipArchive;

class BackupController extends Controller
{
    public function index()
    {
        $tenants = Tenant::query()
            ->orderBy('company')
            ->get(['id', 'company', 'database_name']);

        return view('admin.backups.index', compact('tenants'));
    }

    public function system()
    {
        $databases = [DB::connection('central')->getDatabaseName()];

        foreach (Tenant::query()->get(['company', 'database_name']) as $tenant) {
            $databases[] = $tenant->database_name ?: Str::slug($tenant->company);
        }

        return $this->createBackup(array_unique($databases), 'system-backup');
    }

    public function tenant(Tenant $tenant)
    {
        $database = $tenant->database_name ?: Str::slug($tenant->company);

        return $this->createBackup([$database], 'tenant-' . $tenant->id . '-backup');
    }

    public function code()
    {
        if (! class_exists(ZipArchive::class)) {
            return back()->with('error', __('shared.backup_zip_required'));
        }

        $filename = 'code-backup-' . now()->format('Y-m-d-His') . '.zip';
        $archivePath = storage_path('app/backups/' . $filename);
        File::ensureDirectoryExists(dirname($archivePath));
        $archive = new ZipArchive();

        try {
            if ($archive->open($archivePath, ZipArchive::CREATE) !== true) {
                throw new \RuntimeException(__('shared.backup_archive_failed'));
            }

            $excludedDirectories = ['.git', 'node_modules', 'vendor', 'storage', 'bootstrap/cache', 'public/build'];
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator(base_path(), \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::LEAVES_ONLY,
            );

            foreach ($files as $file) {
                if (! $file->isFile() || $file->isLink()) {
                    continue;
                }

                $path = $file->getPathname();
                $relativePath = str_replace('\\', '/', Str::after($path, base_path() . DIRECTORY_SEPARATOR));

                if ($relativePath === '.env' || str_starts_with($relativePath, '.env.') || collect($excludedDirectories)->contains(fn (string $directory) => $relativePath === $directory || str_starts_with($relativePath, $directory . '/'))) {
                    continue;
                }

                $archive->addFile($path, $relativePath);
            }

            $archive->close();

            return response()->download($archivePath, $filename)->deleteFileAfterSend(true);
        } catch (\Throwable $exception) {
            $archive->close();
            File::delete($archivePath);

            report($exception);

            return back()->with('error', __('shared.code_backup_failed'));
        }
    }

    private function createBackup(array $databases, string $prefix)
    {
        if (! class_exists(ZipArchive::class)) {
            return back()->with('error', __('shared.backup_zip_required'));
        }

        $directory = storage_path('app/backups/' . Str::uuid());
        File::ensureDirectoryExists($directory);

        try {
            foreach ($databases as $database) {
                $this->dumpDatabase($database, $directory . DIRECTORY_SEPARATOR . $database . '.sql');
            }

            $filename = $prefix . '-' . now()->format('Y-m-d-His') . '.zip';
            $archivePath = storage_path('app/backups/' . $filename);
            $archive = new ZipArchive();

            if ($archive->open($archivePath, ZipArchive::CREATE) !== true) {
                throw new \RuntimeException(__('shared.backup_archive_failed'));
            }

            foreach ($databases as $database) {
                $archive->addFile($directory . DIRECTORY_SEPARATOR . $database . '.sql', $database . '.sql');
            }

            $archive->close();
            File::deleteDirectory($directory);

            return response()->download($archivePath, $filename)->deleteFileAfterSend(true);
        } catch (\Throwable $exception) {
            File::deleteDirectory($directory);

            report($exception);

            return back()->with('error', __('shared.backup_failed'));
        }
    }

    private function dumpDatabase(string $database, string $path): void
    {
        $connection = config('database.connections.central');
        $command = [
            env('MYSQLDUMP_BINARY', 'mysqldump'),
            '--host=' . $connection['host'],
            '--port=' . $connection['port'],
            '--user=' . $connection['username'],
            '--single-transaction',
            '--routines',
            '--events',
            '--default-character-set=' . $connection['charset'],
            '--result-file=' . $path,
            $database,
        ];

        if (! empty($connection['unix_socket'])) {
            $command[] = '--socket=' . $connection['unix_socket'];
        }

        $process = new Process($command, null, ['MYSQL_PWD' => $connection['password']]);
        $process->setTimeout(null);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new \RuntimeException($process->getErrorOutput() ?: $process->getOutput());
        }
    }
}
