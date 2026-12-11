<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DataDiriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $sudahAdaKtp = (bool) auth('pelanggan')->user()?->foto_ktp_url;

        return [
            'alamat' => ['required', 'string', 'max:255'],
            'link_medsos' => ['required', 'url', 'max:255'],
            'foto_ktp' => [$sudahAdaKtp ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'setuju_disclaimer' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'alamat.required' => 'Alamat wajib diisi.',
            'link_medsos.required' => 'Link sosial media wajib diisi.',
            'link_medsos.url' => 'Gunakan link lengkap, contoh https://instagram.com/namakamu.',
            'foto_ktp.required' => 'Foto KTP wajib diunggah.',
            'foto_ktp.image' => 'File harus berupa gambar.',
            'foto_ktp.mimes' => 'Format foto harus JPG atau PNG.',
            'foto_ktp.max' => 'Ukuran foto maksimal 2 MB.',
            'foto_ktp.uploaded' => 'Upload gagal, pastikan ukuran foto di bawah 2 MB.',
            'setuju_disclaimer.accepted' => 'Kamu harus menyetujui disclaimer pembatalan.',
        ];
    }
}