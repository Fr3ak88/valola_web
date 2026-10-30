<?php

declare(strict_types=1);

namespace App\Http\Controllers\Otl;

use App\Enums\OtlKind;
use App\Enums\OtlStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Otl\OtlTransferRequest;
use App\Models\OtlFile;
use App\Models\OtlSecret;
use App\Services\Otl\OtlFileStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OtlUploadController extends Controller
{
    public function show(Request $request, OtlSecret $secret): JsonResponse
    {
        $this->authorizeUpload($request, $secret);

        return response()->json(['files' => $secret->files()->get()->map(self::fileInfo(...))->all()]);
    }

    public function targets(OtlTransferRequest $request, OtlSecret $secret, OtlFile $file, OtlFileStore $store): JsonResponse
    {
        $this->authorizeUpload($request, $secret, $file);

        return response()->json(['targets' => $store->uploadTargets($file, $request->fromChunk(), $request->chunkCount())]);
    }

    public function complete(OtlTransferRequest $request, OtlSecret $secret, OtlFile $file, OtlFileStore $store): JsonResponse
    {
        $this->authorizeUpload($request, $secret, $file);
        $store->complete($file, $request->uptoChunk());

        return response()->json(self::fileInfo($file->refresh()));
    }

    public function finalize(Request $request, OtlSecret $secret, OtlFileStore $store): JsonResponse
    {
        $this->authorizeUpload($request, $secret);
        abort_unless($store->allComplete($secret), 409, 'Es fehlen noch Teile der Dateien.');

        $secret->forceFill(['upload_completed_at' => now(), 'expires_at' => now()->addMinutes((int) $secret->valid_minutes)])->save();

        return response()->json(['url' => $secret->publicUrl(), 'expires_at' => $secret->expires_at->timezone(config('app.timezone'))->format('d.m.Y H:i')]);
    }

    /** @return array{id: int, position: int, size: int, chunk_size: int, chunk_count: int, chunks_uploaded: int} */
    public static function fileInfo(OtlFile $file): array
    {
        return ['id' => $file->getKey(), 'position' => $file->position, 'size' => $file->size, 'chunk_size' => $file->chunk_size, 'chunk_count' => $file->chunk_count, 'chunks_uploaded' => $file->chunks_uploaded];
    }

    /** @return array{chunk_size: int, max_file_bytes: int, max_files: int, targets_per_request: int} */
    public static function transferSettings(): array
    {
        return ['chunk_size' => (int) config('otl.files.chunk_size'), 'max_file_bytes' => (int) config('otl.files.max_file_bytes'), 'max_files' => (int) config('otl.files.max_files'), 'targets_per_request' => (int) config('otl.files.targets_per_request')];
    }

    private function authorizeUpload(Request $request, OtlSecret $secret, ?OtlFile $file = null): void
    {
        abort_unless($secret->kind === OtlKind::Link && $secret->user_id === $request->user()->getKey(), 403);
        abort_unless($file === null || $file->otl_secret_id === $secret->getKey(), 404);
        abort_unless($secret->status() === OtlStatus::Uploading, 409, 'Der Upload ist abgeschlossen oder abgelaufen.');
    }
}
