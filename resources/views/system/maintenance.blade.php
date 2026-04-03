<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme-preference="{{ ui_theme_preference() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $maintenanceState['title'] }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/frontend-performance.css') }}?v=1">
    <style>
        :root {
            color-scheme: light;
            --bg: #07131d;
            --bg-soft: rgba(18, 33, 49, 0.88);
            --line: rgba(123, 164, 198, 0.18);
            --text: #edf6ff;
            --muted: #9eb2c5;
            --accent: #6ab0ea;
            --accent-strong: #9bcbf3;
            --warning: #f2b457;
            --success: #58c394;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            display: grid;
            place-items: center;
            padding: 1.5rem;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: var(--text);
            background:
                radial-gradient(circle at top left, rgba(106, 176, 234, 0.16), transparent 26%),
                radial-gradient(circle at bottom right, rgba(47, 128, 195, 0.14), transparent 24%),
                linear-gradient(180deg, #07131d 0%, #0b1824 100%);
        }

        .maintenance-shell {
            width: min(100%, 920px);
            display: grid;
            gap: 1.25rem;
        }

        .maintenance-card {
            background: linear-gradient(180deg, rgba(18, 33, 49, 0.98) 0%, rgba(11, 24, 36, 0.98) 100%);
            border: 1px solid var(--line);
            border-radius: 28px;
            box-shadow: 0 24px 48px rgba(1, 7, 13, 0.38);
            overflow: hidden;
        }

        .maintenance-main {
            padding: clamp(1.5rem, 3vw, 2.5rem);
            display: grid;
            gap: 1.25rem;
        }

        .brand-row {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .brand-mark {
            width: 72px;
            height: 72px;
            border-radius: 20px;
            overflow: hidden;
            flex-shrink: 0;
            background: rgba(255, 255, 255, 0.96);
            box-shadow: 0 16px 28px rgba(1, 7, 13, 0.28);
        }

        .brand-mark img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .brand-copy small {
            display: inline-flex;
            padding: 0.38rem 0.72rem;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 700;
            color: #193047;
            background: rgba(242, 180, 87, 0.92);
        }

        .brand-copy h1 {
            margin: 0.9rem 0 0.4rem;
            font-size: clamp(2rem, 5vw, 3.1rem);
            line-height: 1.05;
        }

        .brand-copy p {
            margin: 0;
            color: var(--muted);
            line-height: 1.75;
            max-width: 52rem;
        }

        .maintenance-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.2fr) minmax(280px, 0.8fr);
            gap: 1rem;
        }

        .maintenance-panel {
            padding: 1rem 1.05rem;
            border-radius: 22px;
            border: 1px solid var(--line);
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.04), rgba(106, 176, 234, 0.05));
        }

        .maintenance-panel span {
            display: block;
            color: var(--muted);
            font-size: 0.78rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .maintenance-panel strong {
            display: block;
            margin-top: 0.45rem;
            font-size: 1rem;
            line-height: 1.55;
        }

        .maintenance-panel p,
        .maintenance-panel li {
            color: var(--muted);
            line-height: 1.65;
        }

        .maintenance-panel ul {
            margin: 0.8rem 0 0;
            padding-left: 1.15rem;
        }

        .actions-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.8rem;
        }

        .action-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.55rem;
            min-height: 50px;
            padding: 0.9rem 1.2rem;
            border-radius: 999px;
            border: 1px solid transparent;
            font-weight: 700;
            text-decoration: none;
            transition: transform 0.18s ease, background 0.18s ease;
        }

        .action-button:hover {
            transform: translateY(-1px);
        }

        .action-button--primary {
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-strong) 100%);
            color: #082033;
        }

        .action-button--secondary {
            background: rgba(255, 255, 255, 0.04);
            border-color: var(--line);
            color: var(--text);
        }

        .maintenance-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 0.7rem;
        }

        .maintenance-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.52rem 0.78rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--line);
            color: var(--muted);
            font-size: 0.86rem;
            font-weight: 600;
        }

        @media (max-width: 860px) {
            .maintenance-grid {
                grid-template-columns: 1fr;
            }

            .brand-row {
                align-items: flex-start;
            }
        }

        @media (max-width: 560px) {
            body {
                padding: 1rem;
            }

            .brand-row {
                flex-direction: column;
            }

            .brand-mark {
                width: 64px;
                height: 64px;
                border-radius: 18px;
            }

            .actions-row {
                flex-direction: column;
            }

            .action-button {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="maintenance-shell">
        <section class="maintenance-card">
            <div class="maintenance-main">
                <div class="brand-row">
                    <div class="brand-mark">
                        <img src="{{ asset('images/logothsp-web.png') }}" alt="Logo Trường Thực Hành Sư Phạm" width="256" height="256" decoding="async">
                    </div>
                    <div class="brand-copy">
                        <small>Maintenance Mode · HTTP 503</small>
                        <h1>{{ $maintenanceState['title'] }}</h1>
                        <p>{{ $maintenanceState['message'] }}</p>
                    </div>
                </div>

                <div class="maintenance-meta">
                    @if(!empty($maintenanceState['estimated_back_at']))
                        <div class="maintenance-chip">Dự kiến mở lại: {{ \Illuminate\Support\Carbon::parse($maintenanceState['estimated_back_at'])->format('d/m/Y H:i') }}</div>
                    @endif
                    @if(!empty($maintenanceState['updated_at']))
                        <div class="maintenance-chip">Cập nhật lúc {{ \Illuminate\Support\Carbon::parse($maintenanceState['updated_at'])->format('d/m/Y H:i') }}</div>
                    @endif
                </div>

                <div class="maintenance-grid">
                    <article class="maintenance-panel">
                        <span>Thông tin cho người dùng</span>
                        <strong>Website đang được tạm khóa để cập nhật.</strong>
                        <p>Trong thời gian này, các trang công khai và luồng thao tác thông thường sẽ tạm dừng để tránh phát sinh lỗi hoặc dữ liệu chưa đồng bộ.</p>
                        <p>Nếu bạn vừa thanh toán học phí, các luồng xác nhận giao dịch nền vẫn đang được giữ hoạt động để không làm mất dữ liệu thanh toán.</p>
                    </article>

                    <aside class="maintenance-panel">
                        <span>Hỗ trợ nội bộ</span>
                        <strong>Quản trị viên vẫn có thể đăng nhập để vận hành.</strong>
                        <ul>
                            <li>Tài khoản admin và kế toán vẫn vào được khu quản trị.</li>
                            <li>Bạn có thể quay lại sau hoặc liên hệ nhà trường nếu cần hỗ trợ gấp.</li>
                        </ul>
                    </aside>
                </div>

                <div class="actions-row">
                    <a href="{{ route('login') }}" class="action-button action-button--primary">Đăng nhập quản trị</a>
                    <a href="{{ $currentPath }}" class="action-button action-button--secondary">Tải lại trang</a>
                </div>
            </div>
        </section>
    </div>
</body>
</html>
