<?php

declare(strict_types=1);

namespace App\Http\Controllers\Otl;

use App\Enums\OtlKind;
use App\Enums\OtlStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Otl\AnswerOtlRequest;
use App\Http\Requests\Otl\OpenOtlLinkRequest;
use App\Http\Requests\Otl\OtlTransferRequest;
use App\Http\Requests\Otl\StartOtlGuestUploadRequest;
use App\Models\OtlFile;
use App\Models\OtlSecret;
use App\Services\Otl\OtlFileStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class OtlPublicController extends Controller
{
    public function link(string $token): Response
    {
        $secret = OtlSecret::where('token', $token)->where('kind', OtlKind::Link)->withCount('files')->first();
        $status = $secret?->status();

        return $this->private(response()->view('otl.public.link', [
            'secret' => in_array($status, [OtlStatus::Open, OtlStatus::Downloading], true) ? $secret : null,
            'status' => $status,
            'token' => $token,
        ]));
    }

    public function open(OpenOtlLinkRequest $request, string $token): JsonResponse
    {
        $maxAttempts = (int) config('otl.max_failed_attempts');
        [$response] = DB::transaction(function () use ($request, $token, $maxAttempts): array {
            $secret = OtlSecret::where('token', $token)->where('kind', OtlKind::Link)->lockForUpdate()->first();

            if (! $secret || $secret->status() !== OtlStatus::Open) {
                return [$this->gone($secret?->status())];
            }

            if (! hash_equals((string) $secret->auth_hash, hash('sha256', $request->proofBytes()))) {
                $secret->increment('failed_attempts');

                if ($secret->failed_attempts >= $maxAttempts) {
                    $secret->destroyContent(OtlSecret::REASON_LOCKED);

                    return [$this->gone(OtlStatus::Locked)];
                }

                $left = $maxAttempts - $secret->failed_attempts;

                return [response()->json(['message' => $secret->has_password ? "Das Passwort ist falsch. Noch {$left} Versuch(e), danach wird der Inhalt gelöscht." : "Der Link ist unvollständig oder falsch. Noch {$left} Versuch(e), danach wird der Inhalt gelöscht."], 403)];
            }

            $payload = (string) $secret->payload;
            if (! $secret->files()->exists()) {
                $secret->destroyContent(OtlSecret::REASON_OPENED);

                return [response()->json(['payload' => $payload])];
            }

            $downloadToken = Str::random(48);
            $secret->forceFill([
                'opened_at' => now(),
                'download_until' => now()->addHours((int) config('otl.files.download_window_hours')),
                'download_token_hash' => hash('sha256', $downloadToken),
            ])->save();

            return [response()->json($this->downloadInfo($secret) + ['download_token' => $downloadToken])];
        });

        return $this->private($response);
    }

    public function resume(OtlTransferRequest $request, string $token): JsonResponse
    {
        return $this->private(response()->json($this->downloadInfo($this->downloading($token, $request->transferToken()))));
    }

    public function downloadTargets(OtlTransferRequest $request, string $token, OtlFile $file, OtlFileStore $store): JsonResponse
    {
        $secret = $this->downloading($token, $request->transferToken());
        abort_unless($file->otl_secret_id === $secret->getKey(), 404);

        return $this->private(response()->json(['targets' => $store->downloadTargets($file, $request->fromChunk(), $request->chunkCount())]));
    }

    public function done(OtlTransferRequest $request, string $token): JsonResponse
    {
        $this->downloading($token, $request->transferToken())->destroyContent(OtlSecret::REASON_OPENED);

        return $this->private(response()->json(['message' => 'Die Dateien wurden auf dem Server gelöscht.']));
    }

    public function request(string $token): Response
    {
        $secret = OtlSecret::where('token', $token)->where('kind', OtlKind::Request)->with('user')->first();

        return $this->private(response()->view('otl.public.request', [
            'secret' => $secret?->status() === OtlStatus::Waiting ? $secret : null,
            'status' => $secret?->status(),
            'transfer' => OtlUploadController::transferSettings(),
        ]));
    }

    public function answer(AnswerOtlRequest $request, string $token): JsonResponse
    {
        $response = DB::transaction(function () use ($request, $token): JsonResponse {
            $secret = OtlSecret::where('token', $token)->where('kind', OtlKind::Request)->lockForUpdate()->first();
            if (! $secret || $secret->status() !== OtlStatus::Waiting) {
                return $this->gone($secret?->status());
            }
            if ($this->uploadRunning($secret)) {
                return response()->json(['message' => 'Für diesen Link läuft bereits eine Antwort mit Dateien.'], 409);
            }

            app(OtlFileStore::class)->deleteFiles($secret);
            $secret->forceFill(['payload' => $request->validated('payload'), 'submitted_at' => now(), 'expires_at' => now()->addDays((int) config('otl.answer_retention_days'))])->save();

            return response()->json(['message' => 'Vielen Dank, Ihre Angaben wurden verschlüsselt übermittelt.'], 201);
        });

        return $this->private($response);
    }

    public function startUpload(StartOtlGuestUploadRequest $request, string $token, OtlFileStore $store): JsonResponse
    {
        $response = DB::transaction(function () use ($request, $token, $store): JsonResponse {
            $secret = OtlSecret::where('token', $token)->where('kind', OtlKind::Request)->lockForUpdate()->first();
            if (! $secret || $secret->status() !== OtlStatus::Waiting) {
                return $this->gone($secret?->status());
            }
            if ($secret->upload_started_at !== null && OtlSecret::tokenMatches($secret->upload_token_hash, $request->validated('token'))) {
                return response()->json(['upload_token' => $request->validated('token'), 'files' => $secret->files()->get()->map(OtlUploadController::fileInfo(...))->all()]);
            }
            if ($this->uploadRunning($secret)) {
                return response()->json(['message' => 'Für diesen Link läuft bereits eine Antwort mit Dateien.'], 409);
            }

            $store->deleteFiles($secret);
            $uploadToken = Str::random(48);
            $secret->forceFill(['payload' => $request->validated('payload'), 'upload_started_at' => now(), 'upload_token_hash' => hash('sha256', $uploadToken)])->save();
            $store->createFiles($secret, $request->fileSizes());

            return response()->json(['upload_token' => $uploadToken, 'files' => $secret->files()->get()->map(OtlUploadController::fileInfo(...))->all()], 201);
        });

        return $this->private($response);
    }

    public function uploadTargets(OtlTransferRequest $request, string $token, OtlFile $file, OtlFileStore $store): JsonResponse
    {
        $this->guestUpload($token, $request->transferToken(), $file);

        return $this->private(response()->json(['targets' => $store->uploadTargets($file, $request->fromChunk(), $request->chunkCount())]));
    }

    public function uploadComplete(OtlTransferRequest $request, string $token, OtlFile $file, OtlFileStore $store): JsonResponse
    {
        $this->guestUpload($token, $request->transferToken(), $file);
        $store->complete($file, $request->uptoChunk());

        return $this->private(response()->json(OtlUploadController::fileInfo($file->refresh())));
    }

    public function finishUpload(OtlTransferRequest $request, string $token, OtlFileStore $store): JsonResponse
    {
        $secret = $this->guestUpload($token, $request->transferToken());
        abort_unless($store->allComplete($secret), 409, 'Es fehlen noch Teile der Dateien.');
        $secret->forceFill(['submitted_at' => now(), 'upload_token_hash' => null, 'expires_at' => now()->addDays((int) config('otl.answer_retention_days'))])->save();

        return $this->private(response()->json(['message' => 'Vielen Dank, Ihre Angaben und Dateien wurden verschlüsselt übermittelt.']));
    }

    public static function unavailableMessage(?OtlStatus $status): string
    {
        return match ($status) {
            OtlStatus::Opened => 'Dieser Link wurde bereits abgerufen. Der Inhalt ist gelöscht.',
            OtlStatus::Downloading => 'Dieser Link wurde bereits geöffnet. Die Dateien kann nur noch der Empfänger in dem Browser herunterladen, in dem er den Link geöffnet hat.',
            OtlStatus::Answered => 'Auf diesen Link wurde bereits geantwortet.',
            OtlStatus::Expired => 'Dieser Link ist abgelaufen. Der Inhalt ist gelöscht.',
            OtlStatus::Locked => 'Dieser Link wurde nach zu vielen Fehlversuchen gesperrt. Der Inhalt ist gelöscht.',
            OtlStatus::Deleted => 'Dieser Link wurde vom Absender gelöscht.',
            OtlStatus::Uploading => 'Dieser Link ist noch nicht bereit – die Dateien werden noch hochgeladen.',
            default => 'Dieser Link existiert nicht.',
        };
    }

    /** @return array{payload: string, download_until: string, files: list<array<string, int>>} */
    private function downloadInfo(OtlSecret $secret): array
    {
        return ['payload' => (string) $secret->payload, 'download_until' => $secret->download_until->timezone(config('app.timezone'))->format('d.m.Y H:i'), 'files' => $secret->files()->get()->map(OtlUploadController::fileInfo(...))->all()];
    }

    private function downloading(string $token, ?string $downloadToken): OtlSecret
    {
        $secret = OtlSecret::where('token', $token)->where('kind', OtlKind::Link)->first();
        abort_unless($secret && $secret->status() === OtlStatus::Downloading, 410, self::unavailableMessage($secret?->status()));
        abort_unless(OtlSecret::tokenMatches($secret->download_token_hash, $downloadToken), 403, 'Die Dateien können nur in dem Browser geladen werden, in dem der Link geöffnet wurde.');

        return $secret;
    }

    private function guestUpload(string $token, ?string $uploadToken, ?OtlFile $file = null): OtlSecret
    {
        $secret = OtlSecret::where('token', $token)->where('kind', OtlKind::Request)->first();
        abort_unless($secret && $secret->status() === OtlStatus::Waiting && $secret->upload_started_at !== null, 410, self::unavailableMessage($secret?->status()));
        abort_unless(OtlSecret::tokenMatches($secret->upload_token_hash, $uploadToken), 403, 'Der Upload gehört zu einem anderen Browser.');
        abort_unless($file === null || $file->otl_secret_id === $secret->getKey(), 404);

        return $secret;
    }

    private function uploadRunning(OtlSecret $secret): bool
    {
        return $secret->upload_started_at !== null && $secret->upload_started_at->gt(now()->subHours((int) config('otl.files.upload_timeout_hours')));
    }

    private function gone(?OtlStatus $status): JsonResponse
    {
        return response()->json(['message' => self::unavailableMessage($status)], 410);
    }

    private function private(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, max-age=0');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
