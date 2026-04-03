<?php

return [
    'state_path' => storage_path('app/system/maintenance.json'),
    'default_title' => 'Hệ thống đang bảo trì',
    'default_message' => 'Website đang được bảo trì để cập nhật và tối ưu hệ thống. Vui lòng quay lại sau ít phút.',
    'except_routes' => [
        'login',
        'password.*',
        'logout',
        'preferences.update',
        'admin.*',
        'tuition.payos.webhook',
        'tuition.payos.return',
        'tuition.payos.status',
        'tuition.success',
        'tuition.success.public',
        'tuition.receipt',
        'tuition.receipt.transaction',
        'tuition.receipt.public',
    ],
];
