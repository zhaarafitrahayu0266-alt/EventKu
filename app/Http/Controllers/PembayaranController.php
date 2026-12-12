<?php

namespace App\Http\Controllers;

use App\Models\Acara;
use App\Models\Pembayaran;
use App\Models\PesananInduk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class PembayaranController extends Controller
{
    public function coba()
    {
        $this->aturMidtrans();

        $params = [
            'transaction_details' => [
                'order_id'     => 'TES-' . time(),
                'gross_amount' => 30000,
            ],
            'customer_details' => [
                'first_name' => 'Pelanggan Tes',
                'email'      => 'tes@example.com',
            ],
        ];

        $snapToken = Snap::getSnapToken($params);

        return view('pembayaran.coba', compact('snapToken'));
    }

    public function bayarDp(Acara $acara)
    {
        abort_unless($acara->id_pelanggan === auth('pelanggan')->id(), 404);

        $pesanan = $acara->pesananInduk;

        if (! $pesanan || $pesanan->status !== 'menunggu_dp') {
            return back()->with('error', 'DP belum bisa dibayar. Tunggu semua vendor menerima.');
        }

        $nominal = (int) round($pesanan->nominal_dp);
        if ($nominal <= 0) {
            return back()->with('error', 'Nominal DP tidak valid.');
        }

        // Percobaan lama yang belum dibayar ditandai kedaluwarsa supaya tidak menumpuk
        Pembayaran::where('id_pesanan_induk', $pesanan->id_pesanan_induk)
            ->where('jenis_pembayaran', 'dp')
            ->where('status_pembayaran', 'pending')
            ->update(['status_pembayaran' => 'kedaluwarsa']);

        $bayar = Pembayaran::create([
            'id_pesanan_induk'  => $pesanan->id_pesanan_induk,
            'jenis_pembayaran'  => 'dp',
            'nominal'           => $nominal,
            'status_pembayaran' => 'pending',
        ]);

        $orderId = 'DP-' . $bayar->id_pembayaran . '-' . time();
        $bayar->update(['referensi_gateway' => $orderId]);

        $this->aturMidtrans();

        $pelanggan = auth('pelanggan')->user();

        $snapToken = Snap::getSnapToken([
            'transaction_details' => [
                'order_id'     => $orderId,
                'gross_amount' => $nominal,
            ],
            'item_details' => [[
                'id'       => 'DP-' . $pesanan->id_pesanan_induk,
                'price'    => $nominal,
                'quantity' => 1,
                'name'     => 'DP 30% - ' . Str::limit($acara->nama_acara, 30, ''),
            ]],
            'customer_details' => [
                'first_name' => $pelanggan->nama,
                'email'      => $pelanggan->email ?? null,
            ],
        ]);

        return view('pembayaran.dp', compact('acara', 'snapToken', 'nominal'));
    }

    /**
     * Dipanggil saat pelanggan kembali dari popup Snap.
     * Menanyakan status ke Midtrans, jadi jalan di localhost tanpa webhook.
     */
    public function cekStatus(Acara $acara)
    {
        abort_unless($acara->id_pelanggan === auth('pelanggan')->id(), 404);

        $pesanan = $acara->pesananInduk;
        $terakhir = $pesanan
            ? Pembayaran::where('id_pesanan_induk', $pesanan->id_pesanan_induk)
                ->where('jenis_pembayaran', 'dp')
                ->whereNotNull('referensi_gateway')
                ->orderByDesc('id_pembayaran')
                ->first()
            : null;

        if ($terakhir) {
            try {
                $this->aturMidtrans();
                $this->terapkanStatus((array) Transaction::status($terakhir->referensi_gateway));
            } catch (\Throwable $e) {
                // Belum ada transaksi di Midtrans (popup ditutup sebelum memilih metode)
            }
        }

        $pesanan?->refresh();

        $pesan = $pesanan && $pesanan->status === 'dp_dibayar'
            ? 'DP berhasil dibayar.'
            : 'Pembayaran belum selesai. Kalau sudah membayar, tunggu sebentar lalu muat ulang halaman.';

        return redirect()->route('acara.show', $acara)->with('status', $pesan);
    }

    /** Webhook dari Midtrans (tanpa login, diverifikasi lewat signature). */
    public function notifikasi(Request $request)
    {
        $d = $request->all();

        $sah = hash(
            'sha512',
            ($d['order_id'] ?? '') . ($d['status_code'] ?? '') . ($d['gross_amount'] ?? '') . config('midtrans.signature_secret')
        );

        if (! hash_equals($sah, (string) ($d['signature_key'] ?? ''))) {
            abort(403);
        }

        $this->terapkanStatus($d);

        return response()->json(['ok' => true]);
    }
    
    /** Dipakai bersama oleh webhook dan cekStatus. Aman dipanggil berulang. */
    private function terapkanStatus(array $d): void
    {
        $orderId = $d['order_id'] ?? null;
        $ts      = $d['transaction_status'] ?? '';
        $fraud   = $d['fraud_status'] ?? 'accept';

        if (! $orderId) {
            return;
        }

        DB::transaction(function () use ($d, $orderId, $ts, $fraud) {
            $bayar = Pembayaran::where('referensi_gateway', $orderId)->lockForUpdate()->first();

            if (! $bayar || $bayar->status_pembayaran === 'berhasil') {
                return;
            }

            // Nominal dari Midtrans harus sama dengan yang tersimpan
            if ((int) round((float) ($d['gross_amount'] ?? 0)) !== (int) round((float) $bayar->nominal)) {
                return;
            }

            if ($ts === 'settlement' || ($ts === 'capture' && $fraud === 'accept')) {
                $bayar->update([
                    'status_pembayaran' => 'berhasil',
                    'metode_pembayaran' => $d['payment_type'] ?? null,
                    'waktu_pembayaran'  => now(),
                ]);

                PesananInduk::where('id_pesanan_induk', $bayar->id_pesanan_induk)
                    ->where('status', 'menunggu_dp')
                    ->update(['status' => 'dp_dibayar']);
            } elseif ($ts === 'expire') {
                $bayar->update(['status_pembayaran' => 'kedaluwarsa']);
            } elseif (in_array($ts, ['deny', 'cancel', 'failure'], true)) {
                $bayar->update(['status_pembayaran' => 'gagal']);
            }
        });
    }

    private function aturMidtrans(): void
    {
        Config::$serverKey    = config('midtrans.server_key');
        Config::$isProduction = config('midtrans.is_production');
        Config::$isSanitized  = config('midtrans.is_sanitized');
        Config::$is3ds        = config('midtrans.is_3ds');
    }
}