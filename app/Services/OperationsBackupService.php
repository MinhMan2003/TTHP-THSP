<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class OperationsBackupService
{
    public const CACHE_KEY_LAST_BACKUP = 'tuition:operations-backup:last-backup';

    public function createBackup(?string $disk = null, ?string $path = null, ?int $keepDays = null): array
    {
        $disk = $disk ?: $this->defaultDisk();
        $path = $this->normalizePath($path ?: $this->defaultPath());
        $keepDays = $keepDays ?? $this->retentionDays();

        $snapshot = [
            'generated_at' => now()->toIso8601String(),
            'generated_at_label' => now()->format('d/m/Y H:i:s'),
            'app_url' => (string) config('app.url'),
            'database_connection' => (string) config('database.default'),
            'tables' => [],
        ];

        foreach ($this->backupTables() as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $rows = DB::table($table)->get()->map(fn ($row) => (array) $row)->all();

            $snapshot['tables'][$table] = [
                'row_count' => count($rows),
                'rows' => $rows,
            ];
        }

        $json = json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($json === false) {
            throw new \RuntimeException('Không thể mã hóa dữ liệu backup.');
        }

        $payload = function_exists('gzencode')
            ? gzencode($json, 9)
            : $json;
        $extension = function_exists('gzencode') ? 'json.gz' : 'json';
        $filename = 'tuition-backup-' . now()->format('Ymd_His') . '-' . Str::lower(Str::random(6)) . '.' . $extension;
        $relativePath = trim($path . '/' . $filename, '/');

        Storage::disk($disk)->put($relativePath, $payload);

        $deletedCount = $this->pruneOldBackups($keepDays, $disk, $path);
        $metadata = $this->metadataForPath($disk, $relativePath) + [
            'deleted_old_backups' => $deletedCount,
            'table_count' => count($snapshot['tables']),
            'row_count' => collect($snapshot['tables'])->sum('row_count'),
        ];

        cache()->put(self::CACHE_KEY_LAST_BACKUP, $metadata, now()->addDays(7));

        return $metadata;
    }

    public function recentBackups(int $limit = 5, ?string $disk = null, ?string $path = null): array
    {
        $disk = $disk ?: $this->defaultDisk();
        $path = $this->normalizePath($path ?: $this->defaultPath());

        $files = collect(Storage::disk($disk)->files($path))
            ->filter(fn (string $file) => str_ends_with($file, '.json') || str_ends_with($file, '.json.gz'))
            ->map(fn (string $file) => $this->metadataForPath($disk, $file))
            ->sortByDesc('last_modified_timestamp')
            ->values();

        return $files->take($limit)->all();
    }

    public function latestBackup(?string $disk = null, ?string $path = null): ?array
    {
        return $this->recentBackups(1, $disk, $path)[0] ?? null;
    }

    public function pruneOldBackups(?int $keepDays = null, ?string $disk = null, ?string $path = null): int
    {
        $disk = $disk ?: $this->defaultDisk();
        $path = $this->normalizePath($path ?: $this->defaultPath());
        $keepDays = max((int) ($keepDays ?? $this->retentionDays()), 1);
        $cutoff = now()->subDays($keepDays)->timestamp;
        $deleted = 0;

        foreach (Storage::disk($disk)->files($path) as $file) {
            $lastModified = Storage::disk($disk)->lastModified($file);

            if ($lastModified < $cutoff) {
                Storage::disk($disk)->delete($file);
                $deleted++;
            }
        }

        return $deleted;
    }

    public function metadataForPath(string $disk, string $relativePath): array
    {
        $lastModified = Storage::disk($disk)->lastModified($relativePath);
        $size = Storage::disk($disk)->size($relativePath);

        return [
            'disk' => $disk,
            'path' => $relativePath,
            'filename' => basename($relativePath),
            'size' => $size,
            'size_label' => $this->formatBytes($size),
            'last_modified_timestamp' => $lastModified,
            'last_modified_at' => date(DATE_ATOM, $lastModified),
            'last_modified_label' => date('d/m/Y H:i:s', $lastModified),
        ];
    }

    public function resolveDownloadPath(string $filename, ?string $path = null): string
    {
        $safeFilename = basename($filename);
        $path = $this->normalizePath($path ?: $this->defaultPath());

        return trim($path . '/' . $safeFilename, '/');
    }

    public function defaultDisk(): string
    {
        return (string) config('operations.backup.disk', 'local');
    }

    public function defaultPath(): string
    {
        return (string) config('operations.backup.path', 'backups/tuition');
    }

    public function retentionDays(): int
    {
        return max((int) config('operations.backup.retention_days', 14), 1);
    }

    protected function backupTables(): array
    {
        return array_values(array_unique(array_filter((array) config('operations.backup.tables', []))));
    }

    protected function normalizePath(string $path): string
    {
        return trim($path, '/');
    }

    protected function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $value = (float) $bytes;
        $unitIndex = 0;

        while ($value >= 1024 && $unitIndex < count($units) - 1) {
            $value /= 1024;
            $unitIndex++;
        }

        return number_format($value, $unitIndex === 0 ? 0 : 1, '.', ',') . ' ' . $units[$unitIndex];
    }
}
