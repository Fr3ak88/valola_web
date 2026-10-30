<?php

namespace App\Http\Controllers\Document;

use App\Http\Controllers\Controller;
use App\Models\Billing\Angebot;
use App\Models\Crm\Customer;
use App\Models\Document\Document;
use App\Models\Document\DocumentShareLink;
use App\Models\FieldService\FieldServiceJob;
use App\Models\Support\SupportTicket;
use App\Services\DocumentStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'customer_id' => 'nullable|integer|exists:customers,id',
            'category' => 'nullable|in:'.implode(',', array_keys(Document::CATEGORIES)),
        ]);
        $documents = Document::on('tenant')->with('customer')->when($data['customer_id'] ?? null, fn ($query, $customerId) => $query->where('customer_id', $customerId))->when($data['category'] ?? null, fn ($query, $category) => $query->where('category', $category))->latest()->paginate(25)->withQueryString();
        $customers = Customer::on('tenant')->orderBy('name')->get(['id', 'name', 'company']);

        return view('documents.index', compact('documents', 'customers', 'data'));
    }

    public function create()
    {
        return view('documents.create', [
            'customers' => Customer::on('tenant')->orderBy('name')->get(['id', 'name', 'company']),
            'categories' => Document::CATEGORIES,
        ]);
    }

    public function store(Request $request, DocumentStorageService $storage)
    {
        $data = $request->validate([
            'file' => 'required|file|max:25600',
            'customer_id' => 'nullable|integer|exists:customers,id',
            'category' => 'required|in:'.implode(',', array_keys(Document::CATEGORIES)),
            'net_amount' => 'nullable|numeric|min:0|max:999999999.99',
            'documentable_type' => 'nullable|in:customer,support_ticket,field_service_job,offer',
            'documentable_id' => 'nullable|integer',
        ]);
        $documentable = $this->documentable($data['documentable_type'] ?? null, $data['documentable_id'] ?? null);
        $file = $request->file('file');
        $path = $storage->store($file);

        Document::on('tenant')->create([
            'user_id' => auth()->id(),
            'customer_id' => $data['customer_id'] ?? ($documentable instanceof Customer ? $documentable->id : $documentable?->customer_id) ?? null,
            'documentable_type' => $documentable?->getMorphClass(),
            'documentable_id' => $documentable?->getKey(),
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'category' => $data['category'],
            'net_amount' => $data['net_amount'] ?? null,
        ]);

        return back()->with('success', 'Dokument sicher gespeichert.');
    }

    public function download(Document $document, DocumentStorageService $storage)
    {
        return $storage->download($document->file_path, $document->original_name, ['Content-Type' => $document->mime_type]);
    }

    public function createShareLink(Request $request, Document $document)
    {
        $data = $request->validate(['expires_at' => 'required|date|after:now']);
        $expiresAt = Carbon::parse($data['expires_at']);
        abort_if($expiresAt->gt(now()->addDays(30)), 422, 'Einmal-Links dürfen maximal 30 Tage gültig sein.');

        $token = Str::random(64);
        DocumentShareLink::on('tenant')->create([
            'document_id' => $document->id,
            'user_id' => auth()->id(),
            'token_hash' => hash('sha256', $token),
            'expires_at' => $expiresAt,
        ]);

        return back()->with('share_url', route('documents.share.show', $token));
    }

    public function destroy(Document $document, DocumentStorageService $storage)
    {
        abort_unless(auth()->user()->canManageUsers(), 403);
        $storage->delete($document->file_path);
        $document->delete();

        return back()->with('success', 'Dokument gelöscht.');
    }

    private function documentable(?string $type, ?int $id): ?object
    {
        abort_if(($type === null) !== ($id === null), 422);

        return match ($type) {
            null => null,
            'customer' => Customer::on('tenant')->findOrFail($id),
            'support_ticket' => SupportTicket::on('tenant')->findOrFail($id),
            'field_service_job' => FieldServiceJob::on('tenant')->findOrFail($id),
            'offer' => Angebot::on('tenant')->findOrFail($id),
        };
    }
}
