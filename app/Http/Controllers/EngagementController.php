<?php

namespace App\Http\Controllers;

use App\Models\PlatformReview;
use App\Models\Product;
use App\Support\Activity;
use Illuminate\Http\Request;

/** Favorit menu, ulasan platform, dan notifikasi pengguna. */
class EngagementController extends Controller
{
    public function toggleFavorite(Request $request, Product $product)
    {
        $user = $request->user();
        $result = $user->favoriteProducts()->toggle($product->id);
        $on = in_array($product->id, $result['attached']);
        Activity::log($on ? 'Tambah favorit' : 'Hapus favorit', $product->name, null, $product);

        return $request->expectsJson()
            ? response()->json(['favorited' => $on])
            : back()->with('status', $on ? 'Ditambahkan ke favorit.' : 'Dihapus dari favorit.');
    }

    /** Ulasan tentang platform Funfull (satu ulasan per akun, bisa diperbarui). */
    public function platformReview(Request $request)
    {
        $user = $request->user();
        abort_if($user->isAdmin(), 403);

        $data = $request->validate([
            'rating' => 'required|integer|between:1,5',
            'judul' => 'nullable|string|max:120',
            'komentar' => 'required|string|min:5|max:1000',
        ]);

        $review = PlatformReview::where('user_id', $user->id)->first() ?? new PlatformReview();
        $isNew = ! $review->exists;
        $review->user_id = $user->id;
        $review->fill(['rating' => $data['rating'], 'title' => $data['judul'] ?? null, 'comment' => $data['komentar']]);
        if ($isNew) $review->status = 'tayang';
        $review->save();

        Activity::log($isNew ? 'Ulasan platform' : 'Ubah ulasan platform', 'Funfull', $data['rating'].'★', $review);

        return back()->with('status', 'Terima kasih! Ulasanmu untuk Funfull sudah disimpan.');
    }

    public function notifications(Request $request)
    {
        $items = $request->user()->userNotifications()->latest()->limit(15)->get(['id', 'title', 'body', 'url', 'read_at', 'created_at']);
        return response()->json([
            'unread' => $request->user()->userNotifications()->whereNull('read_at')->count(),
            'items' => $items->map(fn ($n) => [
                'id' => $n->id, 'title' => $n->title, 'body' => $n->body, 'url' => $n->url,
                'read' => (bool) $n->read_at, 'time' => $n->created_at->diffForHumans(),
            ]),
        ]);
    }

    public function readNotifications(Request $request)
    {
        $request->user()->userNotifications()->whereNull('read_at')->update(['read_at' => now()]);
        return $request->expectsJson() ? response()->json(['ok' => true]) : back();
    }
}
