<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PhotoStore
{
    private const MAX_BYTES = 1_500_000;

    /** Simpan foto base64 (JPG/PNG/WEBP). Mengembalikan path relatif terhadap /api. */
    public static function save(string $base64, int $userId, ?int $orderId = null): string
    {
        $bytes = base64_decode($base64, true);
        abort_if($bytes === false || $bytes === '', 422, 'Foto tidak terbaca.');
        abort_if(strlen($bytes) > self::MAX_BYTES, 422, 'Ukuran foto maksimal 1,5 MB.');

        $mime = @getimagesizefromstring($bytes)['mime'] ?? null;
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 422, 'Foto harus JPG, PNG, atau WEBP.');

        $token = Str::random(40);
        DB::table('uploads')->insert([
            'token' => $token, 'user_id' => $userId, 'order_id' => $orderId,
            'mime' => $mime, 'data' => $bytes,
        ]);

        return '/files/' . $token;
    }

    public static function forOrder(int $orderId): array
    {
        return DB::table('uploads')->where('order_id', $orderId)->orderBy('upload_id')
            ->pluck('token')->map(fn ($t) => '/files/' . $t)->all();
    }
}
