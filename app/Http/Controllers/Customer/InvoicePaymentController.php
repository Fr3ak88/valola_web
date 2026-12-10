<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Billing\Rechnung;
use App\Models\Tenant;
use App\Services\Billing\MollieConfiguration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Mollie\Laravel\Facades\Mollie;
use Symfony\Component\HttpFoundation\Response;

class InvoicePaymentController extends Controller
{
    public function checkout(Request $request, Rechnung $rechnung, MollieConfiguration $configuration): Response
    {
        abort_unless($configuration->isEnabled(), 404);

        $invoice = $this->invoiceForCustomer($request, $rechnung);
        abort_if(! $this->isPayable($invoice), 422);

        try {
            $payment = Mollie::api()->payments->create([
                'amount' => [
                    'currency' => $invoice->waehrung,
                    'value' => number_format((float) $invoice->bruttobetrag, 2, '.', ''),
                ],
                'description' => 'Rechnung '.$invoice->rechnungsnummer,
                'redirectUrl' => route('customer.invoices.show', $invoice),
                'webhookUrl' => route('customer.invoices.payment.webhook', [
                    'token' => config('mollie.webhook_token'),
                ]),
                'metadata' => [
                    'type' => 'customer_invoice',
                    'tenant_id' => $invoice->tenant_id,
                    'invoice_id' => $invoice->id,
                ],
            ]);

            $invoice->update(['mollie_payment_id' => $payment->id]);

            return redirect($payment->getCheckoutUrl(), 303);
        } catch (\Throwable $exception) {
            Log::error('Invoice payment checkout failed', ['invoice_id' => $invoice->id]);

            return back()->with('error', 'Die Online-Zahlung ist derzeit nicht verfuegbar.');
        }
    }

    public function webhook(Request $request, MollieConfiguration $configuration): Response
    {
        if (! $configuration->hasValidWebhookToken($request)) {
            return response('', 404);
        }

        $paymentId = $request->input('id');
        if (! is_string($paymentId) || ! preg_match('/^tr_[A-Za-z0-9]+$/', $paymentId)) {
            return response('', 200);
        }

        try {
            $payment = Mollie::api()->payments->get($paymentId);
            $metadata = $payment->metadata;
            $tenantId = $metadata->tenant_id ?? null;
            $invoiceId = $metadata->invoice_id ?? null;

            if (($metadata->type ?? null) !== 'customer_invoice' || ! is_numeric($tenantId) || ! is_numeric($invoiceId)) {
                return response('', 200);
            }

            $invoice = Rechnung::withoutGlobalScope('tenant')->where('tenant_id', $tenantId)->find((int) $invoiceId);
                if (! $invoice || $invoice->mollie_payment_id !== $payment->id || ! $payment->isPaid()) {
                    return response('', 200);
                }

                $amount = number_format((float) $invoice->bruttobetrag, 2, '.', '');
                if ($payment->amount->currency !== $invoice->waehrung || $payment->amount->value !== $amount) {
                    Log::warning('Invoice payment amount mismatch', ['invoice_id' => $invoice->id]);

                    return response('', 200);
                }

                Rechnung::withoutGlobalScope('tenant')
                    ->whereKey($invoice->id)
                    ->where('mollie_payment_id', $payment->id)
                    ->where('status', '!=', Rechnung::STATUS_BEZAHLT)
                    ->update([
                        'status' => Rechnung::STATUS_BEZAHLT,
                        'paid_at' => now()->toDateString(),
                    ]);
        } catch (\Throwable $exception) {
            Log::error('Invoice payment webhook failed', ['payment_id' => $paymentId]);
        }

        return response('', 200);
    }

    private function invoiceForCustomer(Request $request, Rechnung $rechnung): Rechnung
    {
        $customer = $request->user('customer');

        return Rechnung::withoutGlobalScope('tenant')
            ->whereKey($rechnung->id)
            ->where('tenant_id', $customer->tenant_id)
            ->where(function ($query) use ($customer) {
                $query->where('customer_id', $customer->id)
                    ->orWhere(function ($query) use ($customer) {
                        $query->whereNull('customer_id')
                            ->whereRaw('LOWER(customer_email) = ?', [mb_strtolower($customer->email)]);
                    });
            })
            ->firstOrFail();
    }

    private function isPayable(Rechnung $invoice): bool
    {
        return ! in_array($invoice->status, [Rechnung::STATUS_DRAFT, Rechnung::STATUS_BEZAHLT, Rechnung::STATUS_STORNIERT], true)
            && (float) $invoice->bruttobetrag > 0;
    }
}
