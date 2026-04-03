<?php

return [
    'meta_title' => 'Lịch sử đóng học phí - Trường Thực Hành Sư Phạm',
    'title' => 'Lịch sử đóng học phí',
    'columns' => [
        'index' => 'STT',
        'time' => 'Thời gian',
        'payer' => 'Người đóng',
        'items' => 'Khoản thu',
        'amount' => 'Số tiền',
        'method' => 'Phương thức',
        'status' => 'Trạng thái',
        'receipt' => 'Biên lai',
    ],
    'time_created' => 'Khởi tạo',
    'time_paid' => 'Thanh toán',
    'time_refunded' => 'Hoàn tiền',
    'multi_item_note' => ':count khoản thu trong cùng giao dịch',
    'methods' => [
        'cash' => 'Tiền mặt',
        'bank_transfer' => 'Chuyển khoản',
        'vnpay' => 'VNPay',
        'payos' => 'PayOS',
    ],
    'statuses' => [
        'completed' => 'Hoàn thành',
        'refunded' => 'Đã hoàn tiền',
        'pending' => 'Chờ xử lý',
        'processing' => 'Chờ xử lý',
        'cancelled' => 'Đã hủy',
        'failed' => 'Thất bại',
    ],
    'print' => 'In',
    'pdf' => 'PDF',
    'empty' => [
        'title' => 'Chưa có lịch sử thanh toán',
        'description' => 'Bạn chưa thực hiện thanh toán học phí nào.',
        'action' => 'Thanh toán ngay',
    ],
];
