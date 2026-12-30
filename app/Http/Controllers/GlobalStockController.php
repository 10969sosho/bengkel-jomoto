<?php

namespace App\Http\Controllers;

use App\Services\GlobalStock;
use Illuminate\Http\Request;

class GlobalStockController extends Controller
{
    public function index(Request $request, GlobalStock $stock)
    {
        $products = $stock->products($request->string('q')->trim()->limit(100, '')->toString())->when($request->filled('key'), fn ($query) => $query->where('id', explode(':', (string) $request->string('key'), 2)[0]))->paginate(25)->withQueryString();
        $items = $products->getCollection()->flatMap(fn ($row) => array_values($stock->options($row)));

        return $request->routeIs('sa.stock') ? response()->json($items->values())->header('Cache-Control', 'no-store') : view('admin.stock', compact('items', 'products'));
    }
}
