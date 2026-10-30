<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeBase\KnowledgeBaseArticle;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class KnowledgeBaseController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->string('search')->trim()->value();
        $articles = KnowledgeBaseArticle::on('tenant')
            ->public()
            ->when($search, fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            }))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('customer.knowledge-base.index', compact('articles', 'search'));
    }

    public function show(string $slug)
    {
        $article = KnowledgeBaseArticle::on('tenant')->public()->where('slug', $slug)->firstOrFail();
        $article->increment('views_count');

        return view('customer.knowledge-base.show', compact('article'));
    }

    public function suggestions(Request $request)
    {
        $data = $request->validate(['q' => 'required|string|min:4|max:255']);
        $articles = KnowledgeBaseArticle::search($data['q'])
            ->query(fn ($query) => $query->public())
            ->take(5)
            ->get();

        return response()->json($articles->map(fn (KnowledgeBaseArticle $article) => [
            'title' => $article->title,
            'excerpt' => Str::limit(strip_tags($article->content), 140),
            'url' => route('customer.knowledge-base.show', $article->slug),
        ])->values());
    }
}
