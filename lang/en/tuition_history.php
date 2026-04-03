<?php

return [
    'meta_title' => 'Tuition Payment History - Practice High School',
    'title' => 'Tuition payment history',
    'columns' => [
        'index' => 'No.',
        'time' => 'Time',
        'payer' => 'Payer',
        'items' => 'Charge item',
        'amount' => 'Amount',
        'method' => 'Method',
        'status' => 'Status',
        'receipt' => 'Receipt',
    ],
    'time_created' => 'Created',
    'time_paid' => 'Paid',
    'time_refunded' => 'Refunded',
    'multi_item_note' => ':count charge items in the same transaction',
    'methods' => [
        'cash' => 'Cash',
        'bank_transfer' => 'Bank transfer',
        'vnpay' => 'VNPay',
        'payos' => 'PayOS',
    ],
    'statuses' => [
        'completed' => 'Completed',
        'refunded' => 'Refunded',
        'pending' => 'Pending',
        'processing' => 'Pending',
        'cancelled' => 'Cancelled',
        'failed' => 'Failed',
    ],
    'print' => 'Print',
    'pdf' => 'PDF',
    'empty' => [
        'title' => 'No payment history yet',
        'description' => 'You have not completed any tuition payments yet.',
        'action' => 'Pay now',
    ],
];
