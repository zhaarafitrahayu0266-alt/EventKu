<?php

namespace App\Http\Controllers;

use App\Models\Acara;
use App\Models\Pembayaran;
use App\Models\PesananInduk;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class PembayaranController extends Controller
{
    public const HARI_JATUH_TEMPO = 7;

    public static function jatuhTempo(Acara $acara): Carbon
    {
        $tempo = Carbon::parse($acara->tanggal_acara)->subDays(self::HARI_JATUH_TEMPO)->endOfDay();

        return $tempo->isPast() ? now()->endOfDay() : $tempo;
    }

    public function coba()
    {
        $this->aturMidtrans();

        $snapToken = Snap::getSnapToken([
            'transaction_details' => ['order_id' => 'TES-' . time(), 'gross_amount' => 30000],
            'customer_details'    => ['first_name' => 'Pelanggan Tes', 'email' => 'tes@example.com'],
        ]);

        return view('pembayaran.coba', compact('snapToken'));
    }

    public function bayarDp(Acara $acara)
    {
        abort_unless($acara->id_pelanggan === auth('pelanggan')->id(), 404);

        if (auth('pelanggan')->user()->status_verifikasi !== 'terverifikasi') {
            return redirect()->route('pelanggan.profil')
                ->with('error', 'Lengkapi data diri dulu sebelum membayar DP.');
        }

        $pesanan = $acara->pesananInduk;

        if (! $pesanan || $pesanan->status !== 'menunggu_dp') {
            return back()->with('error', 'DP belum bisa dibayar. Tunggu semua vendor menerima.');
        }
        if (app(\App\Services\PesananService::class)->adaBentrokTanggal($pesanan->id_pesanan_induk)) {
            return back()->with('error', 'Tanggal acara sudah diambil pelanggan lain untuk salah satu vendor. Ganti vendor atau tanggal.');
        }
        return $this->mulaiPembayaran($acara, $pesanan, 'dp', (int) round($pesanan->nominal_dp));
    }

    public function bayarPelunasan(Acara $acara)
    {
        abort_unless($acara->id_pelanggan === auth('pelanggan')->id(), 404);

        $pesanan = $acara->pesananInduk;

        if (! $pesanan || $pesanan->status !== 'dp_dibayar') {
            return back()->with('error', 'Pelunasan hanya bisa setelah DP dibayar.');
        }

        return $this->mulaiPembayaran($acara, $pesanan, 'pelunasan', (int) round($pesanan->nominal_pelunasan));
    }

    private function mulaiPembayaran(Acara $acara, $pesanan, string $jenis, int $nominal)
    {
        if ($nominal <= 0) {
            return back()->with('error', 'Nominal pembayaran tidak valid.');
        }

        Pembayaran::where('id_pesanan_induk', $pesanan->id_pesanan_induk)
            ->where('jenis_pembayaran', $jenis)
            ->where('status_pembayaran', 'pending')
            ->update(['status_pembayaran' => 'kedaluwarsa']);

        $bayar = Pembayaran::create([
            'id_pesanan_induk'  => $pesanan->id_pesanan_induk,
            'jenis_pembayaran'  => $jenis,
            'nominal'           => $nominal,
            'status_pembayaran' => 'pending',
        ]);

        $orderId = ($jenis === 'dp' ? 'DP-' : 'LN-') . $bayar->id_pembayaran . '-' . time();
        $bayar->update(['referensi_gateway' => $orderId]);

        $this->aturMidtrans();
        $pelanggan = auth('pelanggan')->user();

        $snapToken = Snap::getSnapToken([
            'transaction_details' => ['order_id' => $orderId, 'gross_amount' => $nominal],
            'item_details' => [[
                'id'       => $jenis . '-' . $pesanan->id_pesanan_induk,
                'price'    => $nominal,
                'quantity' => 1,
                'name'     => ($jenis === 'dp' ? 'DP 30% - ' : 'Pelunasan - ') . Str::limit($acara->nama_acara, 30, ''),
            ]],
            'customer_details' => ['first_name' => $pelanggan->nama, 'email' => $pelanggan->email],
        ]);

        return view('pembayaran.dp', compact('acara', 'snapToken', 'nominal', 'jenis'));
    }

    public function cekStatus(Acara $acara)
    {
        abort_unless($acara->id_pelanggan === auth('pelanggan')->id(), 404);

        $pesanan = $acara->pesananInduk;
        $terakhir = $pesanan
            ? Pembayaran::where('id_pesanan_induk', $pesanan->id_pesanan_induk)
                ->whereNotNull('referensi_gateway')
                ->orderByDesc('id_pembayaran')
                ->first()
            : null;

        if ($terakhir) {
            try {
                $this->aturMidtrans();
                $this->terapkanStatus((array) Transaction::status($terakhir->referensi_gateway));
            } catch (\Throwable $e) {
                // Belum ada transaksi di Midtrans
            }
            $terakhir->refresh();
        }

        $pesan = $terakhir && $terakhir->status_pembayaran === 'berhasil'
            ? 'Pembayaran berhasil.'
            : 'Pembayaran belum selesai. Kalau sudah membayar, muat ulang sebentar lagi.';

        return redirect()->route('acara.show', $acara)->with('status', $pesan);
    }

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

            if ((int) round((float) ($d['gross_amount'] ?? 0)) !== (int) round((float) $bayar->nominal)) {
                return;
            }

            if ($ts === 'settlement' || ($ts === 'capture' && $fraud === 'accept')) {
                $bayar->update([
                    'status_pembayaran' => 'berhasil',
                    'metode_pembayaran' => $d['payment_type'] ?? null,
                    'waktu_pembayaran'  => now(),
                ]);

                $pesanan = PesananInduk::where('id_pesanan_induk', $bayar->id_pesanan_induk)->lockForUpdate()->first();

                if ($bayar->jenis_pembayaran === 'dp' && $pesanan->status === 'menunggu_dp') {
                    PesananInduk::where('id_pesanan_induk', $pesanan->id_pesanan_induk)->update([
                        'status'                => 'dp_dibayar',
                        'jatuh_tempo_pelunasan' => self::jatuhTempo(Acara::findOrFail($pesanan->id_acara)),
                    ]);
                                        try {
                        app(\App\Services\PesananService::class)->kunciTanggal($pesanan->id_pesanan_induk);
                    } catch (\Throwable $e) {
                        report($e); // pembayaran tetap tercatat
                    }
                } elseif ($bayar->jenis_pembayaran === 'pelunasan' && $pesanan->status === 'dp_dibayar') {
                    PesananInduk::where('id_pesanan_induk', $pesanan->id_pesanan_induk)->update([
                        'status'        => 'lunas',
                        'tanggal_lunas' => now(),
                    ]);
                    try {
        app(\App\Services\KomisiService::class)->catat($pesanan->id_pesanan_induk);
    } catch (\Throwable $e) {
        report($e); // pembayaran tetap tercatat
    }
                }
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