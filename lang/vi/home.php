<?php

return [
    'meta_title' => 'Trường Thực Hành Sư Phạm',
    'hero' => [
        'title' => 'Tra cứu & thanh toán học phí',
        'lead' => 'Tra cứu theo mã học sinh → đối chiếu → thanh toán. Có lịch sử và biên lai điện tử.',
        'primary_button_guest' => 'Tra cứu học phí',
        'primary_button_student' => 'Xem hồ sơ của bạn',
        'secondary_button' => 'Hỗ trợ',
        'metrics_aria' => 'Tổng quan nhanh',
        'lookup_title' => 'Tra cứu nhanh theo mã học sinh',
        'student_code_label' => 'Mã học sinh',
        'student_code_placeholder' => 'Ví dụ: HS001',
        'lookup_button' => 'Tra cứu ngay',
    ],
    'quick_cards' => [
        [
            'action' => 'lookup',
            'icon' => 'fa-magnifying-glass-dollar',
            'title' => 'Tra cứu học phí',
            'text' => 'Mở đúng hồ sơ học sinh và kiểm tra khoản cần xử lý.',
            'button' => 'Mở tra cứu',
        ],
        [
            'action' => 'payment',
            'icon' => 'fa-credit-card',
            'title' => 'Thanh toán',
            'text' => 'Đi tiếp sang bước thanh toán khi hồ sơ đã khớp.',
            'button' => 'Đến thanh toán',
        ],
        [
            'action' => 'history',
            'icon' => 'fa-clock-rotate-left',
            'title' => 'Lịch sử',
            'text' => 'Xem lại giao dịch và biên lai điện tử đã tạo.',
            'button' => 'Xem lịch sử',
        ],
    ],
    'hero_metrics' => [
        ['value' => '3', 'label' => 'Bước rõ ràng'],
        ['value' => '24/7', 'label' => 'Truy cập mọi lúc'],
        ['value' => '1', 'label' => 'Nơi xem lịch sử'],
    ],
    'marquee_aria' => 'Thông điệp thương hiệu',
    'marquee_items' => [
        'Tra cứu đúng hồ sơ',
        'Thanh toán gọn gàng',
        'Biên lai xem lại dễ dàng',
    ],
    'journey_steps' => [
        [
            'step' => 'Bước 1',
            'icon' => 'fa-id-card',
            'title' => 'Nhập mã học sinh',
            'text' => 'Bắt đầu từ đúng hồ sơ để toàn bộ thông tin phía sau luôn khớp và dễ kiểm tra.',
        ],
        [
            'step' => 'Bước 2',
            'icon' => 'fa-wallet',
            'title' => 'Đối chiếu khoản thu',
            'text' => 'Xem số đã đóng, số còn thiếu, miễn giảm và quyết định thanh toán ngay trên cùng luồng.',
        ],
        [
            'step' => 'Bước 3',
            'icon' => 'fa-receipt',
            'title' => 'Lưu biên lai và lịch sử',
            'text' => 'Sau giao dịch vẫn có nơi quay lại để kiểm tra, tải lại và đối chiếu với nhà trường khi cần.',
        ],
    ],
    'process' => [
        'kicker' => 'Luồng sử dụng',
        'title' => 'Một hành trình đủ rõ để phụ huynh không phải đoán bước tiếp theo.',
        'description' => 'Thay vì rải thông tin ở nhiều nơi, trang chủ gom lại thành một quy trình ngắn gọn: tra cứu, đối chiếu, thanh toán và xem lại lịch sử.',
    ],
    'support_highlights' => [
        [
            'icon' => 'fa-shield-heart',
            'title' => 'Luồng dùng dễ hiểu',
            'text' => 'Bố cục đi theo đúng trình tự thực tế để phụ huynh không bị rối ở màn đầu tiên.',
        ],
        [
            'icon' => 'fa-mobile-screen-button',
            'title' => 'Tối ưu cho điện thoại',
            'text' => 'Các khối tra cứu, đối chiếu và thanh toán vẫn dễ đọc trên màn hình nhỏ.',
        ],
        [
            'icon' => 'fa-headset',
            'title' => 'Có điểm quay lại khi cần',
            'text' => 'Lịch sử giao dịch và biên lai điện tử luôn sẵn để xem lại hoặc liên hệ hỗ trợ.',
        ],
    ],
    'assurance' => [
        'kicker' => 'Cam kết trải nghiệm',
        'title' => 'Không chỉ đẹp hơn, mà còn phải dễ dùng hơn trong từng thao tác.',
        'description' => 'Giao diện được đẩy theo hướng giàu lớp thị giác hơn nhưng vẫn giữ tính thực dụng: nút gọi hành động rõ, nội dung không bị loãng và người dùng luôn biết mình đang ở đâu.',
    ],
    'faq_section' => [
        'kicker' => 'Giải đáp nhanh',
        'title' => 'Các câu hỏi thường gặp ngay trên trang chủ.',
    ],
    'faq' => [
        [
            'question' => 'Nếu chưa nhớ mã học sinh thì sao?',
            'answer' => 'Có thể đăng nhập bằng tài khoản đã cấp hoặc liên hệ nhà trường để được hỗ trợ đối chiếu hồ sơ.',
        ],
        [
            'question' => 'Sau khi thanh toán có xem lại được không?',
            'answer' => 'Có. Biên lai điện tử và lịch sử giao dịch được lưu lại để xem lại bất kỳ lúc nào.',
        ],
        [
            'question' => 'Có cần thao tác nhiều màn hình không?',
            'answer' => 'Không. Trang chủ mới gom các lối vào chính và làm rõ thứ tự thao tác ngay từ đầu.',
        ],
    ],
];
