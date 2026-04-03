<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SchemaCache
{
    public static function hasTable(string $table): bool
    {
        $table = trim($table);

        if ($table === '') {
            return false;
        }

        return Cache::remember(
            'schema.table.exists.' . strtolower($table),
            now()->addMinutes(10),
            static fn (): bool => Schema::hasTable($table)
        );
    }
}
