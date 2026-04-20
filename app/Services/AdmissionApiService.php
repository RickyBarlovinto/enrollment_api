<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Throwable;

class AdmissionApiService
{
    public function submitEnrollment(array $payload): array
    {
        $baseUrl = trim((string) config('services.admission.api_url', ''));

        if ($baseUrl === '') {
            return [
                'submitted' => false,
                'skipped' => true,
                'message' => 'Admission API URL is not configured.',
            ];
        }

        $endpoint = rtrim($baseUrl, '/').'/enrollments';

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout(15)
                ->post($endpoint, $payload)
                ->throw();

            return [
                'submitted' => true,
                'skipped' => false,
                'status' => $response->status(),
                'endpoint' => $endpoint,
                'data' => $response->json(),
            ];
        } catch (ConnectionException|RequestException $exception) {
            return [
                'submitted' => false,
                'skipped' => false,
                'endpoint' => $endpoint,
                'message' => $exception->getMessage(),
            ];
        } catch (Throwable $exception) {
            return [
                'submitted' => false,
                'skipped' => false,
                'endpoint' => $endpoint,
                'message' => $exception->getMessage(),
            ];
        }
    }
}
