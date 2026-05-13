<?php

namespace App\Http\Controllers;

use App\Models\LogTemperature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $latest = LogTemperature::latest('id')->first();

        $stats = [
            'total'  => LogTemperature::count(),
            'last_t' => $latest?->t,
            'last_h' => $latest?->h,
            'last_p' => $latest?->p,
            'last_at' => $latest?->created_at,
        ];

        return view('dashboard', compact('stats'));
    }

    /**
     * Mengembalikan data agregat per 30 menit untuk 24 jam terakhir.
     */
    public function chartData(Request $request): JsonResponse
    {
        $hours = (int) $request->input('hours', 24);
        $since = Carbon::now()->subHours($hours);

        // Bucket 30 menit -> floor(minutes / 30) * 30
        $rows = LogTemperature::query()
            ->selectRaw("
                FROM_UNIXTIME(FLOOR(UNIX_TIMESTAMP(created_at) / 1800) * 1800) as bucket,
                AVG(t) as avg_t,
                AVG(h) as avg_h,
                AVG(p) as avg_p
            ")
            ->where('created_at', '>=', $since)
            ->groupBy('bucket')
            ->orderBy('bucket')
            ->get();

        return response()->json([
            'labels'      => $rows->map(fn ($r) => Carbon::parse($r->bucket)->format('d/m H:i'))->all(),
            'temperature' => $rows->map(fn ($r) => $r->avg_t !== null ? round($r->avg_t, 2) : null)->all(),
            'humidity'    => $rows->map(fn ($r) => $r->avg_h !== null ? round($r->avg_h, 2) : null)->all(),
            'pressure'    => $rows->map(fn ($r) => $r->avg_p !== null ? round($r->avg_p, 2) : null)->all(),
        ]);
    }

    /**
     * Endpoint ringan untuk live update kartu di dashboard.
     */
    public function latest(): JsonResponse
    {
        $latest = LogTemperature::latest('id')->first();

        return response()->json([
            'id' => $latest?->id,
            't'  => $latest?->t,
            'h'  => $latest?->h,
            'p'  => $latest?->p,
            'at' => $latest?->created_at?->format('Y-m-d H:i:s'),
        ]);
    }
}
