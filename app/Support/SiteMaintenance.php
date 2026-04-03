<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

class SiteMaintenance
{
    private ?array $cachedState = null;

    public function state(): array
    {
        if ($this->cachedState !== null) {
            return $this->cachedState;
        }

        $default = [
            'enabled' => false,
            'title' => (string) config('site_maintenance.default_title'),
            'message' => (string) config('site_maintenance.default_message'),
            'estimated_back_at' => null,
            'updated_at' => null,
            'updated_by_id' => null,
            'updated_by_name' => null,
            'updated_by_email' => null,
        ];

        $path = $this->path();

        if (!is_file($path)) {
            return $this->cachedState = $default;
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        if (!is_array($decoded)) {
            return $this->cachedState = $default;
        }

        return $this->cachedState = array_merge($default, $decoded);
    }

    public function isEnabled(): bool
    {
        return (bool) ($this->state()['enabled'] ?? false);
    }

    public function update(array $attributes): array
    {
        $state = array_merge($this->state(), [
            'enabled' => (bool) ($attributes['enabled'] ?? false),
            'title' => $this->normalizeText($attributes['title'] ?? null, (string) config('site_maintenance.default_title')),
            'message' => $this->normalizeText($attributes['message'] ?? null, (string) config('site_maintenance.default_message')),
            'estimated_back_at' => $this->normalizeDateTime($attributes['estimated_back_at'] ?? null),
            'updated_at' => now()->toIso8601String(),
            'updated_by_id' => $attributes['updated_by_id'] ?? null,
            'updated_by_name' => $attributes['updated_by_name'] ?? null,
            'updated_by_email' => $attributes['updated_by_email'] ?? null,
        ]);

        $this->ensureDirectoryExists();

        file_put_contents(
            $this->path(),
            json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        return $this->cachedState = $state;
    }

    public function path(): string
    {
        return (string) config('site_maintenance.state_path');
    }

    private function ensureDirectoryExists(): void
    {
        $directory = dirname($this->path());

        if (!is_dir($directory)) {
            File::makeDirectory($directory, 0755, true);
        }
    }

    private function normalizeText(mixed $value, string $fallback): string
    {
        $text = trim((string) ($value ?? ''));

        return $text !== '' ? $text : $fallback;
    }

    private function normalizeDateTime(mixed $value): ?string
    {
        $text = trim((string) ($value ?? ''));

        if ($text === '') {
            return null;
        }

        return Carbon::parse($text)->toIso8601String();
    }
}
