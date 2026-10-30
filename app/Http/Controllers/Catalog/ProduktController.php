<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Catalog\Produkt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProduktController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $produkte = Produkt::on('tenant')->where('tenant_id', Auth::user()->tenant_id)
            ->search($search)
            ->latest()
            ->paginate(50)
            ->withQueryString();

        return view('produkte.index', compact('produkte', 'search'));
    }

    public function create()
    {
        return view('produkte.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'artikelnummer' => 'required|string|max:50',
            'name' => 'required|string|max:255',
            'beschreibung' => 'nullable|string',
            'kurzbeschreibung' => 'nullable|string|max:500',
            'ean' => 'nullable|string|max:50',
            'einzelpreis' => 'required|numeric|min:0',
            'steuersatz' => 'required|numeric|min:0|max:100',
            'einheit' => 'nullable|in:Stück,Stunde',
            'gewicht' => 'nullable|numeric|min:0',
            'laenge' => 'nullable|numeric|min:0',
            'breite' => 'nullable|numeric|min:0',
            'hoehe' => 'nullable|numeric|min:0',
            'status' => 'required|in:active,inactive',
            'produktart' => 'required|in:gueter,dienstleistung,kombination',
            'service_action' => 'nullable|in:maintenance,field_service',
            'images' => 'nullable|array|max:10',
            'images.*' => 'image|max:5120',
            'downloads' => 'nullable|array|max:10',
            'downloads.*' => 'file|max:10240',
            'media' => 'nullable|array|max:10',
            'media.*' => 'file|max:51200',
        ]);

        $data['tenant_id'] = Auth::user()->tenant_id;
        $data['einheit'] = $data['einheit'] ?: 'Stück';

        $images = $data['images'] ?? [];
        $downloads = $data['downloads'] ?? [];
        $media = $data['media'] ?? [];
        unset($data['images']);
        unset($data['downloads'], $data['media']);

        $produkt = Produkt::on('tenant')->create($data);
        $this->storeImages($produkt, $images);
        $this->storeFiles($produkt, $downloads, 'downloads');
        $this->storeFiles($produkt, $media, 'media');

        return redirect()->route('produkte.index')->with('success', __('catalog.product_created'));
    }

    public function show(int $produkt)
    {
        $produkt = $this->produkt($produkt);

        return view('produkte.show', compact('produkt'));
    }

    public function image(int $produkt, int $image)
    {
        $produkt = $this->produkt($produkt);
        $path = $produkt->images[$image] ?? null;

        abort_unless($path && Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path);
    }

    public function destroyImage(int $produkt, int $image)
    {
        $produkt = $this->produkt($produkt);
        $images = $produkt->images ?? [];

        abort_unless(array_key_exists($image, $images), 404);

        Storage::disk('public')->delete($images[$image]);
        unset($images[$image]);
        $produkt->update(['images' => array_values($images)]);

        return redirect()->route('produkte.edit', $produkt)->with('success', __('catalog.image_deleted'));
    }

    public function edit(int $produkt)
    {
        $produkt = $this->produkt($produkt);

        return view('produkte.edit', compact('produkt'));
    }

    public function update(Request $request, int $produkt)
    {
        $produkt = $this->produkt($produkt);

        $data = $request->validate([
            'artikelnummer' => [
                'required',
                'string',
                'max:50',
                Rule::unique('products', 'article_number')
                    ->ignore($produkt->id)
                    ->where('tenant_id', auth()->user()->tenant_id),
            ],
            'name' => 'required|string|max:255',
            'beschreibung' => 'nullable|string',
            'kurzbeschreibung' => 'nullable|string|max:500',
            'ean' => 'nullable|string|max:50',
            'einzelpreis' => 'required|numeric|min:0',
            'steuersatz' => 'required|numeric|min:0|max:100',
            'einheit' => 'nullable|in:Stück,Stunde',
            'gewicht' => 'nullable|numeric|min:0',
            'laenge' => 'nullable|numeric|min:0',
            'breite' => 'nullable|numeric|min:0',
            'hoehe' => 'nullable|numeric|min:0',
            'status' => 'required|in:active,inactive',
            'produktart' => 'required|in:gueter,dienstleistung,kombination',
            'service_action' => 'nullable|in:maintenance,field_service',
            'images' => 'nullable|array|max:10',
            'images.*' => 'image|max:5120',
            'downloads' => 'nullable|array|max:10',
            'downloads.*' => 'file|max:10240',
            'media' => 'nullable|array|max:10',
            'media.*' => 'file|max:51200',
        ]);

        $images = $data['images'] ?? [];
        $downloads = $data['downloads'] ?? [];
        $media = $data['media'] ?? [];
        unset($data['images']);
        unset($data['downloads'], $data['media']);

        $data['einheit'] = $data['einheit'] ?: 'Stück';

        $produkt->update($data);
        $this->storeImages($produkt, $images);
        $this->storeFiles($produkt, $downloads, 'downloads');
        $this->storeFiles($produkt, $media, 'media');

        return redirect()->route('produkte.show', $produkt)->with('success', __('catalog.product_updated'));
    }

    public function destroy(int $produkt)
    {
        $produkt = $this->produkt($produkt);
        Storage::disk('public')->delete($produkt->images ?? []);
        Storage::disk('public')->delete(collect($produkt->files ?? [])->flatten(1)->pluck('path')->all());
        $produkt->delete();

        return redirect()->route('produkte.index')->with('success', __('catalog.product_deleted'));
    }

    public function search(Request $request)
    {
        $search = $request->input('q', '');

        $produkte = Produkt::on('tenant')->where('tenant_id', Auth::user()->tenant_id)
            ->where('status', 'active')
            ->search($search)
            ->limit(20)
            ->get(['id', 'article_number as artikelnummer', 'name', 'unit_price as einzelpreis', 'unit as einheit', 'tax_rate as steuersatz']);

        return response()->json($produkte);
    }

    private function produkt(int $produktId): Produkt
    {
        return Produkt::on('tenant')
            ->where('tenant_id', Auth::user()->tenant_id)
            ->findOrFail($produktId);
    }

    private function storeImages(Produkt $produkt, array $images): void
    {
        if ($images === []) {
            return;
        }

        $paths = $produkt->images ?? [];

        foreach ($images as $image) {
            $paths[] = $image->store("products/{$produkt->tenant_id}/{$produkt->id}", 'public');
        }

        $produkt->update(['images' => $paths]);
    }

    private function storeFiles(Produkt $produkt, array $uploads, string $category): void
    {
        if ($uploads === []) {
            return;
        }

        $files = $produkt->files ?? [];
        $files[$category] ??= [];

        foreach ($uploads as $upload) {
            $files[$category][] = [
                'name' => $upload->getClientOriginalName(),
                'path' => $upload->store("products/{$produkt->tenant_id}/{$produkt->id}/{$category}", 'public'),
            ];
        }

        $produkt->update(['files' => $files]);
    }
}
