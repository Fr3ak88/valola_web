<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;

use App\Models\Billing\RechnungAuftrag;
use App\Models\Crm\Customer;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Mollie\Laravel\Facades\Mollie;
use Symfony\Component\HttpFoundation\Response;

class PaymentController extends Controller
{
    public const USER_PRICE = '25.00';

    public function show(Request $request)
    {
        $tenant = $request->user()->tenant;
        $billingUser = $this->billingUser($tenant, $request->user());

        if ($billingUser->hasCompletedPayment()) {
            return redirect()->route('dashboard')
                ->with('success', __('billing.payment_already_completed'));
        }

        return view('payment.show', [
            'tenant' => $tenant,
            'billingUser' => $billingUser,
            'paymentInfo' => $this->paymentInfo($billingUser),
        ]);
    }

    public function checkout(Request $request)
    {
        $tenant = $request->user()->tenant;
        $billingUser = $this->billingUser($tenant, $request->user());
        if ($billingUser->hasCompletedPayment()) {
            return redirect()->route('dashboard')
                ->with('success', __('billing.payment_already_completed'));
        }

        $paymentInfo = $this->paymentInfo($billingUser);

        try {
            $payment = Mollie::api()->payments->create([
                'amount' => [
                    'currency' => 'EUR',
                    'value' => $paymentInfo['amount'],
                ],
                'description' => 'Valola '.$paymentInfo['licensed_users'].' Benutzer - 25 EUR pro Benutzer/Monat - '.$tenant->name,
                'redirectUrl' => route('payment.callback'),
                'webhookUrl' => route('payment.webhook'),
                'metadata' => [
                    'billing_user_id' => $billingUser->id,
                    'plan' => 'standard',
                    'licensed_users' => $paymentInfo['licensed_users'],
                ],
            ]);

            $billingUser->update([
                'payment_status' => 'pending',
                'mollie_payment_id' => $payment->id,
            ]);

            $request->session()->put('payment_billing_user_id', $billingUser->id);

            return redirect($payment->getCheckoutUrl(), 303);

        } catch (\Throwable $e) {
            Log::error('Mollie checkout failed', ['error' => $e->getMessage()]);

            return back()->with('error', __('billing.payment_error', ['error' => $e->getMessage()]));
        }
    }

    public function callback(Request $request)
    {
        $billingUserId = $request->session()->pull('payment_billing_user_id');

        if (! $billingUserId) {
            return redirect()->route('login')
                ->with('error', __('billing.invalid_payment_request'));
        }

        $billingUser = User::find($billingUserId);
        $tenant = $billingUser?->tenant;

        if (! $tenant || ! $billingUser) {
            return redirect()->route('login')
                ->with('error', __('billing.invalid_request'));
        }

        if ($billingUser->hasCompletedPayment()) {
            return redirect()->route('dashboard');
        }

        try {
            $payment = Mollie::api()->payments->get($billingUser->mollie_payment_id);

            if ($payment->isPaid()) {
                $billingUser->update(['payment_status' => 'paid']);

                $user = $request->user();
                if (! $user || $user->tenant_id !== $tenant->id) {
                    $firstUser = $tenant->users()->first();
                    if ($firstUser) {
                        Auth()->login($firstUser);
                    }
                }

                $this->createCustomerAndInvoiceForPlatform($tenant, $billingUser);

                return redirect()->route('dashboard')
                    ->with('success', __('billing.payment_successful'));
            }
        } catch (\Throwable $e) {
            Log::error('Mollie callback error', ['error' => $e->getMessage()]);
        }

        return view('payment.show', [
            'tenant' => $tenant,
            'billingUser' => $billingUser,
            'paymentInfo' => $this->paymentInfo($billingUser),
            'pending' => true,
        ]);
    }

    public function webhook(Request $request): Response
    {
        try {
            if (! $this->isValidWebhookSignature($request)) {
                Log::warning('Mollie webhook: invalid signature');
                return response('Invalid signature', 403);
            }

            $payment = Mollie::api()->payments->get($request->input('id'));

            $billingUserId = $payment->metadata->billing_user_id ?? null;
            if (! $billingUserId) {
                return response('OK');
            }

            $billingUser = User::find($billingUserId);
            $tenant = $billingUser?->tenant;
            if (! $tenant || ! $billingUser) {
                return response('OK');
            }

            if ($payment->isPaid() && ! $payment->isCancelled()) {
                $billingUser->update(['payment_status' => 'paid']);
                $this->createCustomerAndInvoiceForPlatform($tenant, $billingUser);
            } elseif ($payment->isExpired() || $payment->isCancelled()) {
                $billingUser->update(['payment_status' => 'expired']);
            }
        } catch (\Throwable $e) {
            Log::error('Mollie webhook error', ['error' => $e->getMessage()]);
        }

        return response('OK');
    }

    private function isValidWebhookSignature(Request $request): bool
    {
        $id = $request->input('id');
        $signature = $request->header('X-Mollie-Signature');
        $timestamp = $request->header('X-Mollie-Timestamp');

        if (! $id || ! $signature || ! $timestamp) {
            return false;
        }

        $webhookKey = config('services.mollie.webhook_key');
        if (! $webhookKey) {
            return true;
        }

        $body = json_encode([
            'id' => $id,
            'live' => str_starts_with((string) $id, 'tr_'),
            'test' => ! str_starts_with((string) $id, 'tr_'),
            'createdAt' => $timestamp,
        ]);

        $expectedSignature = hash_hmac('sha256', $body, $webhookKey);

        return hash_equals($expectedSignature, $signature);
    }

    private function billingUser(Tenant $tenant, ?User $requestUser): User
    {
        return $tenant->billingUser ?? $requestUser;
    }

    private function createCustomerAndInvoiceForPlatform(Tenant $tenant, User $billingUser): void
    {
        $platformTenant = Tenant::find(1);
        if (! $platformTenant) {
            Log::error('Platform tenant (ID 1) not found');

            return;
        }

        tenancy()->initialize($platformTenant);

        try {
            $existingCustomer = Customer::withoutGlobalScope('tenant')
                ->where('tenant_id', $platformTenant->id)
                ->where('email', $billingUser->email)
                ->first();

            if ($existingCustomer) {
                Log::info('Customer already exists for tenant', ['tenant_id' => $tenant->id]);

                return;
            }

            $customer = Customer::create([
                'tenant_id' => $platformTenant->id,
                'name' => $billingUser->name,
                'email' => $billingUser->email,
                'company' => $tenant->company,
                'street' => $tenant->street,
                'zip' => $tenant->zip,
                'city' => $tenant->city,
                'country' => $tenant->country,
                'phone' => $tenant->phone,
            ]);

            $paymentInfo = $this->paymentInfo($billingUser);

            $auftrag = RechnungAuftrag::create([
                'tenant_id' => $platformTenant->id,
                'bezeichnung' => 'Valola Abo – '.$tenant->company,
                'typ' => RechnungAuftrag::TYP_WIEDERKEHREND,
                'customer_id' => $customer->id,
                'kunde_name' => $customer->name,
                'kunde_firma' => $customer->company,
                'kunde_email' => $customer->email,
                'kunde_strasse' => $customer->street,
                'kunde_plz' => $customer->zip,
                'kunde_ort' => $customer->city,
                'kunde_land' => $customer->country,
                'intervall' => RechnungAuftrag::INTERVALL_MONATLICH,
                'faelligkeit_tage' => 14,
                'steuersatz' => 19,
                'notizen' => 'Automatisch erstellt bei Registrierung',
                'startdatum' => now()->toDateString(),
                'naechste_erstellung' => now()->addMonth()->toDateString(),
                'aktiv' => true,
            ]);

            $auftrag->positions()->create([
                'position' => 1,
                'beschreibung' => 'Valola '.$paymentInfo['licensed_users'].' Benutzer - 25 EUR pro Benutzer/Monat',
                'menge' => $paymentInfo['licensed_users'],
                'einheit' => 'Benutzer/Monat',
                'einzelpreis' => self::USER_PRICE,
                'steuersatz' => 19,
            ]);

            $rechnung = $auftrag->erstelleRechnung();

            Log::info('Created platform customer, recurring order and first invoice', [
                'tenant_id' => $tenant->id,
                'customer_id' => $customer->id,
                'auftrag_id' => $auftrag->id,
                'rechnung_id' => $rechnung->id,
            ]);
        } finally {
            tenancy()->end();
        }
    }

    private function paymentInfo(User $billingUser): array
    {
        $licensedUsers = max(1, $billingUser->licensed_users ?? 1);

        return [
            'licensed_users' => $licensedUsers,
            'amount' => number_format($licensedUsers * (float) self::USER_PRICE, 2, '.', ''),
        ];
    }
}
