<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Promo;

class PromoController extends Controller
{
    public function index()
    {
        $promos = Promo::all();

        return
    response()->json($promos);
    }


public function store(Request $request)
{
    $validated = $request->validate([
        'promo_id' => 'required|string|max:10|unique:PROMO,promo_id',
        'shop_id' => 'required|string|max:10|exists:SHOP,shop_id',
        'promo_name' => 'required|string|max:100',
        'discount_value' => 'required|numeric|min:0|max:999.99',
        'start_date' => 'required|date',
        'end_date' => 'required|date|after_or_equal:start_date',
    ]);

    $promo = Promo::create($validated);

    return response()->json($promo, 201);
}

public function update(Request $request, string $promo_id)
{
    $promo = Promo::findOrFail($promo_id);

    $validated = $request->validate([
        'shop_id' => 'required|string|max:10|exists:SHOP,shop_id',
        'promo_name' => 'required|string|max:100',
        'discount_value' => 'required|numeric|min:0|max:999.99',
        'start_date' => 'required|date',
        'end_date' => 'required|date|after_or_equal:start_date',
    ]);

    $promo->update($validated);

    return response()->json([
        'message' => 'Promo updated successfully',
        'data' => $promo
    ]);
}

public function destroy(string $promo_id)
    {
            $promo =
    Promo::findOrFail($promo_id);

        $promo->delete();

        return response()->json([
            'message' => 'Promo deleted successfully']);
    }
}
