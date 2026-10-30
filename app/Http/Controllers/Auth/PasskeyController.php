<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Passkey;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Passkeys\Actions\DeletePasskey;
use Laravel\Passkeys\Actions\GenerateRegistrationOptions;
use Laravel\Passkeys\Actions\GenerateVerificationOptions;
use Laravel\Passkeys\Actions\StorePasskey;
use Laravel\Passkeys\Actions\VerifyPasskey;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\Http\Requests\PasskeyRegistrationRequest;
use Laravel\Passkeys\Http\Requests\PasskeyVerificationRequest;
use Laravel\Passkeys\Support\WebAuthn;

class PasskeyController extends Controller
{
    public function registrationOptions(Request $request, GenerateRegistrationOptions $generate): JsonResponse
    {
        $user = $this->verifiedUser($request);
        $this->configureOrigin($request);
        $options = $generate($user);

        $request->session()->put('passkey.registration_options', WebAuthn::toJson($options));

        return response()->json(['options' => WebAuthn::toBrowserArray($options)]);
    }

    public function store(PasskeyRegistrationRequest $request, StorePasskey $store): JsonResponse
    {
        $user = $this->verifiedUser($request);
        $this->configureOrigin($request);

        $passkey = $store(
            $user,
            $request->string('name')->toString(),
            $request->credential(),
            $request->registrationOptions(),
        );

        return response()->json(['id' => $passkey->getKey(), 'name' => $passkey->name], 201);
    }

    public function verificationOptions(Request $request, GenerateVerificationOptions $generate): JsonResponse
    {
        $user = $this->pendingUser($request);
        $this->configureOrigin($request);
        $options = $generate($user);

        $request->session()->put('passkey.verification_options', WebAuthn::toJson($options));

        return response()->json(['options' => WebAuthn::toBrowserArray($options)]);
    }

    public function verify(PasskeyVerificationRequest $request, VerifyPasskey $verify): JsonResponse
    {
        $user = $this->pendingUser($request);
        $this->configureOrigin($request);

        $verify($request->credential(), $request->verificationOptions(), $user);
        $request->session()->put('two_factor_verified', true);

        return response()->json([
            'redirect' => $request->session()->pull('url.intended', route('dashboard')),
        ]);
    }

    public function destroy(Request $request, Passkey $passkey, DeletePasskey $delete): JsonResponse
    {
        $user = $this->verifiedUser($request);
        abort_unless((string) $passkey->user_id === (string) $user->getKey(), 404);

        $delete($user, $passkey);

        return response()->json(status: 204);
    }

    private function pendingUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user instanceof PasskeyUser, 403);

        return $user;
    }

    private function verifiedUser(Request $request): User
    {
        $user = $this->pendingUser($request);
        abort_unless((bool) $request->session()->get('two_factor_verified', false), 403);

        return $user;
    }

    private function configureOrigin(Request $request): void
    {
        config(['passkeys.allowed_origins' => [$request->getSchemeAndHttpHost()]]);
    }
}
