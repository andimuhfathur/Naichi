<?php

namespace App\Services\AI;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class NaichiAiClient
{
    private function client(): PendingRequest
    {
        $request = Http::baseUrl(rtrim(config('naichi_ai.base_url'), '/'))
            ->acceptJson()->asJson()
            ->connectTimeout(config('naichi_ai.connect_timeout', 5))
            ->timeout(config('naichi_ai.timeout', 20));
        if ($key = config('naichi_ai.api_key')) $request = $request->withHeaders(['X-Internal-API-Key' => $key]);
        return $request;
    }
    public function health(): array
    {
        return $this->send('GET', '/health', []);
    }
    public function auditProcurement(array $payload): array
    {
        return $this->send('POST', '/api/ai/audit-procurement', $payload);
    }
    public function demandForecast(array $payload): array
    {
        return $this->send('POST', '/api/ai/demand-forecast', $payload);
    }
    public function shoppingRecommendation(array $payload): array
    {
        return $this->send('POST', '/api/ai/rekomendasi-belanja', $payload);
    }
    public function auditFeedback(array $payload): array
    {
        return $this->send('POST', '/api/ai/feedback', $payload);
    }
    public function baselineRegister(array $payload): array
    {
        return $this->send('POST', '/api/ai/baseline/register', $payload);
    }
    public function baselineUpdate(array $payload): array
    {
        return $this->send('POST', '/api/ai/baseline/update', $payload);
    }
    private function send(string $method, string $path, array $payload): array
    {
        $response = $method === 'GET' ? $this->client()->get($path) : $this->client()->post($path, $payload);
        if (!$response->successful()) throw new RuntimeException('Naichi AI HTTP ' . $response->status() . ': ' . substr($response->body(), 0, 1200));
        return $response->json() ?? [];
    }
}
