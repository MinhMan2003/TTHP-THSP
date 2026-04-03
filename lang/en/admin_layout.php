<?php

return [
    'browser_title_fallback' => 'Admin panel',
    'browser_title_suffix' => 'Tuition management',
    'page_title_fallback' => 'Dashboard',
    'page_description_fallback' => 'The interface is arranged to be easy to scan and faster to operate.',
    'brand_area' => 'Admin area',
    'brand_role_admin' => 'Tuition administration',
    'brand_role_accountant' => 'Accounting',
    'groups' => [
        'navigation' => 'Navigation',
        'tuition' => 'Tuition',
        'analytics' => 'Analytics',
        'system' => 'System',
    ],
    'items' => [
        'dashboard' => [
            'label' => 'Overview',
            'hint' => 'Dashboard and activity',
        ],
        'students' => [
            'label' => 'Students',
            'hint' => 'Records and sign-in codes',
        ],
        'transactions' => [
            'label' => 'Transactions',
            'hint' => 'Payment tracking',
        ],

        'collections' => [
            'label' => 'Collections',
            'hint' => 'Collection periods and fee levels',
        ],
        'student_fees' => [
            'label' => 'Student tuition',
            'hint' => 'Charges by student',
        ],
        'receipts' => [
            'label' => 'Receipts',
            'hint' => 'Documents and reprints',
        ],
        'reports' => [
            'label' => 'Debt reports',
            'hint' => 'Outstanding balances by level and class',
        ],
        'audit_logs' => [
            'label' => 'Audit logs',
            'hint' => 'Track sensitive admin actions',
        ],
        'fee_notice_dispatches' => [
            'label' => 'Reminder history',
            'hint' => 'Track queued, sent, skipped, and failed notices',
        ],
        'analytics' => [
            'label' => 'Analytics',
            'hint' => 'Revenue and system-wide summary',
        ],
        'settings' => [
            'label' => 'System settings',
            'hint' => 'PayOS, maintenance, and reminder templates',
        ],
        'users' => [
            'label' => 'Users',
            'hint' => 'Internal accounts',
        ],
        'accountant' => [
            'label' => 'Accounting',
            'hint' => 'Current account permissions',
        ],
    ],
    'user_menu' => [
        'account' => 'Account: :email',
        'system_admin' => 'System administration',
        'internal_accountant' => 'Internal accounting',
        'profile' => 'Personal profile',
        'user_portal' => 'Back to user portal',
        'logout' => 'Sign out',
    ],
    'alerts' => [
        'error_heading' => 'There was an error:',
        'success_title' => 'Success!',
        'error_title' => 'Error',
        'notice_title' => 'Notice',
        'confirm' => 'OK',
    ],
    'roles' => [
        'admin' => 'Admin',
        'accountant' => 'Accountant',
    ],
];
