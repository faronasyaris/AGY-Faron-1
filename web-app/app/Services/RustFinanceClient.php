<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class RustFinanceClient
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.rust_engine.url', env('RUST_ENGINE_URL', 'http://127.0.0.1:8081')), '/');
    }

    public function periodSummary(array $payload): array
    {
        return $this->post('/v1/summary/period', $payload);
    }

    public function debtsSummary(array $payload): array
    {
        return $this->post('/v1/summary/debts', $payload);
    }

    public function goalsSummary(array $payload): array
    {
        return $this->post('/v1/summary/goals', $payload);
    }

    public function parseVoice(array $payload): array
    {
        return $this->post('/v1/voice/parse', $payload);
    }

    protected function post(string $path, array $payload): array
    {
        try {
            $resp = Http::timeout(2)->acceptJson()->post($this->baseUrl . $path, $payload);
            if ($resp->successful()) {
                return ['available' => true, 'data' => $resp->json()];
            }
            return ['available' => false, 'error' => 'Layanan ringkasan mengembalikan status ' . $resp->status()];
        } catch (\Throwable $e) {
            return ['available' => false, 'error' => 'Layanan ringkasan sedang tidak tersedia.'];
        }
    }
}
