<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaketLayananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('vendor')->check();
    }

    /** Harga boleh diketik "1.500.000" atau "Rp 1500000": ambil angkanya saja. */
    protected function prepareForValidation(): void
    {
        if ($this->has('harga')) {
            $this->merge(['harga' => preg_replace('/\D+/', '', (string) $this->input('harga'))]);
        }
    }

    public function rules(): array
    {
        return [
            'nama_paket' => ['required', 'string', 'max:100'],
            'deskripsi'  => ['nullable', 'string', 'max:1000'],
            'harga'      => ['required', 'integer', 'min:1000', 'max:1000000000'],
            'status_aktif' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_paket.required' => 'Nama paket wajib diisi.',
            'nama_paket.max' => 'Nama paket maksimal 100 karakter.',
            'deskripsi.max' => 'Deskripsi maksimal 1000 karakter.',
            'harga.required' => 'Harga wajib diisi.',
            'harga.integer' => 'Harga harus berupa angka.',
            'harga.min' => 'Harga minimal Rp 1.000.',
            'harga.max' => 'Harga terlalu besar.',
        ];
    }

    /** Data siap simpan (id_vendor ditambahkan oleh controller, bukan dari form). */
    public function dataPaket(): array
    {
        return [
            'nama_paket'   => trim($this->validated('nama_paket')),
            'deskripsi'    => $this->validated('deskripsi') ?: null,
            'harga'        => (int) $this->validated('harga'),
            'status_aktif' => $this->boolean('status_aktif'),
        ];
    }
}