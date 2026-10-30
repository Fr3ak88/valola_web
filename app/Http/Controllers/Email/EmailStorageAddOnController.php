<?php

namespace App\Http\Controllers\Email;

use App\Http\Controllers\Controller;

use App\Models\Email\EmailClientAccount;
use App\Models\Email\EmailStorageAddOn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Mollie\Laravel\Facades\Mollie;
use Symfony\Component\HttpFoundation\Response;

class EmailStorageAddOnController extends Controller
{
    private const PRICE_PER_GIGABYTE = '0.50';

    public function checkout(Request $request)
    {
        $data = $request->validate([
            'account_id' => ['required', 'integer'],
            'gigabytes' => ['required', 'integer', 'min:1', 'max:100'],
        ]);
        $tenant = $request->user()->tenant;
        $account = EmailClientAccount::on('tenant')->findOrFail($data['account_id']);
        $addOn = EmailStorageAddOn::create([
            'tenant_id' => $tenant->id,
            'email_client_account_id' => $account->id,
            'gigabytes' => $data['gigabytes'],
        ]);

        try {
            $customer = Mollie::api()->customers->create([
                'name' => $tenant->company ?: $tenant->name,
                'email' => $tenant->email ?: $request->user()->email,
            ]);
            $payment = Mollie::api()->payments->create([
                'amount' => ['currency' => 'EUR', 'value' => number_format($data['gigabytes'] * (float) self::PRICE_PER_GIGABYTE, 2, '.', '')],
                'description' => "E-Mail-Speicher für {$account->account_name}: {$data['gigabytes']} GB/Monat",
                'redirectUrl' => route('email-storage.callback', $addOn),
                'webhookUrl' => route('email-storage.webhook'),
                'customerId' => $customer->id,
                'sequenceType' => 'first',
                'metadata' => ['type' => 'email_storage_add_on', 'add_on_id' => $addOn->id],
            ]);
            $addOn->update(['mollie_customer_id' => $customer->id, 'mollie_payment_id' => $payment->id]);

            return redirect($payment->getCheckoutUrl(), 303);
        } catch (\Throwable $exception) {
            $addOn->delete();
            Log::error('Email storage checkout failed', ['error' => $exception->getMessage(), 'tenant_id' => $tenant->id]);

            return back()->with('error', __('email.storage_purchase_failed'));
        }
    }

    public function callback(Request $request, EmailStorageAddOn $addOn)
    {
        abort_unless($addOn->tenant_id === $request->user()->tenant_id, 403);
        $this->activateIfPaid($addOn);

        return redirect()->route('email-client-settings.edit')->with(
            $addOn->fresh()->status === 'active' ? 'success' : 'error',
            $addOn->fresh()->status === 'active' ? 'Der zusätzliche Speicher ist aktiv.' : 'Die Zahlung wurde noch nicht bestätigt.'
        );
    }

    public function webhook(Request $request): Response
    {
        try {
            $payment = Mollie::api()->payments->get($request->string('id')->toString());
            $addOnId = $payment->metadata->add_on_id ?? null;
            if ($payment->metadata->type === 'email_storage_add_on' && $addOnId && ($addOn = EmailStorageAddOn::find($addOnId))) {
                $this->activateIfPaid($addOn, $payment);
            }
        } catch (\Throwable $exception) {
            Log::error('Email storage webhook failed', ['error' => $exception->getMessage()]);
        }

        return response('OK');
    }

    private function activateIfPaid(EmailStorageAddOn $addOn, mixed $payment = null): void
    {
        if ($addOn->status === 'active') {
            return;
        }

        $payment ??= Mollie::api()->payments->get($addOn->mollie_payment_id);
        if (! $payment->isPaid()) {
            return;
        }

        // Callback and webhook can arrive together; only one may create the subscription.
        if (! EmailStorageAddOn::whereKey($addOn->id)->where('status', 'pending')->update(['status' => 'processing'])) {
            return;
        }

        try {
            $subscription = Mollie::api()->customers->get($addOn->mollie_customer_id)->subscriptions->create([
                'amount' => ['currency' => 'EUR', 'value' => number_format($addOn->gigabytes * (float) self::PRICE_PER_GIGABYTE, 2, '.', '')],
                'interval' => '1 month',
                'description' => "E-Mail-Speicher: {$addOn->gigabytes} GB/Monat",
                'webhookUrl' => route('email-storage.webhook'),
                'metadata' => ['type' => 'email_storage_add_on', 'add_on_id' => $addOn->id],
            ]);
            $addOn->update(['status' => 'active', 'activated_at' => now(), 'mollie_subscription_id' => $subscription->id]);
        } catch (\Throwable $exception) {
            $addOn->update(['status' => 'pending']);

            throw $exception;
        }
    }
}
