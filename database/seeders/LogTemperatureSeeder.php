<?php

namespace Database\Seeders;

use App\Models\LogTemperature;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class LogTemperatureSeeder extends Seeder
{
    /**
     * Seed data sensor ESP32 untuk 24 jam terakhir.
     *
     * Interval: setiap 10 detik (mirip frekuensi ESP32 publish)
     * = 24 * 60 * 6 = 8.640 baris
     *
     * Range:
     *   temperature : 26.0 – 29.0 °C
     *   humidity    : 68.0 – 72.0 %
     *   pressure    : 930.0 – 931.0 hPa
     */
    public function run(): void
    {
        $this->command->info('Seeding LogTemperature (24 jam, interval 10 detik)...');

        $now        = Carbon::now();
        $start      = $now->copy()->subDay();
        $intervalSec = 10;

        // Nilai awal di tengah range agar pergerakan terasa natural
        $t = 27.5;
        $h = 70.0;
        $p = 930.5;

        $rows  = [];
        $batch = 500;

        for ($ts = $start->copy(); $ts->lte($now); $ts->addSeconds($intervalSec)) {
            // Random-walk kecil supaya grafik terlihat bergelombang, bukan acak
            $t = $this->walk($t, 26.0, 29.0, 0.15);
            $h = $this->walk($h, 68.0, 72.0, 0.20);
            $p = $this->walk($p, 930.0, 931.0, 0.05);

            $createdAt = $ts->toDateTimeString();

            $rows[] = [
                't'          => round($t, 1),
                'h'          => round($h, 1),
                'p'          => round($p, 1),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];

            // Insert per batch agar memory tidak meledak
            if (count($rows) >= $batch) {
                LogTemperature::insert($rows);
                $rows = [];
            }
        }

        if (!empty($rows)) {
            LogTemperature::insert($rows);
        }

        $total = LogTemperature::count();
        $this->command->info("Done. Total rows in log_temperatures: {$total}");
    }

    /**
     * Random walk: geser nilai sedikit, clamp ke [min, max].
     */
    private function walk(float $current, float $min, float $max, float $step): float
    {
        $delta = (mt_rand(0, 100) / 100.0 * $step * 2) - $step; // -step .. +step
        $new   = $current + $delta;
        return max($min, min($max, $new));
    }
}
