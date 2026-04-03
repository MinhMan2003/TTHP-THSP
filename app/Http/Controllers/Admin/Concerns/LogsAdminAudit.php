<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Services\AdminAuditLogger;
use Illuminate\Database\Eloquent\Model;

trait LogsAdminAudit
{
    protected function logAdminAudit(string $action, Model|array|null $subject = null, array $metadata = [], ?string $description = null): void
    {
        app(AdminAuditLogger::class)->log($action, $subject, $metadata, $description);
    }
}
