<?php

namespace App\Http\Controllers\Seller;

use App\Models\Product;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends SellerController
{
    public function index(Request $request)
    {
        $store = $this->shop($request);
        return view('pages.seller.menu', [
            'menus' => $store->products()->with('category', 'warnings')->latest()->get(),
            'categories' => $store->categories()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $store = $this->shop($request);
        $data = $this->validated($request);

        $product = new Product($data);
        $product->store_id = $store->id;
        $product->image = $this->image($request) ?? ($data['image_url'] ?? null);
        $product->save();

        Activity::log('Tambah menu', $product->name, null, $product);
        return back()->with('status', 'Menu ' . $product->name . ' berhasil ditambahkan.');
    }

    public function update(Request $request, Product $product)
    {
        $this->own($request, $product);
        $data = $this->validated($request);

        $product->fill($data);
        if ($product->isDirty('name')) {
            $product->slug = Product::uniqueSlug($product->name, $product->id);
        }
        if ($path = $this->image($request)) {
            $this->deleteImage($product);
            $product->image = $path;
        } elseif (! empty($data['image_url'])) {
            $this->deleteImage($product);
            $product->image = $data['image_url'];
        }
        $product->save();

        Activity::log('Ubah menu', $product->name, null, $product);
        return back()->with('status', 'Menu ' . $product->name . ' diperbarui.');
    }

    public function toggle(Request $request, Product $product)
    {
        $this->own($request, $product);
        $product->is_available = $request->boolean('aktif');
        $product->save();
        Activity::log('Ketersediaan menu', $product->name, $product->is_available ? 'Tersedia' : 'Habis', $product);
        return $this->done($request, 'Status menu ' . $product->name . ' diperbarui', ['aktif' => $product->is_available]);
    }

    public function destroy(Request $request, Product $product)
    {
        $this->own($request, $product);
        $name = $product->name;
        $this->deleteImage($product);
        $product->delete(); // riwayat pesanan tetap aman (order_items menyimpan nama & harga)
        Activity::log('Hapus menu', $name);
        return back()->with('status', 'Menu ' . $name . ' dihapus.');
    }

    private function validated(Request $request): array
    {
        $storeId = $this->shop($request)->id;
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('store_id', $storeId)],
            'price' => 'required|integer|min:500|max:10000000',
            'compare_price' => 'nullable|integer|gt:price|max:10000000',
            'stock' => 'required|integer|min:0|max:100000',
            'is_available' => 'required|in:1,0',
            'description' => 'nullable|string|max:1000',
            'badge' => 'nullable|string|max:40',
            'image_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'image_url' => 'nullable|url|max:500',
        ], ['compare_price.gt' => 'Harga coret harus lebih besar dari harga jual.']);
        $data['is_available'] = (bool) $data['is_available'];
        unset($data['image_file']);
        return $data;
    }

    private function image(Request $request): ?string
    {
        return $request->hasFile('image_file') ? $request->file('image_file')->store('products', 'public') : null;
    }

    private function deleteImage(Product $product): void
    {
        if ($product->image && ! Str::startsWith($product->image, ['http://', 'https://'])) {
            Storage::disk('public')->delete($product->image);
        }
    }
}
