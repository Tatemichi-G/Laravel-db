<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListProductRequest;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

class ListProductController extends Controller
{
    public function __invoke(ListProductRequest $request): Response
    {
        // dd($request->input('search'));

        $search = $request->validated('search') ?? '';
        // dd($search);

        // $products = Product::query()
        //     ->with('category')
        //     ->where('is_active', true)
        //     ->orderBy('id')
        //     ->paginate(20);
        // dd($products);

        $query = Product::query()
            ->with('category')
            ->where('is_active', true);

        if ( $search !== '' ) {
            $query->whereLike('name', '%' . $search . '%');
        }

        if ( $request->boolean('in_stock') ) {
            $query->where('stock', '>', 0);
        }

        $products = $query
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('products', [
            'products' => $products,
            'filters' => [
                'search' => $search,
                'in_stock' => $request->boolean('in_stock'),
            ],
        ]);
    }
}
