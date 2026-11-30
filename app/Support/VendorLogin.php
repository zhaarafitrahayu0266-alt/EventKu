<?php

namespace App\Support;

use App\Models\Vendor;
use Illuminate\Support\Facades\Auth;

class VendorLogin
{
    /** Mengembalikan id_vendor yang sedang login, atau null. */
    public static function id(): ?int
    {
        // 1) Guard khusus vendor (kalau ada dan dipakai)
        try {
            $g = Auth::guard('vendor');
            if ($g->check()) {
                $u = $g->user();
                return (int) ($u->id_vendor ?? $g->id());
            }
        } catch (\Throwable $e) {
            // guard 'vendor' tidak ada, lanjut
        }

        // 2) Disimpan di session
        foreach (['vendor_id', 'id_vendor'] as $kunci) {
            if (session()->has($kunci)) {
                return (int) session($kunci);
            }
        }

        // 3) Akun users dengan role vendor, dicocokkan lewat email
        $user = Auth::user();
        if ($user && ($user->role ?? null) === 'vendor') {
            $id = Vendor::where('email', $user->email)->value('id_vendor');
            return $id ? (int) $id : null;
        }

        return null;
    }
}