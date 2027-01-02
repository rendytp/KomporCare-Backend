<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

/** GET /api/files/{token} : menampilkan foto. Token acak 40 karakter sebagai kunci akses. */
class FileController extends Controller
{
    public function show(string $token)
    {
        $file = DB::table('uploads')->where('token', $token)->first(['mime', 'data']);
        abort_if(!$file, 404);

        return response($file->data, 200, [
            'Content-Type'           => $file->mime,
            'Cache-Control'          => 'private, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
