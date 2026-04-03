<?php

return [
    'backup' => [
        'disk' => env('OPS_BACKUP_DISK', 'local'),
        'path' => env('OPS_BACKUP_PATH', 'backups/tuition'),
        'retention_days' => (int) env('OPS_BACKUP_RETENTION_DAYS', 14),
        'tables' => [
            'users',
            'students',
            'school_years',
            'fee_types',
            'fee_collections',
            'student_fees',
            'payments',
            'payment_receipts',
            'admin_audit_logs',
            'fee_notice_templates',
            'fee_notice_dispatches',
            'student_fee_adjustments',
            'student_fee_credit_transfers',
            'notifications',
        ],
    ],
    'readiness' => [
        'backup_max_age_hours' => (int) env('OPS_BACKUP_MAX_AGE_HOURS', 30),
        'queue_health_max_age_minutes' => (int) env('OPS_QUEUE_HEALTH_MAX_AGE_MINUTES', 90),
    ],
];
