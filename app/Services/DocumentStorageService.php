<?php

namespace App\Services;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentStorageService
{
    public function store(UploadedFile $file): string
    {
        $extension = $file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin';
        $path = now()->format('Y/m').'/'.Str::uuid().'.'.strtolower($extension);
        $this->disk()->putFileAs('', $file, $path);

        return $path;
    }

    public function download(string $path, string $name, array $headers = [])
    {
        return $this->disk()->download($path, $name, $headers);
    }

    public function delete(string $path): void
    {
        $this->disk()->delete($path);
    }

    private function disk(): FilesystemAdapter
    {
        $tenantKey = (string) auth()->user()->tenant_id;
        $disk = config('documents.disk');

        if ($disk === 's3') {
            config(['filesystems.disks.documents' => array_merge(config('filesystems.disks.s3'), [
                'bucket' => config('documents.s3_bucket_prefix').$tenantKey,
            ])]);
        } else {
            config(['filesystems.disks.documents' => [
                'driver' => 'local',
                'root' => storage_path("app/tenants/{$tenantKey}/documents"),
                'throw' => true,
            ]]);
        }

        Storage::forgetDisk('documents');

        return Storage::disk('documents');
    }
}
