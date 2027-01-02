<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PhotoStore;
use App\Services\TechnicianMatcher;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Sisi TEKNISI.
 *
 * GET  /api/technician/home                     beranda: status, statistik, tugas berikutnya
 * POST /api/technician/availability             {available}
 * POST /api/technician/location                 {lat, lng}  (dipakai pencocokan & pelacakan)
 * GET  /api/technician/jobs/{code}              detail tugas
 * POST /api/technician/jobs/{code}/depart       accepted   -> on_the_way
 * POST /api/technician/jobs/{code}/arrive       on_the_way -> in_progress
 * POST /api/technician/jobs/{code}/finish       laporan + suku cadang -> siap dibayar
 * POST /api/technician/jobs/{code}/confirm-cash uang tunai diterima -> selesai
 * GET  /api/technician/history                  riwayat (?from=&to=)
 * GET  /api/technician/account                  data akun teknisi
 */
class TechnicianController extends Controller
{
    /** Pemeriksaan akhir wajib dicentang sebelum servis dinyatakan selesai. */
    public const CHECKS = [
        'Api biru & stabil di kedua tungku',
        'Pemantik berfungsi dengan baik',
        'Sambungan gas dicek, tidak ada kebocoran',
    ];

    private const ACTIVE = ['accepted', 'on_the_way', 'in_progress'];

    /* ------------------------------ Beranda ------------------------------ */

    public function home(Request $request): JsonResponse
    {
        [$user, $t] = $this->technician($request);

        $jobs = $this->jobsQuery($t->technician_id)
            ->whereIn('o.status', self::ACTIVE)
            ->orderBy('o.scheduled_at')
            ->get();
        $items = $this->itemsFor($jobs->pluck('order_id')->all());
        $rows = $jobs->map(fn ($j) => $this->present($j, $items[$j->order_id] ?? [], $t))->values();

        // Tugas yang sedang berjalan diprioritaskan sebagai "kunjungan berikutnya".
        $order = ['on_the_way' => 0, 'in_progress' => 1, 'accepted' => 2];
        $sorted = $rows->sortBy(fn ($r) => [$order[$r['status']] ?? 9, $r['scheduled_at']])->values();
        $next = $sorted->first();
        $others = $sorted->slice(1)->values();

        $today = now()->toDateString();
        $todayCount = DB::table('orders')->where('technician_id', $t->technician_id)
            ->whereDate('scheduled_at', $today)->where('status', '!=', 'cancelled')->count();
        $waiting = DB::table('orders')->where('technician_id', $t->technician_id)
            ->where('status', 'accepted')->count();
        $doneToday = DB::table('orders')->where('technician_id', $t->technician_id)
            ->where('status', 'completed')->whereDate('completed_at', $today)->count();

        return response()->json([
            'technician' => $this->techPayload($user, $t),
            'stats'      => ['today' => $todayCount, 'waiting' => $waiting, 'done_today' => $doneToday],
            'next'       => $next,
            'others'     => $others,
            'unread'     => DB::table('notifications')->where('user_id', $user->user_id)->where('is_read', 0)->count(),
        ]);
    }

    public function availability(Request $request): JsonResponse
    {
        [$user, $t] = $this->technician($request);
        $data = $request->validate(['available' => ['required', 'boolean']]);

        if ($data['available'] && $t->verification_status !== 'verified') {
            return response()->json(['message' => 'Akun Anda belum terverifikasi.'], 422);
        }

        DB::table('technicians')->where('technician_id', $t->technician_id)
            ->update(['is_available' => $data['available'] ? 1 : 0]);

        return response()->json([
            'available' => (bool) $data['available'],
            'message'   => $data['available'] ? 'Anda tersedia untuk order.' : 'Anda tidak menerima order baru.',
        ]);
    }

    public function location(Request $request): JsonResponse
    {
        [, $t] = $this->technician($request);
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        DB::table('technicians')->where('technician_id', $t->technician_id)
            ->update(['current_lat' => $data['lat'], 'current_lng' => $data['lng']]);

        return response()->json(['ok' => true]);
    }

    /* ------------------------------ Tugas ------------------------------ */

    public function show(Request $request, string $code): JsonResponse
    {
        [, $t] = $this->technician($request);
        $o = $this->ownJob($t->technician_id, $code);
        $items = $this->itemsFor([$o->order_id])[$o->order_id] ?? [];

        $job = $this->present($o, $items, $t);
        $job['customer_phone'] = $o->customer_phone;
        $job['complaint_note'] = $o->complaint_note;
        $job['destination'] = $o->dest_lat === null ? null : ['lat' => (float) $o->dest_lat, 'lng' => (float) $o->dest_lng];
        $job['technician_location'] = $t->current_lat === null ? null
            : ['lat' => (float) $t->current_lat, 'lng' => (float) $t->current_lng];
        $job['parts'] = $this->partsFor($o->order_id);
        $job['checks'] = self::CHECKS;
        $job['photos'] = PhotoStore::forOrder($o->order_id);

        return response()->json(['job' => $job]);
    }

    public function depart(Request $request, string $code): JsonResponse
    {
        return $this->transition($request, $code, 'accepted', 'on_the_way',
            'Teknisi berangkat menuju lokasi', 'Teknisi berangkat',
            'Teknisi sedang menuju lokasi Anda.');
    }

    public function arrive(Request $request, string $code): JsonResponse
    {
        return $this->transition($request, $code, 'on_the_way', 'in_progress',
            'Teknisi tiba, servis dimulai', 'Servis dimulai',
            'Teknisi tiba dan mulai mengerjakan kompor Anda.');
    }

    public function finish(Request $request, string $code): JsonResponse
    {
        [$user, $t] = $this->technician($request);

        $data = $request->validate([
            'diagnosis'    => ['required', 'string', 'min:5', 'max:1000'],
            'action_taken' => ['required', 'string', 'min:5', 'max:1000'],
            'checks'       => ['required', 'array'],
            'checks.*'     => ['string'],
            'parts'        => ['nullable', 'array', 'max:10'],
            'parts.*.name' => ['required', 'string', 'max:60'],
            'parts.*.qty'  => ['required', 'integer', 'between:1,20'],
            'parts.*.price' => ['required', 'numeric', 'between:0,5000000'],
            'photos'   => ['nullable', 'array', 'max:3'],
            'photos.*' => ['required', 'string', 'max:2100000'],
        ], [
            'diagnosis.required'    => 'Diagnosis wajib diisi.',
            'diagnosis.min'         => 'Diagnosis terlalu singkat.',
            'action_taken.required' => 'Tindakan servis wajib diisi.',
            'action_taken.min'      => 'Tindakan servis terlalu singkat.',
            'checks.required'       => 'Lengkapi pemeriksaan akhir.',
        ]);

        $missing = array_diff(self::CHECKS, $data['checks']);
        if ($missing) {
            return response()->json([
                'message' => 'Semua pemeriksaan akhir harus dicentang sebelum servis selesai.',
                'errors'  => ['checks' => ['Pemeriksaan akhir belum lengkap.']],
            ], 422);
        }

        $total = null;
        DB::transaction(function () use ($t, $user, $code, $data, &$total) {
            $o = DB::table('orders')->where('technician_id', $t->technician_id)
                ->where('order_code', $code)->lockForUpdate()->first();
            abort_if(!$o, 404, 'Tugas tidak ditemukan.');
            abort_unless($o->status === 'in_progress', 422, 'Servis hanya dapat diselesaikan setelah Anda tiba di lokasi.');
            abort_if($o->service_finished_at !== null, 422, 'Servis ini sudah dinyatakan selesai.');

            DB::table('order_reports')->insert([
                'order_id'     => $o->order_id,
                'diagnosis'    => trim($data['diagnosis']),
                'action_taken' => trim($data['action_taken']),
                'checks'       => implode(';', $data['checks']),
            ]);

            foreach ($data['photos'] ?? [] as $photo) {
                PhotoStore::save($photo, $user->user_id, $o->order_id);
            }

            $partsTotal = 0.0;
            foreach ($data['parts'] ?? [] as $p) {
                DB::table('order_parts')->insert([
                    'order_id' => $o->order_id, 'name' => trim($p['name']),
                    'qty' => $p['qty'], 'price' => $p['price'],
                ]);
                $partsTotal += (float) $p['price'] * (int) $p['qty'];
            }

            // Tagihan akhir = layanan + biaya kunjungan + suku cadang.
            $total = (float) $o->subtotal + (float) $o->transport_fee + $partsTotal;
            DB::table('orders')->where('order_id', $o->order_id)
                ->update(['total_price' => $total, 'service_finished_at' => now()]);
            DB::table('payments')->where('order_id', $o->order_id)->where('status', 'pending')
                ->update(['amount' => $total]);

            DB::table('order_status_history')->insert([
                'order_id' => $o->order_id, 'status' => 'in_progress',
                'note' => 'Servis selesai, menunggu pembayaran', 'changed_at' => now(),
            ]);
            DB::table('notifications')->insert([
                'user_id' => $o->customer_id, 'title' => 'Servis selesai',
                'message' => 'Total tagihan Rp' . number_format($total, 0, ',', '.') . '. Silakan lakukan pembayaran.',
                'created_at' => now(),
            ]);
        });

        return response()->json([
            'message' => 'Laporan tersimpan. Pelanggan dapat melakukan pembayaran.',
            'total'   => $total,
        ]);
    }

    public function confirmCash(Request $request, string $code): JsonResponse
    {
        [, $t] = $this->technician($request);
        $o = $this->ownJob($t->technician_id, $code);

        if ($o->status !== 'in_progress' || $o->service_finished_at === null) {
            return response()->json(['message' => 'Selesaikan pekerjaan terlebih dahulu.'], 422);
        }

        $p = DB::table('payments')->where('order_id', $o->order_id)->first();
        if (!$p || $p->status !== 'pending') {
            return response()->json(['message' => 'Tagihan sudah dibayar atau tidak tersedia.'], 422);
        }
        // Pelanggan sedang membayar lewat QRIS: jangan menerima tunai berbarengan.
        if ($p->qr_string && $p->expired_at && now()->lt($p->expired_at)) {
            return response()->json(['message' => 'Pelanggan sedang membayar lewat QRIS. Tunggu sampai selesai atau kedaluwarsa.'], 422);
        }

        $cashId = DB::table('payment_methods')->where('type', 'cash')->value('method_id');
        DB::table('payments')->where('payment_id', $p->payment_id)
            ->update(['method_id' => $cashId, 'amount' => $o->total_price, 'qr_string' => null, 'expired_at' => null]);

        try {
            DB::select('CALL sp_confirm_cash_payment(?, ?)', [$o->order_id, $t->technician_id]);
        } catch (QueryException $e) {
            report($e);
            // Pesan dari SIGNAL di stored procedure (SQLSTATE 45000) aman ditampilkan apa adanya.
            $state = $e->errorInfo[0] ?? '';
            $msg = $e->errorInfo[2] ?? '';
            if ($state === '45000' && $msg !== '') {
                return response()->json(['message' => $msg], 422);
            }
            return response()->json(['message' => 'Konfirmasi tunai gagal. Coba lagi.'], 500);
        }

        DB::table('notifications')->insert([
            'user_id' => $o->customer_user_id, 'title' => 'Pembayaran tunai diterima',
            'message' => 'Pembayaran tunai pesanan ' . $o->order_code . ' sudah diterima teknisi.',
            'created_at' => now(),
        ]);

        return response()->json(['message' => 'Pembayaran tunai dikonfirmasi. Pekerjaan selesai.']);
    }

    /* ----------------------------- Riwayat & akun ----------------------------- */

    public function history(Request $request): JsonResponse
    {
        [, $t] = $this->technician($request);

        $from = $this->date($request->query('from'), now()->subDays(6)->startOfDay());
        $to = $this->date($request->query('to'), now())->endOfDay();

        $rows = $this->jobsQuery($t->technician_id)
            ->where('o.status', 'completed')
            ->whereBetween('o.completed_at', [$from->toDateTimeString(), $to->toDateTimeString()])
            ->orderByDesc('o.completed_at')
            ->get();
        $items = $this->itemsFor($rows->pluck('order_id')->all());
        $list = $rows->map(fn ($j) => $this->present($j, $items[$j->order_id] ?? [], $t) + [
            'completed_at' => $j->completed_at,
        ])->values();

        return response()->json([
            'from'    => $from->toDateString(),
            'to'      => $to->toDateString(),
            'count'   => $list->count(),
            'total'   => (float) $rows->sum('total_price'),
            'history' => $list,
        ]);
    }

    public function account(Request $request): JsonResponse
    {
        [$user, $t] = $this->technician($request);

        $services = DB::table('technician_services as ts')
            ->join('services as s', 's.service_id', '=', 'ts.service_id')
            ->where('ts.technician_id', $t->technician_id)->orderBy('s.name')->pluck('s.name');

        return response()->json([
            'technician' => $this->techPayload($user, $t),
            'services'   => $services,
        ]);
    }

    /* ------------------------------- helper ------------------------------- */

    private function transition(Request $request, string $code, string $from, string $to,
        string $historyNote, string $notifTitle, string $notifMessage): JsonResponse
    {
        [, $t] = $this->technician($request);

        $done = DB::transaction(function () use ($t, $code, $from, $to, $historyNote, $notifTitle, $notifMessage) {
            $o = DB::table('orders')->where('technician_id', $t->technician_id)
                ->where('order_code', $code)->lockForUpdate()->first();
            abort_if(!$o, 404, 'Tugas tidak ditemukan.');
            if ($o->status !== $from) {
                return false;
            }

            DB::table('orders')->where('order_id', $o->order_id)->update(['status' => $to]);
            DB::table('order_status_history')->insert([
                'order_id' => $o->order_id, 'status' => $to, 'note' => $historyNote, 'changed_at' => now(),
            ]);
            DB::table('notifications')->insert([
                'user_id' => $o->customer_id, 'title' => $notifTitle,
                'message' => $notifMessage, 'created_at' => now(),
            ]);
            return true;
        });

        if (!$done) {
            return response()->json(['message' => 'Status tugas sudah berubah. Muat ulang halaman.'], 422);
        }

        return response()->json(['message' => 'Status diperbarui.', 'status' => $to]);
    }

    private function jobsQuery(int $technicianId)
    {
        return DB::table('orders as o')
            ->join('addresses as a', 'a.address_id', '=', 'o.address_id')
            ->join('users as cu', 'cu.user_id', '=', 'o.customer_id')
            ->leftJoin('payments as p', 'p.order_id', '=', 'o.order_id')
            ->leftJoin('payment_methods as pm', 'pm.method_id', '=', 'p.method_id')
            ->where('o.technician_id', $technicianId)
            ->select([
                'o.order_id', 'o.order_code', 'o.status', 'o.scheduled_at', 'o.completed_at',
                'o.service_finished_at', 'o.subtotal', 'o.transport_fee', 'o.total_price', 'o.complaint_note',
                'a.label as address_label', 'a.full_address', 'a.city', 'a.latitude as dest_lat', 'a.longitude as dest_lng',
                'cu.full_name as customer_name', 'cu.phone as customer_phone', 'cu.user_id as customer_user_id',
                'p.status as payment_status', 'pm.type as payment_type', 'pm.name as payment_method',
            ]);
    }

    private function ownJob(int $technicianId, string $code): object
    {
        $o = $this->jobsQuery($technicianId)->where('o.order_code', $code)->first();
        abort_if(!$o, 404, 'Tugas tidak ditemukan.');
        return $o;
    }

    /** @return array<int, array<int, array>> */
    private function itemsFor(array $orderIds): array
    {
        if (!$orderIds) {
            return [];
        }
        $out = [];
        $rows = DB::table('order_services as os')->join('services as s', 's.service_id', '=', 'os.service_id')
            ->whereIn('os.order_id', $orderIds)->orderBy('os.order_service_id')
            ->get(['os.order_id', 's.name', 's.est_duration_min', 'os.qty', 'os.price']);
        foreach ($rows as $r) {
            $out[$r->order_id][] = [
                'name' => $r->name, 'qty' => (int) $r->qty, 'price' => (float) $r->price,
                'est_duration_min' => $r->est_duration_min === null ? null : (int) $r->est_duration_min,
            ];
        }
        return $out;
    }

    private function partsFor(int $orderId): array
    {
        return DB::table('order_parts')->where('order_id', $orderId)->orderBy('part_id')
            ->get(['name', 'qty', 'price'])
            ->map(fn ($p) => ['name' => $p->name, 'qty' => (int) $p->qty, 'price' => (float) $p->price])
            ->all();
    }

    private function present(object $o, array $items, object $t): array
    {
        $first = $items[0] ?? null;
        $km = null;
        $eta = null;
        if ($o->dest_lat !== null && $t->current_lat !== null) {
            $km = TechnicianMatcher::roadKm(TechnicianMatcher::haversine(
                (float) $t->current_lat, (float) $t->current_lng, (float) $o->dest_lat, (float) $o->dest_lng));
            $eta = TechnicianMatcher::etaMinutes($km);
        }

        return [
            'order_code'       => $o->order_code,
            'status'           => $o->status,
            'scheduled_at'     => $o->scheduled_at,
            'service_name'     => $first['name'] ?? '-',
            'extra_items'      => max(0, count($items) - 1),
            'items'            => $items,
            'est_duration_min' => $first['est_duration_min'] ?? null,
            'customer_name'    => $o->customer_name,
            'address'          => trim($o->full_address . ', ' . $o->city, ' ,'),
            'address_label'    => $o->address_label,
            'distance_km'      => $km,
            'eta_minutes'      => $eta,
            'subtotal'         => (float) $o->subtotal,
            'transport_fee'    => (float) $o->transport_fee,
            'total_price'      => (float) $o->total_price,
            'finished'         => $o->service_finished_at !== null,
            'payment_status'   => $o->payment_status,
            'payment_type'     => $o->payment_type,
            'payment_method'   => $o->payment_method,
        ];
    }

    private function techPayload(object $user, object $t): array
    {
        return [
            'name'            => $user->full_name,
            'email'           => $user->email,
            'phone'           => $user->phone,
            'available'       => (bool) $t->is_available,
            'verified'        => $t->verification_status === 'verified',
            'service_city'    => $t->service_city,
            'service_areas'   => $t->service_areas,
            'experience_year' => (int) $t->experience_year,
            'rating_avg'      => (float) $t->rating_avg,
            'total_jobs'      => (int) $t->total_jobs,
        ];
    }

    private function date(?string $v, Carbon $fallback): Carbon
    {
        try {
            return $v ? Carbon::parse($v)->startOfDay() : $fallback;
        } catch (\Throwable) {
            return $fallback;
        }
    }

    /** @return array{0: object, 1: object} [user, technicians row] */
    private function technician(Request $request): array
    {
        $user = $request->user();
        abort_unless($user->role === 'technician', 403, 'Halaman ini khusus Teknisi.');
        $t = DB::table('technicians')->where('user_id', $user->user_id)->first();
        abort_if(!$t, 403, 'Profil teknisi tidak ditemukan.');
        return [$user, $t];
    }
}