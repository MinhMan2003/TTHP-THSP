<?php

return [
    'meta_title' => 'Contact - Tuition Payment Portal',
    'hero' => [
        'eyebrow' => 'Support contact',
        'title' => 'Parents can contact the school directly when a transaction needs reconciliation or verification.',
        'description' => 'Prepare the student code, transaction code, and a short description of the issue so the finance office can respond faster.',
        'call_button' => 'Call support',
        'email_button' => 'Send email',
    ],
    'schedule' => [
        'title' => 'Support hours',
        'description' => 'Phone calls and email are prioritized during office hours.',
        'items' => [
            ['icon' => 'fa-calendar-days', 'text' => 'Monday - Saturday'],
            ['icon' => 'fa-clock', 'text' => '07:00 - 17:30'],
            ['icon' => 'fa-comments', 'text' => 'Priority: Phone / Email'],
        ],
    ],
    'contacts' => [
        ['icon' => 'fa-school', 'title' => 'Support location', 'text' => 'Practice High School, finance and tuition support office, Tra Vinh City.'],
        ['icon' => 'fa-phone-volume', 'title' => 'Phone', 'text' => 'Hotline: 0294 3XXX XXX - Finance office: 0294 3YYY YYY'],
        ['icon' => 'fa-envelope-open-text', 'title' => 'Email', 'text' => 'thptspham@travinh.edu.vn - finance@travinh.edu.vn'],
    ],
    'prepare' => [
        'title' => 'What to prepare before reaching out',
        'description' => 'The more complete the information, the faster the handling time.',
        'items' => [
            ['icon' => 'fa-id-card', 'text' => 'Student code or student full name for quick lookup.'],
            ['icon' => 'fa-receipt', 'text' => 'Transaction code or a receipt screenshot if the payment has been completed.'],
            ['icon' => 'fa-circle-info', 'text' => 'A short issue summary: wrong amount, status not updated, receipt not visible.'],
        ],
    ],
    'faq_section' => [
        'title' => 'Frequently asked questions',
        'description' => 'The three most common situations after payment.',
    ],
    'faq' => [
        ['title' => 'The payment was completed but the system has not updated yet?', 'text' => 'Check the transaction history first. If the status still has not changed, contact the finance office and include the transaction code for reconciliation.'],
        ['title' => 'Cannot view the digital receipt?', 'text' => 'Receipts appear in payment history. If the transaction succeeded but the receipt is still missing, send the transaction code so staff can recheck it.'],
        ['title' => 'The displayed tuition information looks incorrect?', 'text' => 'Do not pay immediately. Send the student code and a short description of the charge item that needs verification so the school can adjust it first.'],
    ],
];
