<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PortofolioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'foto' => ['required', 'array', 'min:1', 'max:6'],
            'foto.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'keterangan' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'foto.required' => 'Pilih minimal satu foto.',
            'foto.max' => 'Maksimal 6 foto sekali unggah.',
            'foto.*.image' => 'File harus berupa gambar.',
            'foto.*.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'foto.*.max' => 'Ukuran tiap foto maksimal 2 MB.',
        ];
    }
}