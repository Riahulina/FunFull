<?php

namespace App\Http\Controllers\Seller;

use App\Models\Complaint;
use App\Models\UserNotification;
use App\Services\PaymentService;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Pengaduan & pengajuan refund dari pelanggan untuk toko ini. Tidak ada transfer dana (payment gateway belum ada). */
class RefundController extends SellerController
{
    public function index()
    {
        return view('pages.seller.refund');
    }

    public function data(Request $request)
    {
        $rows = $this->shop($request)->complaints()->where('reporter_type', 'pelanggan')->with(['order', 'user'])->latest()->get()->map(fn (Complaint $c) => [
            'id' => $c->code,
            'order' => '#'.$c->order->code,
            'customer' => $c->user->name,
            'reason' => $c->title,
            'description' => $c->description,
            'amount' => $c->refund_amount,
            'evidence' => $c->evidenceExists() ? $c->evidenceUrl() : null,
            'status' => $c->refundLabel(),
            'refund_status' => $c->refund_amount > 0 && $c->status === 'refund_disetujui' ? $c->refundStatusLabel() : null,
            'response' => $c->seller_response,
            'date' => $c->created_at->format('d M Y H.i'),
        ]);

        return response()->json(['rows' => $rows]);
    }

    public function decide(Request $request, string $code, PaymentService $payments)
    {
        $complaint = Complaint::where('code', $code)->where('reporter_type', 'pelanggan')->firstOrFail();
        $this->own($request, $complaint);

        $data = $request->validate([
            'status' => ['required', Rule::in(['Refund disetujui', 'Refund ditolak', 'Selesai'])],
            'alasan' => 'required|string|min:3|max:1000',
        ]);
        if (! $complaint->isOpen()) {
            return response()->json(['message' => 'Pengajuan ini sudah diputuskan.'], 422);
        }

        $status = ['Refund disetujui' => 'refund_disetujui', 'Refund ditolak' => 'refund_ditolak', 'Selesai' => 'selesai'][$data['status']];
        if ($complaint->refund_amount === 0 && $status !== 'selesai') {
            $status = 'selesai';
        }

        $complaint->forceFill(['status' => $status, 'seller_response' => $data['alasan'], 'decided_at' => now()])->save();
        if ($status === 'refund_disetujui') {
            // dana dikembalikan lewat payment gateway (mode manual: tercatat "menunggu diproses")
            $payments->refundComplaint($complaint);
        }

        Activity::log('Keputusan refund', $complaint->code, $complaint->statusLabel().': '.$data['alasan'], $complaint);
        UserNotification::send($complaint->user_id, 'Pengaduan '.$complaint->code.': '.$complaint->statusLabel(), $data['alasan'], route('orders.track', $complaint->order));

        return response()->json(['message' => 'Keputusan refund dicatat.', 'status' => $complaint->refundLabel()]);
    }
}
