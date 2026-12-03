<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\Order;
use App\Models\Review;
use App\Models\UserNotification;
use App\Services\CheckoutService;
use App\Services\PaymentService;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Pesanan dari sisi pelanggan: riwayat, lacak, batal, ulasan, pengaduan/refund. */
class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = $request->user()->orders()->with(['items', 'store', 'payment'])->latest()->get();
        return view('pages.riwayat-pesanan', compact('orders'));
    }

    public function latest(Request $request)
    {
        $order = $request->user()->orders()->latest()->first();
        return $order ? redirect()->route('orders.track', $order) : redirect('/riwayat-pesanan');
    }

    public function show(Request $request, Order $order)
    {
        $this->authorizeOwner($request, $order);
        $order->load(['items.review', 'store', 'complaints', 'payment']);
        return view('pages.lacak-pesanan', compact('order'));
    }

    public function cancel(Request $request, Order $order, CheckoutService $checkout, PaymentService $payments)
    {
        $this->authorizeOwner($request, $order);
        $data = $request->validate(['alasan' => 'nullable|string|max:255']);
        if (! $order->canBeCancelledByCustomer()) {
            return back()->withErrors(['order' => 'Pesanan yang sudah dibayar/diproses tidak dapat dibatalkan. Ajukan pengaduan bila ada kendala.']);
        }

        // pembayaran online belum lunas = satu tagihan untuk seluruh checkout → semua pesanannya ikut dibatalkan
        $payment = $order->payment;
        $targets = $payment && $payment->isPending()
            ? $payment->orders()->where('status', 'menunggu')->where('payment_status', 'belum_bayar')->get()
            : collect([$order]);

        $reason = ($data['alasan'] ?? null) ?: 'Dibatalkan oleh pelanggan.';
        foreach ($targets as $o) {
            $o->load('items', 'store');
            $o->forceFill(['status' => 'dibatalkan', 'cancelled_at' => now(), 'cancel_reason' => $reason])->save();
            $checkout->restock($o);
            Activity::log('Batalkan pesanan', '#'.$o->code, $reason, $o);
            UserNotification::send($o->store->user_id, 'Pesanan #'.$o->code.' dibatalkan', 'Dibatalkan oleh pelanggan.', '/seller/pesanan');
        }
        $payments->syncAfterCancel($order->fresh());

        return back()->with('status', $targets->count() > 1 ? $targets->count().' pesanan dalam satu pembayaran dibatalkan.' : 'Pesanan berhasil dibatalkan.');
    }

    public function review(Request $request, Order $order)
    {
        $this->authorizeOwner($request, $order);
        abort_unless($order->canBeReviewed(), 422, 'Ulasan hanya untuk pesanan yang sudah selesai.');

        $data = $request->validate([
            'item_id' => 'required|integer',
            'rating' => 'required|integer|between:1,5',
            'komentar' => 'nullable|string|max:1000',
        ]);

        $item = $order->items()->whereKey($data['item_id'])->firstOrFail();
        if ($item->review()->exists()) {
            return back()->withErrors(['review' => 'Menu ini sudah kamu ulas.']);
        }

        $review = new Review(['rating' => $data['rating'], 'comment' => $data['komentar'] ?? null]);
        $review->forceFill([
            'user_id' => $request->user()->id, 'store_id' => $order->store_id, 'product_id' => $item->product_id,
            'order_id' => $order->id, 'order_item_id' => $item->id, 'status' => 'tayang',
        ])->save();

        Activity::log('Beri ulasan', $item->product_name, $data['rating'].'★ · #'.$order->code, $review);
        UserNotification::send($order->store->user_id, 'Ulasan baru '.$data['rating'].'★', $item->product_name.' diulas oleh '.$request->user()->name, '/seller/ulasan');

        return back()->with('status', 'Terima kasih atas ulasanmu!');
    }

    public function complain(Request $request, Order $order)
    {
        $this->authorizeOwner($request, $order);
        if (! $order->canComplain()) {
            return back()->withErrors(['complaint' => 'Pengaduan belum dapat diajukan untuk pesanan ini.']);
        }

        $data = $request->validate([
            'judul' => 'required|string|max:120',
            'deskripsi' => 'required|string|min:10|max:2000',
            'refund' => 'nullable|integer|min:0|max:'.$order->total,
            'bukti' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:2048',
        ], ['refund.max' => 'Nominal refund tidak boleh melebihi total pesanan.']);

        $complaint = new Complaint(['title' => $data['judul'], 'description' => $data['deskripsi'], 'refund_amount' => (int) ($data['refund'] ?? 0)]);
        $complaint->forceFill([
            'code' => $this->complaintCode(),
            'order_id' => $order->id, 'user_id' => $request->user()->id, 'store_id' => $order->store_id, 'status' => 'baru',
        ]);
        if ($request->hasFile('bukti')) {
            // disimpan di disk privat; hanya pelapor, seller toko terkait, dan admin yang bisa membuka
            $complaint->evidence_path = $request->file('bukti')->store('complaints', 'local');
        }
        $complaint->save();

        Activity::log('Ajukan pengaduan', $complaint->code, $data['judul'].' · #'.$order->code, $complaint);
        UserNotification::send($order->store->user_id, 'Pengaduan baru '.$complaint->code, $data['judul'], '/seller/refund');

        return back()->with('status', 'Pengaduan '.$complaint->code.' terkirim ke toko.');
    }

    /** Lampiran pengaduan (privat). */
    public function evidence(Request $request, Complaint $complaint)
    {
        $user = $request->user();
        $allowed = $user->isAdmin() || $complaint->user_id === $user->id || $complaint->store?->user_id === $user->id;
        abort_unless($allowed && $complaint->evidenceExists(), 404);
        return Storage::disk('local')->response($complaint->evidence_path);
    }

    private function authorizeOwner(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
    }

    private function complaintCode(): string
    {
        do { $code = 'G'.strtoupper(Str::random(6)); } while (Complaint::where('code', $code)->exists());
        return $code;
    }
}
