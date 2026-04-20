<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Throwable;

class RegistrarApiService
{
    public function fetchPrograms(): array
    {
        $endpoint = trim((string) config('services.registrar.programs_url', ''));

        if ($endpoint === '') {
            return [
                'loaded' => false,
                'skipped' => true,
                'programs' => [],
                'message' => 'Registrar programs URL is not configured.',
            ];
        }

        try {
            $response = Http::acceptJson()
                ->timeout(15)
                ->get($endpoint)
                ->throw();

            return [
                'loaded' => true,
                'skipped' => false,
                'endpoint' => $endpoint,
                'status' => $response->status(),
                'programs' => $this->extractPrograms($response->json()),
            ];
        } catch (ConnectionException|RequestException $exception) {
            return [
                'loaded' => false,
                'skipped' => false,
                'endpoint' => $endpoint,
                'programs' => [],
                'message' => $exception->getMessage(),
            ];
        } catch (Throwable $exception) {
            return [
                'loaded' => false,
                'skipped' => false,
                'endpoint' => $endpoint,
                'programs' => [],
                'message' => $exception->getMessage(),
            ];
        }
    }

    public function fetchSubjects(): array
    {
        $endpoint = trim((string) config('services.registrar.subjects_url', ''));

        if ($endpoint === '') {
            $endpoint = $this->inferSubjectsEndpoint();
        }

        if ($endpoint === '') {
            return [
                'loaded' => false,
                'skipped' => true,
                'subjects' => [],
                'message' => 'Registrar subjects URL is not configured.',
            ];
        }

        try {
            $response = Http::acceptJson()
                ->timeout(15)
                ->get($endpoint)
                ->throw();

            return [
                'loaded' => true,
                'skipped' => false,
                'endpoint' => $endpoint,
                'status' => $response->status(),
                'subjects' => $this->extractSubjects($response->json()),
            ];
        } catch (ConnectionException|RequestException $exception) {
            return [
                'loaded' => false,
                'skipped' => false,
                'endpoint' => $endpoint,
                'subjects' => [],
                'message' => $exception->getMessage(),
            ];
        } catch (Throwable $exception) {
            return [
                'loaded' => false,
                'skipped' => false,
                'endpoint' => $endpoint,
                'subjects' => [],
                'message' => $exception->getMessage(),
            ];
        }
    }

    private function extractPrograms(mixed $payload): array
    {
        $items = match (true) {
            is_array($payload) && array_is_list($payload) => $payload,
            is_array($payload) && isset($payload['data']) && is_array($payload['data']) => $payload['data'],
            default => [],
        };

        return collect($items)
            ->filter(fn ($item) => is_array($item))
            ->map(fn (array $item) => [
                'id' => $item['id'] ?? null,
                'code' => $item['code'] ?? $item['program_code'] ?? null,
                'name' => $item['name'] ?? $item['program_name'] ?? $item['course_name'] ?? null,
                'description' => $item['description'] ?? null,
                'raw' => $item,
            ])
            ->values()
            ->all();
    }

    private function extractSubjects(mixed $payload): array
    {
        $items = match (true) {
            is_array($payload) && array_is_list($payload) => $payload,
            is_array($payload) && isset($payload['data']) && is_array($payload['data']) => $payload['data'],
            default => [],
        };

        return collect($items)
            ->filter(fn ($item) => is_array($item))
            ->map(function (array $item) {
                $programs = collect($item['programs'] ?? [])
                    ->filter(fn ($program) => is_array($program))
                    ->map(fn (array $program) => [
                        'id' => $program['id'] ?? null,
                        'code' => $program['code'] ?? null,
                        'name' => $program['name'] ?? null,
                        'department' => $program['department'] ?? null,
                        'status' => $program['status'] ?? null,
                        'pivot' => [
                            'year_level' => (int) ($program['pivot']['year_level'] ?? 0),
                            'semester' => $this->normalizeSemester($program['pivot']['semester'] ?? null),
                            'school_year' => $program['pivot']['school_year'] ?? null,
                            'status' => $program['pivot']['status'] ?? null,
                        ],
                    ])
                    ->values()
                    ->all();

                return [
                    'id' => $item['id'] ?? null,
                    'subject_code' => $item['subject_code'] ?? null,
                    'subject_name' => $item['subject_name'] ?? null,
                    'units' => (int) ($item['units'] ?? 0),
                    'type' => $item['type'] ?? null,
                    'status' => $item['status'] ?? null,
                    'programs' => $programs,
                    'raw' => $item,
                ];
            })
            ->values()
            ->all();
    }

    private function inferSubjectsEndpoint(): string
    {
        $programsUrl = trim((string) config('services.registrar.programs_url', ''));

        if ($programsUrl === '') {
            return '';
        }

        return str_ends_with($programsUrl, '/programs')
            ? substr($programsUrl, 0, -strlen('/programs')).'/subjects'
            : '';
    }

    private function normalizeSemester(mixed $value): ?string
    {
        return match (strtolower(trim((string) $value))) {
            '1st', '1st semester', 'first', 'first semester' => 'First Semester',
            '2nd', '2nd semester', 'second', 'second semester' => 'Second Semester',
            'summer' => 'Summer',
            default => null,
        };
    }
}
