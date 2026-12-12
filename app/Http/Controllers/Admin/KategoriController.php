<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriJasa;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KategoriController extends Controller
{
    private const PESAN = [
        'nama_kategori.required' => 'Nama kategori wajib diisi.',
        'nama_kategori.max'      => 'Nama kategori maksimal 100 karakter.',
        'nama_kategori.unique'   => 'Kategori dengan nama itu sudah ada.',
    ];

    public function index()
    {
        $daftar = KategoriJasa::withCount('vendor')
            ->orderBy('nama_kategori')
            ->get();

        return view('Admin.Kategori.index', compact('daftar'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100', 'unique:kategori_jasa,nama_kategori'],
        ], self::PESAN);

        KategoriJasa::create([
            'nama_kategori' => $data['nama_kategori'],
            'status_aktif'  => true,
            'id_admin'      => $request->user('admin')->id_admin,
        ]);

        return back()->with('sukses', 'Kategori ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $kategori = KategoriJasa::findOrFail($id);

        $data = $request->validate([
            'nama_kategori' => [
                'required', 'string', 'max:100',
                Rule::unique('kategori_jasa', 'nama_kategori')->ignore($kategori->id_kategori, 'id_kategori'),
            ],
        ], self::PESAN);

        $kategori->update(['nama_kategori' => $data['nama_kategori']]);

        return back()->with('sukses', 'Nama kategori diperbarui.');
    }

    /** Tidak ada hapus: vendor masih terhubung ke kategori lewat id_kategori */
    public function ubahStatus(int $id)
    {
        $kategori = KategoriJasa::findOrFail($id);
        $kategori->update(['status_aktif' => ! $kategori->status_aktif]);

        return back()->with('sukses', "Kategori {$kategori->nama_kategori} " . ($kategori->status_aktif ? 'diaktifkan.' : 'dinonaktifkan.'));
    }
}