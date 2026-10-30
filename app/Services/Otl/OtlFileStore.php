<?php

declare(strict_types=1);

namespace App\Services\Otl;

use App\Models\OtlFile;
use App\Models\OtlSecret;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OtlFileStore
{
    public function disk(): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk((string) config('otl.files.disk'));

        return $disk;
    }

    public function chunkSize(): int
    {
        return (int) config('otl.files.chunk_size');
    }

    public function direct(): bool
    {
        return config('filesystems.disks.'.config('otl.files.disk').'.driver') === 's3';
    }

    /**
     * @param  list<int>  $sizes
     * @return Collection<int, OtlFile>
     *
     * @throws ValidationException
     */
    public function createFiles(OtlSecret $secret, array $sizes): Collection
    {
        $total = array_sum($sizes);
        $this->assertQuota($total);

        $files = collect($sizes)->values()->map(fn (int $size, int $position): OtlFile => $secret->files()->create([
            'position' => $position,
            'size' => $size,
            'chunk_size' => $this->chunkSize(),
            'chunk_count' => OtlFile::chunksFor($size, $this->chunkSize()),
        ]));

        $secret->forceFill(['bytes' => $total])->save();

        return $files;
    }

    /** @throws ValidationException */
    public function assertQuota(int $bytes): void
    {
        $quota = (int) config('otl.files.tenant_quota_bytes');

        if ($quota > 0 && $this->usedBytes() + $bytes > $quota) {
            throw ValidationException::withMessages(['files' => sprintf(
                'Der Speicher für OneTimeLink-Dateien reicht nicht: %s von %s belegt, benötigt werden weitere %s.',
                self::formatBytes($this->usedBytes()),
                self::formatBytes($quota),
                self::formatBytes($bytes),
            )]);
        }
    }

    public function usedBytes(): int
    {
        return (int) OtlSecret::query()->whereNull('destroyed_at')->sum('bytes');
    }

    /**
     * @return list<array{chunk: int, method: string, url: string, headers: array<string, string>}>
     */
    public function uploadTargets(OtlFile $file, int $from, int $count): array
    {
        $expires = now()->addMinutes((int) config('otl.files.transfer_url_minutes'));
        $targets = [];

        foreach ($this->range($file, $from, $count) as $chunk) {
            if ($this->direct()) {
                $upload = $this->disk()->temporaryUploadUrl($this->path($file, $chunk), $expires);
                $targets[] = ['chunk' => $chunk, 'method' => 'PUT', 'url' => $upload['url'], 'headers' => $this->flattenHeaders($upload['headers'] ?? [])];

                continue;
            }

            $targets[] = [
                'chunk' => $chunk,
                'method' => 'PUT',
                'url' => tenant()->url(URL::temporarySignedRoute('otl.chunk.put', $expires, ['file' => $file->getKey(), 'chunk' => $chunk], absolute: false)),
                'headers' => [],
            ];
        }

        return $targets;
    }

    /** @return list<array{chunk: int, url: string}> */
    public function downloadTargets(OtlFile $file, int $from, int $count): array
    {
        $expires = now()->addMinutes((int) config('otl.files.transfer_url_minutes'));
        $targets = [];

        foreach ($this->range($file, $from, $count) as $chunk) {
            $targets[] = [
                'chunk' => $chunk,
                'url' => $this->direct()
                    ? $this->disk()->temporaryUrl($this->path($file, $chunk), $expires)
                    : tenant()->url(URL::temporarySignedRoute('otl.chunk.get', $expires, ['file' => $file->getKey(), 'chunk' => $chunk], absolute: false)),
            ];
        }

        return $targets;
    }

    /**
     * @param  resource  $stream
     *
     * @throws ValidationException
     */
    public function receive(OtlFile $file, int $chunk, $stream, int $length): void
    {
        if ($chunk < $file->chunks_uploaded || $chunk >= $file->chunk_count) {
            throw ValidationException::withMessages(['chunk' => 'Dieser Abschnitt der Datei wird nicht (mehr) erwartet.']);
        }

        if ($length !== $file->encryptedChunkSize($chunk)) {
            throw ValidationException::withMessages(['chunk' => 'Der Abschnitt hat nicht die erwartete Größe.']);
        }

        $this->disk()->writeStream($this->path($file, $chunk), $stream);
    }

    /** @throws ValidationException */
    public function complete(OtlFile $file, int $upto): void
    {
        $upto = min($upto, $file->chunk_count);

        for ($chunk = $file->chunks_uploaded; $chunk < $upto; $chunk++) {
            $path = $this->path($file, $chunk);

            if (! $this->disk()->exists($path) || $this->disk()->size($path) !== $file->encryptedChunkSize($chunk)) {
                $upto = $chunk;

                break;
            }
        }

        if ($upto > $file->chunks_uploaded) {
            $file->forceFill([
                'chunks_uploaded' => $upto,
                'completed_at' => $upto >= $file->chunk_count ? now() : null,
            ])->save();
        }
    }

    public function allComplete(OtlSecret $secret): bool
    {
        return $secret->files()->get()->every(fn (OtlFile $file): bool => $file->isComplete());
    }

    public function stream(OtlFile $file, int $chunk): StreamedResponse
    {
        abort_unless($chunk < $file->chunks_uploaded, 404);

        return $this->disk()->response($this->path($file, $chunk), null, [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function deleteFiles(OtlSecret $secret): void
    {
        if (! $secret->files()->exists()) {
            return;
        }

        $this->disk()->deleteDirectory($this->directory($secret));
        $secret->files()->delete();
    }

    public static function formatBytes(int $bytes): string
    {
        $units = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
        $power = $bytes > 0 ? min((int) floor(log($bytes, 1024)), count($units) - 1) : 0;

        return number_format($bytes / 1024 ** $power, $power > 0 ? 1 : 0, ',', '.').' '.$units[$power];
    }

    private function directory(OtlSecret $secret): string
    {
        return 'otl/'.tenant()->getTenantKey().'/'.$secret->getKey();
    }

    private function path(OtlFile $file, int $chunk): string
    {
        return $this->directory($file->secret).'/'.$file->position.'/'.$chunk;
    }

    /** @return list<int> */
    private function range(OtlFile $file, int $from, int $count): array
    {
        $count = min($count, (int) config('otl.files.targets_per_request'));
        $to = min($from + $count, $file->chunk_count);

        return $from < $to ? range($from, $to - 1) : [];
    }

    /**
     * @param  array<string, string|list<string>>  $headers
     * @return array<string, string>
     */
    private function flattenHeaders(array $headers): array
    {
        return collect($headers)
            ->reject(fn (string|array $value, string $name): bool => strcasecmp($name, 'host') === 0)
            ->map(fn (string|array $value): string => is_array($value) ? implode(', ', $value) : $value)
            ->all();
    }
}
