<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

abstract class Controller
{
    /** User yang login, ditolak (403) bila bukan Pelanggan. */
    protected function customer(Request $request): User
    {
        $user = $request->user();
        abort_unless($user->role === 'customer', 403, 'Halaman ini khusus Pelanggan.');

        return $user;
    }
}
