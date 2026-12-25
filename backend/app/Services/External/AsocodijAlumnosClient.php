<?php

namespace App\Services\External;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use RuntimeException;

class AsocodijAlumnosClient
{
    private readonly string $baseUrl;

    private readonly string $token;

    private readonly int $timeout;

    private readonly int $connectTimeout;

    private readonly int $retryTimes;

    private readonly int $retryBaseSleepMs;

    private readonly int $pageDelayMs;

    public function __construct(
        ?string $baseUrl = null,
        ?string $token = null,
        ?int $timeout = null,
        ?int $connectTimeout = null,
        ?int $retryTimes = null,
        ?int $retryBaseSleepMs = null,
        ?int $pageDelayMs = null,
    ) {
        $this->baseUrl = rtrim($baseUrl ?? (string) config('services.asocodij.base_url'), '/');
        $this->token = $token ?? (string) config('services.asocodij.token');
        $this->timeout = $timeout ?? (int) config('services.asocodij.timeout', 60);
        $this->connectTimeout = $connectTimeout ?? (int) config('services.asocodij.connect_timeout', 10);
        $this->retryTimes = max(1, $retryTimes ?? (int) config('services.asocodij.retry_times', 5));
        $this->retryBaseSleepMs = max(0, $retryBaseSleepMs ?? (int) config('services.asocodij.retry_base_sleep_ms', 1500));
        $this->pageDelayMs = max(0, $pageDelayMs ?? (int) config('services.asocodij.page_delay_ms', 500));
    }

    /**
     * @param  array{dni?: string|null, nombre?: string|null, search?: string|null, inscripcion_fecha?: string|null}  $filters
     * @return array{data: list<array<string, mixed>>, current_page: int, last_page: int, total: int|null}
     */
    public function fetchAlumnosPage(int $page = 1, array $filters = []): array
    {
        $query = array_filter([
            'page' => $page,
            'dni' => $filters['dni'] ?? null,
            'nombre' => $filters['nombre'] ?? null,
            'search' => $filters['search'] ?? null,
            'inscripcion_fecha' => $filters['inscripcion_fecha'] ?? null,
        ], fn (mixed $value): bool => $value !== null && $value !== '');

        $payload = $this->requestJson('/alumnos', $query);

        $currentPage = (int) ($payload['meta']['current_page'] ?? $payload['current_page'] ?? $page);
        $lastPage = $this->resolveLastPage($payload, $currentPage);
        $total = $payload['meta']['total'] ?? $payload['total'] ?? null;

        /** @var list<array<string, mixed>> $data */
        $data = array_values(array_filter((array) ($payload['data'] ?? []), 'is_array'));

        return [
            'data' => $data,
            'current_page' => $currentPage,
            'last_page' => $lastPage,
            'total' => is_numeric($total) ? (int) $total : null,
        ];
    }

    /**
     * @return list<array{id: int, nombre: string}>
     */
    public function fetchCarreras(): array
    {
        $payload = $this->requestJson('/carreras');
        $items = (array) ($payload['data'] ?? []);
        $result = [];

        foreach ($items as $item) {
            if (! is_array($item) || ! isset($item['id'], $item['nombre'])) {
                continue;
            }

            $result[] = [
                'id' => (int) $item['id'],
                'nombre' => trim((string) $item['nombre']),
            ];
        }

        return $result;
    }

    public function pauseBetweenPages(int $pageReceivedAt): void
    {
        $elapsedMs = (int) ((hrtime(true) - $pageReceivedAt) / 1_000_000);
        $remainingMs = $this->pageDelayMs - $elapsedMs;

        if ($remainingMs > 0) {
            Sleep::for($remainingMs)->milliseconds();
        }
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function requestJson(string $path, array $query = []): array
    {
        if ($this->baseUrl === '' || $this->token === '') {
            throw new RuntimeException('La configuración de API ODIJ (ASOCODIJ_API_BASE_URL / ASOCODIJ_API_TOKEN) está incompleta.');
        }

        $attempt = 0;

        while ($attempt < $this->retryTimes) {
            $attempt++;

            try {
                $response = $this->httpClient()->get($path, $query);

                if ($this->shouldRetryResponse($response) && $attempt < $this->retryTimes) {
                    $this->sleepForRetry($attempt, $response);

                    continue;
                }

                $response->throw();

                $decoded = $response->json();

                return is_array($decoded) ? $decoded : [];
            } catch (ConnectionException $exception) {
                if ($attempt >= $this->retryTimes) {
                    throw $exception;
                }

                $this->sleepForRetry($attempt);
            } catch (RequestException $exception) {
                if (! $this->shouldRetryResponse($exception->response) || $attempt >= $this->retryTimes) {
                    throw $exception;
                }

                $this->sleepForRetry($attempt, $exception->response);
            }
        }

        throw new RuntimeException("Se agotaron los reintentos al consultar ODIJ en [{$path}].");
    }

    private function httpClient(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl)
            ->withToken($this->token)
            ->acceptJson()
            ->connectTimeout($this->connectTimeout)
            ->timeout($this->timeout);
    }

    private function shouldRetryResponse(?Response $response): bool
    {
        if ($response === null) {
            return false;
        }

        return $response->status() === 429 || $response->serverError();
    }

    private function sleepForRetry(int $attempt, ?Response $response = null): void
    {
        $retryAfterHeader = $response?->header('Retry-After');

        if ($retryAfterHeader !== null && is_numeric($retryAfterHeader) && (int) $retryAfterHeader > 0) {
            Sleep::for((int) $retryAfterHeader)->seconds();

            return;
        }

        $delayMs = $this->retryBaseSleepMs * $attempt;

        if ($delayMs > 0) {
            Sleep::for($delayMs)->milliseconds();
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function resolveLastPage(array $payload, int $fallback): int
    {
        if (isset($payload['meta']['last_page']) && is_numeric($payload['meta']['last_page'])) {
            return max(1, (int) $payload['meta']['last_page']);
        }

        if (isset($payload['last_page']) && is_numeric($payload['last_page'])) {
            return max(1, (int) $payload['last_page']);
        }

        $lastLink = $payload['links']['last'] ?? null;

        if (is_string($lastLink) && $lastLink !== '') {
            $query = parse_url($lastLink, PHP_URL_QUERY);

            if (is_string($query)) {
                parse_str($query, $params);

                if (isset($params['page']) && is_numeric($params['page'])) {
                    return max(1, (int) $params['page']);
                }
            }
        }

        return max(1, $fallback);
    }
}
