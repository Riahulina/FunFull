<?php

namespace App\Http\Controllers\Seller;

use App\Models\Complaint;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Pengaduan dari Seller ke Admin (kendala transaksi, pelanggan, atau platform). */
class ComplaintController extends SellerController
{
    public const TOPICS = ['Kendala transaksi', 'Pelanggan bermasalah', 'Kendala aplikasi', 'Pencairan dana', 'Lainnya'];

    public function store(Request $request)
    {
        $store = $this->shop($request);
        $data = $request->validate([
            'judul' => 'required|in:'.implode(',', self::TOPICS),
            'pesanan' => 'nullable|string|max:30',
            'deskripsi' => 'required|string|min:10|max:2000',
            'bukti' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:2048',
        ]);

        $order = null;
        if (! empty($data['pesanan'])) {
            $order = $store->orders()->where('code', ltrim(trim($data['pesanan']), '#'))->first();
            if (! $order) {
                return back()->withErrors(['pesanan' => 'Kode pesanan tidak ditemukan di toko ini.'])->withInput();
            }
        }

        $c = new Complaint(['title' => $data['judul'], 'description' => $data['deskripsi'], 'refund_amount' => 0]);
        $c->forceFill([
            'code' => $this->code(), 'order_id' => $order?->id, 'user_id' => $request->user()->id,
            'store_id' => $store->id, 'reporter_type' => 'seller', 'status' => 'baru',
        ]);
        if ($request->hasFile('bukti')) {
            $c->evidence_path = $request->file('bukti')->store('complaints', 'local');
        }
        $c->save();

        Activity::log('Pengaduan seller', $c->code, $data['judul'], $c);
        User::where('role', 'admin')->where('status', 'aktif')->pluck('id')->each(
            fn ($id) => UserNotification::send($id, 'Pengaduan Seller '.$c->code, $store->name.': '.$data['judul'], '/admin/pengaduan')
        );

        return back()->with('status', 'Pengaduan '.$c->code.' terkirim ke Admin.');
    }

    private function code(): string
    {
        do { $code = 'GS'.strtoupper(Str::random(6)); } while (Complaint::where('code', $code)->exists());
        return $code;
    }
}
