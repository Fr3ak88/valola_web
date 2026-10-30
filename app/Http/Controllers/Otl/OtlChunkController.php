<?php

declare(strict_types=1);

namespace App\Http\Controllers\Otl;

use App\Enums\OtlKind;
use App\Enums\OtlStatus;
use App\Http\Controllers\Controller;
use App\Models\OtlFile;
use App\Services\Otl\OtlFileStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OtlChunkController extends Controller
{
    public function put(Request $request, OtlFile $file, int $chunk, OtlFileStore $store): Response|JsonResponse
    {
        $secret = $file->secret;
        $uploading = $secret->status() === OtlStatus::Uploading || ($secret->kind === OtlKind::Request && $secret->status() === OtlStatus::Waiting && $secret->upload_started_at !== null);
        abort_unless($uploading, 409, 'Der Upload ist abgeschlossen oder abgelaufen.');

        try {
            $store->receive($file, $chunk, $request->getContent(true), (int) $request->header('Content-Length'));
        } catch (ValidationException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->noContent();
    }

    public function get(OtlFile $file, int $chunk, OtlFileStore $store): StreamedResponse
    {
        abort_unless(in_array($file->secret->status(), [OtlStatus::Downloading, OtlStatus::Answered], true), 410);

        return $store->stream($file, $chunk);
    }
}
