<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Chat teknisi <-> pelanggan (percakapan yang sama dengan sisi pelanggan).
 *
 * POST /api/technician/conversations/support         buka / ambil percakapan CS
 * POST /api/technician/jobs/{code}/chat              buka / ambil percakapan
 * GET  /api/technician/conversations/{id}            detail + pesan
 * POST /api/technician/conversations/{id}/messages   kirim pesan
 */
class TechnicianChatController extends Controller
{
    public function openSupport(Request $request): JsonResponse
    {
        $user = $this->technician($request);

        // Pada percakapan support, customer_id = pemilik percakapan (di sini teknisi).
        $conv = DB::table('conversations')->where('type', 'support')
            ->where('customer_id', $user->user_id)->first();
        if ($conv) {
            return response()->json(['conversation_id' => (int) $conv->conversation_id]);
        }

        $id = DB::table('conversations')->insertGetId([
            'type' => 'support', 'customer_id' => $user->user_id, 'last_message_at' => now(),
        ], 'conversation_id');
        DB::table('chat_messages')->insert([
            'conversation_id' => $id, 'sender_id' => null, 'sender_role' => 'support',
            'body' => 'Halo! Saya tim Bantuan KomporCare. Ada kendala akun, aplikasi, atau tugas yang bisa kami bantu?',
            'is_read' => 0,
        ]);

        return response()->json(['conversation_id' => (int) $id]);
    }

    public function openForJob(Request $request, string $code): JsonResponse
    {
        $user = $this->technician($request);

        $o = DB::table('orders as o')
            ->join('technicians as t', 't.technician_id', '=', 'o.technician_id')
            ->where('t.user_id', $user->user_id)->where('o.order_code', $code)
            ->first(['o.order_id', 'o.customer_id']);
        abort_if(!$o, 404, 'Tugas tidak ditemukan.');

        $conv = DB::table('conversations')->where('type', 'technician')
            ->where('order_id', $o->order_id)->where('technician_user_id', $user->user_id)->first();

        $id = $conv ? $conv->conversation_id : DB::table('conversations')->insertGetId([
            'type' => 'technician', 'customer_id' => $o->customer_id,
            'technician_user_id' => $user->user_id, 'order_id' => $o->order_id,
            'last_message_at' => now(),
        ], 'conversation_id');

        return response()->json(['conversation_id' => (int) $id]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $user = $this->technician($request);
        $conv = $this->own($user->user_id, $id);

        DB::table('chat_messages')->where('conversation_id', $id)
            ->where('sender_role', '!=', 'technician')->where('is_read', 0)->update(['is_read' => 1]);

        $messages = DB::table('chat_messages')->where('conversation_id', $id)
            ->orderByDesc('message_id')->limit(500)
            ->get(['message_id', 'sender_role', 'body', 'created_at'])
            ->reverse() // 500 pesan TERBARU, ditampilkan urut lama -> baru
            ->map(fn ($m) => [
                'message_id' => (int) $m->message_id, 'sender_role' => $m->sender_role,
                'body' => $m->body, 'created_at' => $m->created_at,
            ])->values();

        $customer = DB::table('users')->where('user_id', $conv->customer_id)->first(['full_name', 'phone']);

        $order = null;
        if ($conv->order_id) {
            $o = DB::table('orders as o')
                ->join('order_services as os', 'os.order_id', '=', 'o.order_id')
                ->join('services as s', 's.service_id', '=', 'os.service_id')
                ->where('o.order_id', $conv->order_id)->orderBy('os.order_service_id')
                ->first(['o.order_code', 'o.status', 'o.scheduled_at', 'o.total_price',
                    's.name as service_name', 's.est_duration_min']);
            if ($o) {
                $order = [
                    'order_code' => $o->order_code, 'status' => $o->status, 'scheduled_at' => $o->scheduled_at,
                    'service_name' => $o->service_name,
                    'est_duration_min' => $o->est_duration_min === null ? null : (int) $o->est_duration_min,
                    'total_price' => (float) $o->total_price,
                ];
            }
        }

        $support = $conv->type === 'support';

        return response()->json([
            'conversation' => [
                'conversation_id' => (int) $conv->conversation_id,
                'type'            => $conv->type,
                'title'           => $support ? 'Bantuan KomporCare' : ($customer->full_name ?? 'Pelanggan'),
                'subtitle'        => $support ? 'Tim dukungan resmi' : 'Pelanggan',
                'phone'           => $support ? null : ($customer->phone ?? null),
                'order'           => $order,
            ],
            'messages' => $messages,
        ]);
    }

    public function send(Request $request, int $id): JsonResponse
    {
        $user = $this->technician($request);
        $this->own($user->user_id, $id);

        $data = $request->validate(['body' => ['required', 'string', 'max:2000']],
            ['body.required' => 'Pesan tidak boleh kosong.']);
        $body = trim($data['body']);
        abort_if($body === '', 422, 'Pesan tidak boleh kosong.');

        $msgId = DB::table('chat_messages')->insertGetId([
            'conversation_id' => $id, 'sender_id' => $user->user_id,
            'sender_role' => 'technician', 'body' => $body, 'is_read' => 0,
        ], 'message_id');
        DB::table('conversations')->where('conversation_id', $id)->update(['last_message_at' => now()]);

        $m = DB::table('chat_messages')->where('message_id', $msgId)
            ->first(['message_id', 'sender_role', 'body', 'created_at']);

        return response()->json(['message' => [
            'message_id' => (int) $m->message_id, 'sender_role' => $m->sender_role,
            'body' => $m->body, 'created_at' => $m->created_at,
        ]], 201);
    }

    private function technician(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === 'technician', 403, 'Halaman ini khusus Teknisi.');
        return $user;
    }

    private function own(int $userId, int $id): object
    {
        $c = DB::table('conversations')->where('conversation_id', $id)
            ->where(fn ($q) => $q
                ->where(fn ($w) => $w->where('type', 'technician')->where('technician_user_id', $userId))
                ->orWhere(fn ($w) => $w->where('type', 'support')->where('customer_id', $userId)))
            ->first();
        abort_if(!$c, 404, 'Percakapan tidak ditemukan.');
        return $c;
    }
}
