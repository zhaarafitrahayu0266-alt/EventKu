<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PendapatanController extends Controller
{
    // Dana dari pesanan lunas (UC-14). Yang dikembalikan karena batal tidak dihitung.
    private const STATUS_DANA = ['dapat_dicairkan', 'dicairkan'];

    private const MINIMAL = 10000;

    private function idVendor(): int
    {
        $id = auth('vendor')->id();
        abort_if(! $id, 403, 'Halaman ini hanya untuk vendor.');

        return (int) $id;
    }

    /** Transaksi escrow milik vendor ini. */
    private function dana(int $id)
    {
        return DB::table('transaksi_escrow as t')
            ->join('sub_pesanan as s', 's.id_sub_pesanan', '=', 't.id_sub_pesanan')
            ->where('s.id_vendor', $id)
            ->whereIn('t.status', self::STATUS_DANA);
    }

    /** Total pendapatan bersih, total yang sudah diajukan, dan saldo yang bisa dicairkan. */
    private function hitungSaldo(int $id): array
    {
        $total = (float) $this->dana($id)->sum('t.nominal_bersih_vendor');

        // Pengajuan yang ditolak mengembalikan saldo, sisanya dianggap terpakai
        $diajukan = (float) DB::table('pengajuan_pencairan_dana')
            ->where('id_vendor', $id)
            ->where('status', '!=', 'ditolak')
            ->sum('nominal_diajukan');

        return [$total, $diajukan, max(0, $total - $diajukan)];
    }

    public function index()
    {
        $id = $this->idVendor();
        [$total, $diajukan, $saldo] = $this->hitungSaldo($id);

        $vendor = DB::table('vendor')->where('id_vendor', $id)->first();

        $rekeningLengkap = $vendor->nama_bank && $vendor->no_rekening && $vendor->atas_nama_rekening;

        $adaMenunggu = DB::table('pengajuan_pencairan_dana')
            ->where('id_vendor', $id)->where('status', 'menunggu')->exists();

        $riwayat = DB::table('pengajuan_pencairan_dana')
            ->where('id_vendor', $id)
            ->orderByDesc('id_pengajuan')
            ->limit(20)
            ->get();

        $sumber = $this->dana($id)
            ->leftJoin('acara as a', 'a.id_acara', '=', 's.id_acara')
            ->orderByDesc('s.id_sub_pesanan')
            ->limit(10)
            ->select('s.id_sub_pesanan', 't.nominal_bersih_vendor as subtotal', 'a.nama_acara', 'a.tanggal_acara')
            ->get();

        return view('vendor.pendapatan', [
            'vendor' => $vendor,
            'total' => $total,
            'diajukan' => $diajukan,
            'saldo' => $saldo,
            'rekeningLengkap' => $rekeningLengkap,
            'adaMenunggu' => $adaMenunggu,
            'minimal' => self::MINIMAL,
            'riwayat' => $riwayat,
            'sumber' => $sumber,
        ]);
    }

    public function simpanRekening(Request $request)
    {
        $data = $request->validate([
            'nama_bank' => ['required', 'string', 'max:100'],
            'no_rekening' => ['required', 'regex:/^[0-9]{6,30}$/'],
            'atas_nama_rekening' => ['required', 'string', 'max:100'],
        ], [
            'no_rekening.regex' => 'Nomor rekening hanya berisi angka (6 sampai 30 digit).',
        ]);

        DB::table('vendor')->where('id_vendor', $this->idVendor())->update($data);

        return back()->with('sukses', 'Data rekening disimpan.');
    }

    public function ajukan(Request $request)
    {
        $id = $this->idVendor();

        $nominal = (int) preg_replace('/\D/', '', (string) $request->input('nominal'));

        if ($nominal < self::MINIMAL) {
            return back()->withInput()->with('error', 'Nominal minimal Rp ' . number_format(self::MINIMAL, 0, ',', '.') . '.');
        }

        $galat = DB::transaction(function () use ($id, $nominal) {
            // Kunci baris vendor supaya dua klik bersamaan tidak lolos dua-duanya
            $vendor = DB::table('vendor')->where('id_vendor', $id)->lockForUpdate()->first();

            if (! ($vendor->nama_bank && $vendor->no_rekening && $vendor->atas_nama_rekening)) {
                return 'Lengkapi data rekening dulu sebelum mengajukan pencairan.';
            }

            $adaMenunggu = DB::table('pengajuan_pencairan_dana')
                ->where('id_vendor', $id)->where('status', 'menunggu')->exists();
            if ($adaMenunggu) {
                return 'Masih ada pengajuan pencairan yang menunggu diproses.';
            }

            [, , $saldo] = $this->hitungSaldo($id);
            if ($nominal > $saldo) {
                return 'Nominal melebihi saldo yang bisa dicairkan (Rp ' . number_format($saldo, 0, ',', '.') . ').';
            }

            DB::table('pengajuan_pencairan_dana')->insert([
                'id_vendor' => $id,
                'nominal_diajukan' => $nominal,
                'status' => 'menunggu',
                'tanggal_pengajuan' => now(),
            ]);

            return null;
        });

        if ($galat) {
            return back()->withInput()->with('error', $galat);
        }

        return back()->with('sukses', 'Pengajuan pencairan terkirim. Admin akan memprosesnya.');
    }
}