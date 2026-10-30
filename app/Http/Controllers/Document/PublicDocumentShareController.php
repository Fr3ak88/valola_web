<?php

namespace App\Http\Controllers\Document;

use App\Http\Controllers\Controller;
use App\Models\Document\DocumentShareLink;
use App\Services\DocumentStorageService;
use Illuminate\Support\Facades\DB;

class PublicDocumentShareController extends Controller
{
    public function show(string $token)
    {
        $link = $this->link($token);

        return view('documents.share', compact('token', 'link'));
    }

    public function consume(string $token, DocumentStorageService $storage)
    {
        $link = DB::connection('tenant')->transaction(function () use ($token) {
            $link = DocumentShareLink::on('tenant')
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($link->isAvailable(), 410, 'Dieser Link wurde bereits verwendet oder ist abgelaufen.');
            $link->update(['used_at' => now()]);

            return $link->load('document');
        });

        return $storage->download($link->document->file_path, $link->document->original_name, [
            'Content-Type' => $link->document->mime_type,
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function link(string $token): DocumentShareLink
    {
        $link = DocumentShareLink::on('tenant')
            ->with('document')
            ->where('token_hash', hash('sha256', $token))
            ->firstOrFail();

        abort_unless($link->isAvailable(), 410, 'Dieser Link wurde bereits verwendet oder ist abgelaufen.');

        return $link;
    }
}
