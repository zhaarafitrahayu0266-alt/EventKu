<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\KategoriJasa;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class RegisterController extends Controller
{
    public function create()
    {
        $kategori = KategoriJasa::where('status_aktif', true)->get();
        return view('vendor.auth.register', compact('kategori'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_usaha' => 'required|string|max:100',
            'id_kategori' => 'required|exists:kategori_jasa,id_kategori',
            'deskripsi_usaha' => 'nullable|string',
            'kota' => 'required|string|max:50',
            'no_telp' => 'required|string|max:20',
            'alamat' => 'required|string|max:255',
            'email' => ['required', 'email', 'unique:vendor,email', 'unique:users,email'],
            'password' => 'required|min:8|confirmed',
            'nama_bank' => 'required|string|max:30',
            'no_rekening' => 'required|string|max:30',
            'atas_nama_rekening' => 'required|string|max:100',
        ]);

        $hash = Hash::make($data['password']);

        $user = DB::transaction(function () use ($data, $hash) {
            Vendor::create([
                'id_kategori'        => $data['id_kategori'],
                'nama_vendor'        => $data['nama_usaha'],
                'deskripsi'          => $data['deskripsi_usaha'] ?? null,
                'kota'               => $data['kota'],
                'no_telp'            => $data['no_telp'],
                'alamat'             => $data['alamat'],
                'email'              => $data['email'],
                'password'           => $hash,
                'nama_bank'          => $data['nama_bank'],
                'no_rekening'        => $data['no_rekening'],
                'atas_nama_rekening' => $data['atas_nama_rekening'],
                'status_aktif'       => true,
            ]);

            // Akun login di tabel users (LoginController memakai tabel ini)
            $baris = [
                'name'       => $data['nama_usaha'],
                'email'      => $data['email'],
                'password'   => $hash,
                'role'       => 'vendor',
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('users', 'phone')) {
                $baris['phone'] = $data['no_telp'];
            }
            $id = DB::table('users')->insertGetId($baris);

            return User::find($id);
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/vendor/kalender')
            ->with('sukses', 'Pendaftaran berhasil. Akun vendor sudah aktif.');
    }
}