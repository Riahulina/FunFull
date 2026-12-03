<?php

namespace App\Http\Controllers\Seller;

use App\Models\Category;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends SellerController
{
    public function index(Request $request)
    {
        $store = $this->shop($request);
        return view('pages.seller.kategori', [
            'store' => $store,
            'categories' => $store->categories()->withCount('products')->orderBy('created_at')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $store = $this->shop($request);
        $data = $this->validated($request);
        $cat = new Category($data + ['is_active' => true]);
        $cat->store_id = $store->id;
        $cat->save();
        Activity::log('Tambah kategori', $cat->name, null, $cat);
        return back()->with('status', 'Kategori '.$cat->name.' ditambahkan.');
    }

    public function update(Request $request, Category $category)
    {
        $this->own($request, $category);
        $category->fill($this->validated($request, $category))->save();
        Activity::log('Ubah kategori', $category->name, null, $category);
        return back()->with('status', 'Kategori '.$category->name.' diperbarui.');
    }

    public function toggle(Request $request, Category $category)
    {
        $this->own($request, $category);
        $category->is_active = $request->boolean('aktif');
        $category->save();
        Activity::log('Tampilkan kategori', $category->name, $category->is_active ? 'Ditampilkan' : 'Disembunyikan', $category);
        return $this->done($request, 'Kategori '.$category->name.' diperbarui', ['aktif' => $category->is_active]);
    }

    public function destroy(Request $request, Category $category)
    {
        $this->own($request, $category);
        if ($category->products()->exists()) {
            return back()->withErrors(['category' => 'Kategori masih berisi menu. Pindahkan atau hapus menunya terlebih dahulu.']);
        }
        $name = $category->name;
        $category->delete();
        Activity::log('Hapus kategori', $name);
        return back()->with('status', 'Kategori '.$name.' dihapus.');
    }

    private function validated(Request $request, ?Category $ignore = null): array
    {
        $storeId = $this->shop($request)->id;
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'description' => 'nullable|string|max:255',
        ]);
        $data['slug'] = Str::slug($data['name']);
        $exists = Category::where('store_id', $storeId)->where('slug', $data['slug'])
            ->when($ignore, fn ($q) => $q->whereKeyNot($ignore->id))->exists();
        abort_if($data['slug'] === '', 422, 'Nama kategori tidak valid.');
        if ($exists) {
            throw \Illuminate\Validation\ValidationException::withMessages(['name' => 'Kategori dengan nama tersebut sudah ada.']);
        }
        return $data;
    }
}
