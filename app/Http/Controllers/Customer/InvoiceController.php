<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Billing\Rechnung;
use App\Services\Billing\ZugferdService;
use App\Services\Billing\MollieConfiguration;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $invoices = $this->invoicesForCustomer($request)
            ->orderByDesc('date')
            ->paginate(15);

        return view('customer.invoices.index', compact('invoices'));
    }

    public function show(Request $request, Rechnung $rechnung, MollieConfiguration $mollieConfiguration)
    {
        $invoice = $this->invoiceForCustomer($request, $rechnung);
        $invoice->load('positions');

        return view('customer.invoices.show', [
            'invoice' => $invoice,
            'mollieEnabled' => $mollieConfiguration->isEnabled(),
        ]);
    }

    public function pdf(Request $request, Rechnung $rechnung)
    {
        $invoice = $this->invoiceForCustomer($request, $rechnung);
        $service = new ZugferdService($request->user('customer')->tenant);
        $relativePath = $invoice->pdf_path;

        if (! $relativePath || ! file_exists(storage_path("app/{$relativePath}"))) {
            $relativePath = $service->generatePdf($invoice);
            $invoice->update(['pdf_path' => $relativePath]);
        }

        return response()->download(
            storage_path("app/{$relativePath}"),
            $invoice->rechnungsnummer.'.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    private function invoicesForCustomer(Request $request)
    {
        $customer = $request->user('customer');

        return Rechnung::withoutGlobalScope('tenant')
            ->where(function ($query) use ($customer) {
                $query->where('customer_id', $customer->id)
                    ->orWhere(function ($query) use ($customer) {
                        $query->whereNull('customer_id')
                            ->where('tenant_id', $customer->tenant_id)
                            ->whereRaw('LOWER(customer_email) = ?', [mb_strtolower($customer->email)]);
                    });
            })
            ->where('status', '!=', Rechnung::STATUS_DRAFT);
    }

    private function invoiceForCustomer(Request $request, Rechnung $rechnung): Rechnung
    {
        return $this->invoicesForCustomer($request)
            ->whereKey($rechnung->id)
            ->firstOrFail();
    }
}
