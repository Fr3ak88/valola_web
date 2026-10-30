<?php

namespace App\Http\Controllers\KnowledgeBase;

use App\Http\Controllers\Controller;
use App\Models\Catalog\Produkt;
use App\Models\KnowledgeBase\KnowledgeBaseArticle;
use Illuminate\Http\Request;

class KnowledgeBaseController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->string('search')->trim()->value();
        $articles = KnowledgeBaseArticle::on('tenant')
            ->with('product')
            ->when($search, fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            }))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('knowledge-base.index', compact('articles', 'search'));
    }

    public function create()
    {
        $this->authorizeManagement();

        return view('knowledge-base.create', ['products' => $this->products()]);
    }

    public function store(Request $request)
    {
        $this->authorizeManagement();
        $article = KnowledgeBaseArticle::on('tenant')->create($this->validatedData($request) + ['user_id' => auth()->id()]);

        return redirect()->route('knowledge-base.show', $article)->with('success', 'Artikel erstellt.');
    }

    public function show(KnowledgeBaseArticle $article)
    {
        $article->load('product');

        return view('knowledge-base.show', compact('article'));
    }

    public function edit(KnowledgeBaseArticle $article)
    {
        $this->authorizeManagement();

        return view('knowledge-base.edit', ['article' => $article, 'products' => $this->products()]);
    }

    public function update(Request $request, KnowledgeBaseArticle $article)
    {
        $this->authorizeManagement();
        $article->update($this->validatedData($request));

        return redirect()->route('knowledge-base.show', $article)->with('success', 'Artikel aktualisiert.');
    }

    public function destroy(KnowledgeBaseArticle $article)
    {
        $this->authorizeManagement();
        $article->delete();

        return redirect()->route('knowledge-base.index')->with('success', 'Artikel gelöscht.');
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string|max:50000',
            'product_id' => 'nullable|integer|exists:products,id',
            'is_public' => 'boolean',
            'is_published' => 'boolean',
        ]) + [
            'is_public' => $request->boolean('is_public'),
            'is_published' => $request->boolean('is_published'),
        ];
    }

    private function products()
    {
        return Produkt::on('tenant')->orderBy('name')->get(['id', 'name']);
    }

    private function authorizeManagement(): void
    {
        abort_unless(auth()->user()->canManageUsers(), 403);
    }
}
