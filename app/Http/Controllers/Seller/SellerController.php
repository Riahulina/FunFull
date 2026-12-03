<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Store;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

abstract class SellerController extends Controller
{
    protected function shop(Request $request): Store
    {
        return $request->attributes->get('store') ?? $request->user()->store;
    }

    /** Pastikan data milik toko yang sedang login (isolasi data antar toko). */
    protected function own(Request $request, Model $model): void
    {
        abort_unless((int) $model->store_id === (int) $this->shop($request)->id, 404);
    }

    protected function done(Request $request, string $message, array $extra = [])
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message] + $extra)
            : back()->with('status', $message);
    }
}
