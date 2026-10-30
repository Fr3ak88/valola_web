<?php

declare(strict_types=1);

namespace App\Http\Controllers\Otl;

use App\Enums\OtlKind;
use App\Enums\OtlStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Otl\OtlTransferRequest;
use App\Http\Requests\Otl\StoreOtlGuestRequest;
use App\Models\OtlFile;
use App\Models\OtlSecret;
use App\Services\Otl\OtlFileStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OtlRequestController extends Controller
{
    public function create(): View
    {
        return view('otl.requests.create', ['expiry' => config('otl.request_expiry'), 'expiryDefault' => config('otl.request_expiry_default')]);
    }

    public function store(StoreOtlGuestRequest $request): JsonResponse
    {
        $secret = OtlSecret::create([
            'kind' => OtlKind::Request, 'token' => OtlSecret::newToken(), 'user_id' => $request->user()->getKey(),
            'label' => $request->validated('label'), 'guest_message' => $request->validated('guest_message'),
            'public_key' => $request->validated('public_key'), 'notify' => $request->boolean('notify'),
            'expires_at' => now()->addMinutes((int) $request->validated('expires_in')),
        ]);

        return response()->json([
            'id' => $secret->getKey(), 'guest_url' => $secret->publicUrl(),
            'pickup_url' => tenant()->url(route('otl.encrypted.requests.show', $secret, absolute: false)),
            'expires_at' => $secret->expires_at->timezone(config('app.timezone'))->format('d.m.Y H:i'),
        ], 201);
    }

    public function show(Request $request, OtlSecret $secret): View
    {
        $this->authorizeRequester($request, $secret);

        return view('otl.requests.show', ['secret' => $secret, 'status' => $secret->status()]);
    }

    public function payload(Request $request, OtlSecret $secret): JsonResponse
    {
        $this->authorizeRequester($request, $secret);

        if ($secret->status() !== OtlStatus::Answered) {
            return response()->json(['message' => 'Die Antwort ist nicht mehr verfügbar ('.$secret->status()->label().').'], 410);
        }

        return response()->json(['payload' => $secret->payload, 'public_key' => $secret->public_key, 'files' => $secret->files()->get()->map(OtlUploadController::fileInfo(...))->all()]);
    }

    public function targets(OtlTransferRequest $request, OtlSecret $secret, OtlFile $file, OtlFileStore $store): JsonResponse
    {
        $this->authorizeRequester($request, $secret);
        abort_unless($file->otl_secret_id === $secret->getKey(), 404);
        abort_unless($secret->status() === OtlStatus::Answered, 410, 'Die Antwort ist nicht mehr verfügbar.');

        return response()->json(['targets' => $store->downloadTargets($file, $request->fromChunk(), $request->chunkCount())]);
    }

    public function consume(Request $request, OtlSecret $secret): JsonResponse
    {
        $this->authorizeRequester($request, $secret);

        if ($secret->status() === OtlStatus::Answered) {
            $secret->destroyContent(OtlSecret::REASON_OPENED);
        }

        return response()->json(['status' => $secret->status()->label()]);
    }

    private function authorizeRequester(Request $request, OtlSecret $secret): void
    {
        abort_unless($secret->kind === OtlKind::Request && $secret->user_id === $request->user()->getKey(), 403);
    }
}
