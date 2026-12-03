<?php

namespace App\Http\Controllers\Seller;

use App\Models\Review;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\Activity;
use Illuminate\Http\Request;

class ReviewController extends SellerController
{
    public function index(Request $request)
    {
        $store = $this->shop($request);
        $reviews = $store->reviews()->with(['user', 'product', 'orderItem'])->where('status', '!=', 'disembunyikan')->latest()->get();
        $total = $reviews->count();
        $dist = collect([5, 4, 3, 2, 1])->map(fn ($s) => [$s.' ★', $total ? round($reviews->where('rating', $s)->count() / $total * 100) : 0]);

        return view('pages.seller.ulasan', [
            'store' => $store,
            'reviews' => $reviews,
            'avg' => $total ? number_format($reviews->avg('rating'), 1) : '0.0',
            'total' => $total,
            'dist' => $dist,
            'replyRate' => $total ? round($reviews->whereNotNull('reply')->count() / $total * 100) : 0,
            'unreplied' => $reviews->whereNull('reply')->count(),
        ]);
    }

    public function reply(Request $request, Review $review)
    {
        $this->own($request, $review);
        $data = $request->validate(['balasan' => 'required|string|max:1000']);
        $review->forceFill(['reply' => $data['balasan'], 'replied_at' => now()])->save();

        Activity::log('Balas ulasan', $review->product?->name ?? 'Ulasan', $data['balasan'], $review);
        UserNotification::send($review->user_id, $this->shop($request)->name.' membalas ulasanmu', $data['balasan'], $review->product ? route('menu.show', $review->product) : null);

        return $this->done($request, 'Balasan ulasan berhasil dikirim!', ['reply' => $review->reply]);
    }

    /** Laporkan ulasan yang tidak pantas ke Admin (Moderasi Ulasan). */
    public function report(Request $request, Review $review)
    {
        $this->own($request, $review);
        $data = $request->validate(['alasan' => 'required|string|min:5|max:255']);
        $review->forceFill(['status' => 'dilaporkan', 'report_reason' => $data['alasan']])->save();

        Activity::log('Laporkan ulasan', $review->product?->name ?? 'Ulasan', $data['alasan'], $review);
        User::where('role', 'admin')->where('status', 'aktif')->pluck('id')->each(
            fn ($id) => UserNotification::send($id, 'Ulasan dilaporkan', $this->shop($request)->name.': '.$data['alasan'], '/admin/ulasan')
        );

        return back()->with('status', 'Ulasan dilaporkan ke Admin untuk ditinjau.');
    }
}
