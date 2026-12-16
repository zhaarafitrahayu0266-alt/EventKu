<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Acara;
use App\Models\ItemSubPesanan;
use App\Models\PaketLayanan;
use App\Models\SubPesanan;
use App\Services\PesananService;
use Illuminate\Http\Request;
use RuntimeException;

class AcaraController extends Controller
{
    public function __construct(private PesananService $layanan)
    {
        
    }

    private function idPelanggan(Request $request): int
    {
        return (int) $request->user('pelanggan')->id_pelanggan;
    }

    /** Pastikan acara milik pelanggan yang sedang login. */
    private function milikku(Request $request, Acara $acara): Acara
    {
        abort_unless((int) $acara->id_pelanggan === $this->idPelanggan($request), 404);

        return $acara;
    }

    public function index(Request $request)
    {
        $daftar = Acara::with('pesananInduk')
            ->where('id_pelanggan', $this->idPelanggan($request))
            ->orderBy('tanggal_acara')
            ->get();

        return view('Pelanggan.Acara.index', compact('daftar'));
    }

    public function create()
    {
        return view('Pelanggan.Acara.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_acara'    => ['required', 'string', 'max:150'],
            'tanggal_acara' => ['required', 'date', 'after_or_equal:today'],
            'lokasi'        => ['required', 'string', 'max:255'],
        ], [
            'nama_acara.required'         => 'Nama acara wajib diisi.',
            'tanggal_acara.required'      => 'Tanggal acara wajib diisi.',
            'tanggal_acara.after_or_equal' => 'Tanggal acara tidak boleh sudah lewat.',
            'lokasi.required'             => 'Lokasi wajib diisi.',
        ]);

        $acara = $this->layanan->buatAcara($this->idPelanggan($request), $data);

        // Paket yang tadi dipilih dari katalog sebelum acara dibuat
        if ($idPaket = $request->session()->pull('paket_tertunda')) {
            $paket = PaketLayanan::find($idPaket);
            if ($paket) {
                try {
                    $this->layanan->tambahPaket($acara->fresh('pesananInduk'), $paket);
                } catch (RuntimeException $e) {
                    return redirect()->route('acara.show', $acara)->with('galat', $e->getMessage());
                }
            }
        }

        return redirect()->route('acara.show', $acara)->with('sukses', 'Acara dibuat.');
    }

    public function show(Request $request, Acara $acara)
    {
        $this->milikku($request, $acara);
        $acara->load(['pesananInduk', 'subPesanan.vendor', 'subPesanan.item.paket']);

        // SEMENTARA: daftar paket untuk mengetes tanpa katalog. Hapus bila tombol katalog sudah masuk.
        $paketSementara = app()->environment('local')
            ? PaketLayanan::with('vendor')->where('status_aktif', true)->orderBy('id_vendor')->get()
            : collect();

        return view('Pelanggan.Acara.show', compact('acara', 'paketSementara'));
    }

    /** Dipanggil tombol "Tambahkan ke acara" di katalog (route: acara.item.store). */
    public function itemStore(Request $request)
    {
        $data = $request->validate([
            'id_paket'  => ['required', 'integer', 'exists:paket_layanan,id_paket'],
            'id_acara'  => ['nullable', 'integer', 'exists:acara,id_acara'],
            'jumlah'    => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $paket = PaketLayanan::findOrFail($data['id_paket']);

        if (! empty($data['id_acara'])) {
            $acara = $this->milikku($request, Acara::findOrFail($data['id_acara']));
        } else {
            // Tanpa id_acara: pakai acara draft terbaru milik pelanggan
            $acara = Acara::where('id_pelanggan', $this->idPelanggan($request))
                ->whereDate('tanggal_acara', '>=', today())
                ->whereHas('pesananInduk', fn ($q) => $q->where('status', 'draft'))
                ->orderByDesc('id_acara')
                ->first();

            if (! $acara) {
                $request->session()->put('paket_tertunda', $paket->id_paket);

                return redirect()->route('acara.create')
                    ->with('info', 'Buat acara dulu, paket yang kamu pilih akan otomatis ditambahkan.');
            }
        }

        try {
            $this->layanan->tambahPaket($acara->load('pesananInduk'), $paket, (int) ($data['jumlah'] ?? 1));
        } catch (RuntimeException $e) {
            return redirect()->route('acara.show', $acara)->with('galat', $e->getMessage());
        }

        return redirect()->route('acara.show', $acara)->with('sukses', 'Paket ditambahkan ke acara "'.$acara->nama_acara.'".');
    }

    public function itemDestroy(Request $request, ItemSubPesanan $item)
    {
        $acara = $this->milikku($request, $item->subPesanan->acara);

        try {
            $this->layanan->hapusItem($item);
        } catch (RuntimeException $e) {
            return redirect()->route('acara.show', $acara)->with('galat', $e->getMessage());
        }

        return redirect()->route('acara.show', $acara)->with('sukses', 'Item dihapus.');
    }

    public function subDestroy(Request $request, SubPesanan $sub)
    {
        $acara = $this->milikku($request, $sub->acara);

        try {
            $this->layanan->hapusVendor($sub);
        } catch (RuntimeException $e) {
            return redirect()->route('acara.show', $acara)->with('galat', $e->getMessage());
        }

        return redirect()->route('acara.show', $acara)->with('sukses', 'Vendor dihapus dari acara.');
    }

    public function ajukan(Request $request, Acara $acara)
    {
        $this->milikku($request, $acara);
        $acara->load('pesananInduk');

        try {
            $jumlah = $this->layanan->ajukan($acara);
        } catch (RuntimeException $e) {
            return redirect()->route('acara.show', $acara)->with('galat', $e->getMessage());
        }

        return redirect()->route('acara.show', $acara)
            ->with('sukses', "Pengajuan dikirim ke {$jumlah} vendor. Mereka punya waktu 24 jam untuk menjawab.");
    }
}