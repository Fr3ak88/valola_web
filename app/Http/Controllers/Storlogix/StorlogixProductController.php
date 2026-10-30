<?php

namespace App\Http\Controllers\Storlogix;

use App\Http\Controllers\Controller;
use App\Models\Storlogix\Product;
use Illuminate\Http\Request;

class StorlogixProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('sku', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('ean', 'like', "%{$search}%");
            });
        }

        $products = $query->latest()->paginate(25)->withQueryString();

        return view('storlogix.products.index', compact('products'));
    }
}
