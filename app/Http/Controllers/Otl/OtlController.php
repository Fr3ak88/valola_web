<?php

declare(strict_types=1);

namespace App\Http\Controllers\Otl;

use App\Enums\OtlKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Otl\StoreOtlLinkRequest;
use App\Models\OtlSecret;
use App\Services\Otl\OtlFileStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OtlController extends Controller
{
    public function index(Request $request): View
    {
        $kind = $request->query('kind') === OtlKind::Request->value ? OtlKind::Request : OtlKind::Link;
        $secrets = OtlSecret::query()->visibleTo($request->user())->where('kind', $kind)->with('user')->latest('id')->paginate(25)->withQueryString();

        return view('otl.index', ['kind' => $kind, 'secrets' => $secrets, 'showCreator' => $request->user()->canManageUsers()]);
    }

    public function create(): View
    {
        return view('otl.create', [
            'expiry' => config('otl.link_expiry'),
            'expiryDefault' => config('otl.link_expiry_default'),
            'transfer' => OtlUploadController::transferSettings(),
        ]);
    }

    public function store(StoreOtlLinkRequest $request, OtlFileStore $store): JsonResponse
    {
        $sizes = $request->fileSizes();
        $minutes = (int) $request->validated('expires_in');

        $secret = DB::transaction(function () use ($request, $store, $sizes, $minutes): OtlSecret {
            $secret = OtlSecret::create([
                'kind' => OtlKind::Link,
                'token' => OtlSecret::newToken(),
                'user_id' => $request->user()->getKey(),
                'label' => $request->validated('label'),
                'payload' => $request->validated('payload'),
                'auth_hash' => $request->validated('auth_hash'),
                'has_password' => $request->boolean('has_password'),
                'notify' => $request->boolean('notify'),
                'valid_minutes' => $minutes,
                'expires_at' => $sizes === [] ? now()->addMinutes($minutes) : now()->addHours((int) config('otl.files.upload_timeout_hours')),
                'upload_completed_at' => $sizes === [] ? now() : null,
            ]);

            if ($sizes !== []) {
                $store->createFiles($secret, $sizes);
            }

            return $secret;
        });

        return response()->json([
            'id' => $secret->getKey(),
            'url' => $secret->publicUrl(),
            'expires_at' => $secret->expires_at->timezone(config('app.timezone'))->format('d.m.Y H:i'),
            'files' => $secret->files()->get()->map(OtlUploadController::fileInfo(...))->all(),
        ], 201);
    }

    public function destroy(Request $request, OtlSecret $secret): RedirectResponse
    {
        abort_unless($secret->user_id === $request->user()->getKey() || $request->user()->canManageUsers(), 403);

        if ($secret->status()->isActive()) {
            $secret->destroyContent(OtlSecret::REASON_DELETED);
        }

        return back()->with('status', 'Der Inhalt wurde gelöscht. Der Link funktioniert nicht mehr.');
    }
}
