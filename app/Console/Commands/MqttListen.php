<?php

namespace App\Console\Commands;

use App\Models\LogTemperature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\Facades\MQTT;

class MqttListen extends Command
{
    /**
     * Subscribe ke topik MQTT dari ESP32 dan simpan ke tabel log_temperatures.
     *
     * Default: hanya subscribe ke `esp32/sensor/data` (payload JSON sudah
     * berisi semua field) supaya 1 pesan = 1 baris log dan tidak duplikat.
     *
     * Pakai --individual jika worker hanya mengirim 3 topik terpisah
     * (esp32/sensor/temperature|humidity|pressure) tanpa esp32/sensor/data.
     */
    protected $signature = 'mqtt:listen
        {--connection=default : Nama koneksi MQTT pada config/mqtt-client.php}
        {--individual : Subscribe ke topik temperature/humidity/pressure terpisah, bukan JSON}
        {--flush=2 : Detik menahan data parsial dari topik individual sebelum di-flush}';

    protected $description = 'Listen MQTT broker (Mosquitto) dan simpan data sensor ESP32 ke tabel log_temperatures';

    /** @var array{t:float|null,h:float|null,p:float|null,ts:float|null} */
    private array $buffer = ['t' => null, 'h' => null, 'p' => null, 'ts' => null];

    public function handle(): int
    {
        $connection = (string) $this->option('connection');
        $useIndividual = (bool) $this->option('individual');
        $flushAfter = (float) $this->option('flush');

        $host = config("mqtt-client.connections.$connection.host");
        $port = config("mqtt-client.connections.$connection.port");
        $this->info("Connecting to MQTT broker {$host}:{$port} (connection: {$connection})...");

        try {
            $mqtt = MQTT::connection($connection);
        } catch (\Throwable $e) {
            $this->error('Gagal connect ke broker: ' . $e->getMessage());
            return self::FAILURE;
        }

        if ($useIndividual) {
            $this->info('Mode: individual topics (temperature/humidity/pressure)');

            $mqtt->subscribe('esp32/sensor/temperature', function (string $t, string $m) use ($flushAfter): void {
                $this->bufferValue('t', $m, $flushAfter);
            }, 0);
            $mqtt->subscribe('esp32/sensor/humidity', function (string $t, string $m) use ($flushAfter): void {
                $this->bufferValue('h', $m, $flushAfter);
            }, 0);
            $mqtt->subscribe('esp32/sensor/pressure', function (string $t, string $m) use ($flushAfter): void {
                $this->bufferValue('p', $m, $flushAfter);
            }, 0);

            $mqtt->registerLoopEventHandler(function () use ($flushAfter): void {
                $this->maybeFlush($flushAfter);
            });
        } else {
            $this->info('Mode: JSON (esp32/sensor/data) — gunakan --individual jika worker tidak mengirim topik ini');

            $mqtt->subscribe('esp32/sensor/data', function (string $topic, string $message): void {
                $this->handleJson($topic, $message);
            }, 0);
        }

        $this->info('Subscribed. Waiting for messages... (Ctrl+C untuk berhenti)');

        $mqtt->loop(true);

        return self::SUCCESS;
    }

    private function handleJson(string $topic, string $message): void
    {
        $data = json_decode($message, true);
        if (! is_array($data)) {
            $this->warn("[$topic] payload bukan JSON valid: $message");
            return;
        }

        try {
            $row = LogTemperature::create([
                't' => isset($data['t']) ? (float) $data['t'] : null,
                'h' => isset($data['h']) ? (float) $data['h'] : null,
                'p' => isset($data['p']) ? (float) $data['p'] : null,
            ]);
            $this->line("[$topic] saved id={$row->id} t={$row->t} h={$row->h} p={$row->p}");
        } catch (\Throwable $e) {
            Log::error('Gagal menyimpan log MQTT (json)', ['error' => $e->getMessage()]);
            $this->error('Gagal menyimpan: ' . $e->getMessage());
        }
    }

    private function bufferValue(string $key, string $message, float $flushAfter): void
    {
        if (! is_numeric($message)) {
            $this->warn("[$key] payload bukan numerik: $message");
            return;
        }

        $this->buffer[$key] = (float) $message;
        $this->buffer['ts'] = $this->buffer['ts'] ?? microtime(true);

        // Jika ketiganya sudah ada, langsung simpan.
        if ($this->buffer['t'] !== null && $this->buffer['h'] !== null && $this->buffer['p'] !== null) {
            $this->flushBuffer();
            return;
        }

        $this->maybeFlush($flushAfter);
    }

    private function maybeFlush(float $flushAfter): void
    {
        if ($this->buffer['ts'] === null) {
            return;
        }
        if ((microtime(true) - $this->buffer['ts']) >= $flushAfter) {
            $this->flushBuffer();
        }
    }

    private function flushBuffer(): void
    {
        if ($this->buffer['t'] === null && $this->buffer['h'] === null && $this->buffer['p'] === null) {
            $this->resetBuffer();
            return;
        }

        try {
            $row = LogTemperature::create([
                't' => $this->buffer['t'],
                'h' => $this->buffer['h'],
                'p' => $this->buffer['p'],
            ]);
            $this->line("[buffer] saved id={$row->id} t={$row->t} h={$row->h} p={$row->p}");
        } catch (\Throwable $e) {
            Log::error('Gagal menyimpan log MQTT', ['error' => $e->getMessage()]);
            $this->error('Gagal menyimpan: ' . $e->getMessage());
        }

        $this->resetBuffer();
    }

    private function resetBuffer(): void
    {
        $this->buffer = ['t' => null, 'h' => null, 'p' => null, 'ts' => null];
    }
}
