@extends('layouts.app')

@section('title', $course->title . ' - DevStark')

@section('styles')
<style>
    /* Course Detail Responsive */
    @media (max-width: 991px) {
        .course-detail .col-lg-8,
        .course-detail .col-lg-4 {
            width: 100%;
            flex: 0 0 100%;
            max-width: 100%;
        }

        .course-sidebar {
            position: relative !important;
            top: 0 !important;
            margin-top: 1rem;
        }

        .course-title {
            font-size: 1.5rem !important;
        }

        .course-description {
            font-size: 1rem !important;
        }

        .course-meta {
            gap: 1rem !important;
        }

        .course-meta .meta-item {
            font-size: 0.9rem;
        }

        .course-meta .meta-item > div {
            width: 30px !important;
            height: 30px !important;
        }
    }

    @media (max-width: 576px) {
        .course-header {
            padding: 0;
        }

        .course-title {
            font-size: 1.3rem !important;
        }

        .course-meta {
            flex-direction: column !important;
            gap: 0.75rem !important;
        }

        .learning-outcomes,
        .course-content {
            padding: 1rem !important;
        }

        .section-header .p-3 {
            padding: 0.75rem !important;
        }

        .section-info {
            gap: 0.5rem !important;
        }

        .section-info h5 {
            font-size: 0.95rem;
        }

        .section-meta {
            display: none !important;
        }

        .course-enroll-card {
            padding: 1rem !important;
        }

        .price-current {
            font-size: 2rem !important;
        }

        .price-free {
            font-size: 1.5rem !important;
        }

        .feature-item {
            font-size: 0.9rem;
        }

        .feature-item > div {
            width: 28px !important;
            height: 28px !important;
        }
    }
</style>
@endsection

@section('content')
<div class="container-fluid px-4 mt-4">
    <div class="row">
        <!-- Course Content (Left Side) -->
        <div class="col-lg-8">
            <!-- Course Header -->
            <div class="course-header mb-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="badge" style="background: var(--gradient-primary); color: white; padding: 6px 12px; font-size: 0.75rem;">
                        <i class="fas fa-star me-1"></i>Khóa học nổi bật
                    </span>
                </div>

                <h1 class="course-title mb-3" style="font-size: 2rem; font-weight: 800; color: var(--text-dark);">{{ $course->title }}</h1>
                <p class="course-description text-muted mb-4" style="font-size: 1.05rem; line-height: 1.7;">{{ $course->description }}</p>

                <!-- Course Meta Info -->
                <div class="course-meta d-flex flex-wrap gap-4 mb-4">
                    <div class="meta-item d-flex align-items-center gap-2">
                        <div style="width: 36px; height: 36px; background: rgba(99, 102, 241, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-book text-primary"></i>
                        </div>
                        <span><strong>{{ $course->sections->count() }}</strong> chương</span>
                    </div>
                    <div class="meta-item d-flex align-items-center gap-2">
                        <div style="width: 36px; height: 36px; background: rgba(16, 185, 129, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-play-circle" style="color: var(--accent-emerald);"></i>
                        </div>
                        <span><strong>{{ $totalLessons }}</strong> bài học</span>
                    </div>
                    <div class="meta-item d-flex align-items-center gap-2">
                        <div style="width: 36px; height: 36px; background: rgba(245, 158, 11, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-clock" style="color: var(--secondary-color);"></i>
                        </div>
                        <span>Thời lượng <strong>{{ gmdate('H:i', $totalDuration * 60) }}</strong></span>
                    </div>
                </div>
            </div>

            <!-- What You'll Learn -->
            <div class="learning-outcomes mb-4 p-4" style="background: white; border-radius: var(--radius-lg); box-shadow: var(--shadow-sm);">
                <h3 class="section-subtitle mb-4" style="font-size: 1.25rem; font-weight: 700; color: var(--text-dark);">
                    <i class="fas fa-graduation-cap me-2" style="color: var(--primary-color);"></i>
                    Bạn sẽ học được gì?
                </h3>
                @if($course->learning_outcomes && count($course->learning_outcomes) > 0)
                    <div class="row">
                        @php
                            $outcomes = $course->learning_outcomes;
                            $halfCount = ceil(count($outcomes) / 2);
                            $leftColumn = array_slice($outcomes, 0, $halfCount);
                            $rightColumn = array_slice($outcomes, $halfCount);
                        @endphp

                        <div class="col-md-6">
                            <ul class="learning-list" style="list-style: none; padding: 0;">
                                @foreach($leftColumn as $outcome)
                                    <li class="d-flex align-items-start mb-3">
                                        <div style="width: 24px; height: 24px; background: rgba(16, 185, 129, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-right: 12px;">
                                            <i class="fas fa-check" style="color: var(--accent-emerald); font-size: 0.7rem;"></i>
                                        </div>
                                        <span style="color: var(--text-dark-2);">{{ $outcome }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        @if(count($rightColumn) > 0)
                        <div class="col-md-6">
                            <ul class="learning-list" style="list-style: none; padding: 0;">
                                @foreach($rightColumn as $outcome)
                                    <li class="d-flex align-items-start mb-3">
                                        <div style="width: 24px; height: 24px; background: rgba(16, 185, 129, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-right: 12px;">
                                            <i class="fas fa-check" style="color: var(--accent-emerald); font-size: 0.7rem;"></i>
                                        </div>
                                        <span style="color: var(--text-dark-2);">{{ $outcome }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                    </div>
                @else
                    <div class="alert-custom alert-info">
                        <i class="fas fa-info-circle mt-1"></i>
                        <span>Thông tin mục tiêu học tập sẽ được cập nhật sớm.</span>
                    </div>
                @endif
            </div>

            <!-- Course Content -->
            <div class="course-content p-4" style="background: white; border-radius: var(--radius-lg); box-shadow: var(--shadow-sm);">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3 class="section-subtitle mb-0" style="font-size: 1.25rem; font-weight: 700; color: var(--text-dark);">
                        <i class="fas fa-list-alt me-2" style="color: var(--primary-color);"></i>
                        Nội dung khóa học
                    </h3>
                    <button class="btn btn-sm" style="background: var(--bg-light); color: var(--text-dark); border-radius: var(--radius-full);" onclick="toggleAllSections()">
                        <span id="toggleText">Mở rộng tất cả</span>
                        <i class="fas fa-chevron-down ms-1" style="font-size: 0.7rem;"></i>
                    </button>
                </div>

                <div class="course-curriculum">
                    @foreach($course->sections as $index => $section)
                    <div class="section-item mb-3">
                        <div class="section-header" onclick="toggleSection({{ $index }})" style="cursor: pointer;">
                            <div class="d-flex justify-content-between align-items-center p-3" style="background: var(--bg-light); border-radius: var(--radius-md); transition: all 0.2s ease;">
                                <div class="section-info d-flex align-items-center gap-3">
                                    <div style="width: 32px; height: 32px; background: var(--gradient-primary); border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; font-size: 0.85rem;">
                                        {{ $loop->iteration }}
                                    </div>
                                    <h5 class="mb-0" style="font-weight: 600; color: var(--text-dark);">{{ $section->title }}</h5>
                                </div>
                                <div class="section-meta d-flex align-items-center gap-3">
                                    <span class="text-muted" style="font-size: 0.85rem;">{{ $section->lessons->count() }} bài học</span>
                                    <i class="fas fa-chevron-right section-toggle" id="toggle-{{ $index }}" style="color: var(--text-muted); font-size: 0.75rem; transition: transform 0.3s ease;"></i>
                                </div>
                            </div>
                        </div>

                        <div class="section-content collapse" id="section-{{ $index }}" style="padding: 0.5rem 0;">
                            <div class="lessons-list" style="border-left: 3px solid var(--primary-light); margin-left: 16px; padding-left: 16px;">
                                @foreach($section->lessons as $lesson)
                                <div class="lesson-item py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid var(--bg-light); transition: all 0.2s ease;">
                                    <div class="lesson-info d-flex align-items-center gap-3">
                                        <div style="width: 24px; height: 24px; background: rgba(99, 102, 241, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                            <i class="fas fa-play" style="color: var(--primary-color); font-size: 0.6rem;"></i>
                                        </div>
                                        <span style="color: var(--text-dark-2);">{{ $loop->parent->iteration }}.{{ $loop->iteration }}. {{ $lesson->title }}</span>
                                    </div>
                                    <div class="lesson-duration text-muted" style="font-size: 0.85rem;">
                                        <i class="fas fa-clock me-1"></i>
                                        {{ gmdate('i:s', $lesson->duration * 60) }}
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Course Sidebar (Right Side) -->
        <div class="col-lg-4">
            <div class="course-sidebar" style="position: sticky; top: 90px;">
                <!-- Course Image -->
                <div class="course-image-container mb-4">
                    <div class="course-preview-image position-relative" style="border-radius: var(--radius-lg); overflow: hidden; box-shadow: var(--shadow-lg);">
                        @if($course->thumbnail)
                            <img src="{{ $course->thumbnail_url }}"
                                 alt="{{ $course->title }}"
                                 class="img-fluid w-100"
                                 style="object-fit: cover;">
                        @else
                            <div class="placeholder-course-image d-flex align-items-center justify-content-center" style="height: 220px; background: linear-gradient(135deg, #e0f2fe 0%, #bae6fd 100%);">
                                <div class="text-center">
                                    <i class="fas fa-laptop-code fa-4x mb-2" style="color: var(--primary-light);"></i>
                                    <p class="mb-0" style="color: var(--primary-color); font-weight: 600;">{{ $course->title }}</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Course Price and Enroll -->
                <div class="course-enroll-card p-4 mb-4" style="background: white; border-radius: var(--radius-lg); box-shadow: var(--shadow-lg);">
                    @if($course->price > 0)
                        <div class="price-section text-center mb-4">
                            <span class="price-current" style="font-size: 2.5rem; font-weight: 800; background: var(--gradient-primary); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                                {{ number_format($course->price, 0, ',', '.') }}đ
                            </span>
                        </div>
                    @else
                        <div class="price-section text-center mb-4">
                            <span class="price-free" style="font-size: 2rem; font-weight: 700; color: var(--accent-emerald);">
                                Miễn phí
                            </span>
                        </div>
                    @endif

                    @auth
                        <form action="{{ route('course.enroll', $course->id) }}" method="POST" id="enrollForm">
                            @csrf
                            @if($course->price > 0)
                                <button type="button" class="btn-primary-custom w-100 mb-3 py-3" onclick="confirmPayment()">
                                    <i class="fas fa-credit-card me-2"></i>THANH TOÁN & HỌC NGAY
                                </button>
                            @else
                                <button type="button" class="btn-primary-custom w-100 mb-3 py-3" style="background: linear-gradient(135deg, #10b981 0%, #06b6d4 100%);" onclick="confirmFreeEnroll()">
                                    <i class="fas fa-graduation-cap me-2"></i>ĐĂNG KÝ HỌC MIỄN PHÍ
                                </button>
                            @endif
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn-primary-custom w-100 mb-3 py-3">
                            <i class="fas fa-sign-in-alt me-2"></i>ĐĂNG NHẬP ĐỂ HỌC
                        </a>
                    @endauth

                    <!-- Course Features -->
                    <div class="course-features pt-3" style="border-top: 1px solid var(--bg-light);">
                        <div class="feature-item d-flex align-items-center mb-3">
                            <div style="width: 32px; height: 32px; background: var(--bg-light); border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; margin-right: 12px;">
                                <i class="fas fa-book" style="color: var(--primary-color);"></i>
                            </div>
                            <span>Tổng số <strong>{{ $totalLessons }}</strong> bài học</span>
                        </div>
                        <div class="feature-item d-flex align-items-center mb-3">
                            <div style="width: 32px; height: 32px; background: var(--bg-light); border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; margin-right: 12px;">
                                <i class="fas fa-clock" style="color: var(--secondary-color);"></i>
                            </div>
                            <span>Thời lượng {{ gmdate('H \g\i\ờ i \p\h\ú\t', $totalDuration * 60) }}</span>
                        </div>
                        <div class="feature-item d-flex align-items-center mb-3">
                            <div style="width: 32px; height: 32px; background: var(--bg-light); border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; margin-right: 12px;">
                                <i class="fas fa-infinity" style="color: var(--accent-violet);"></i>
                            </div>
                            <span>Học mọi lúc, mọi nơi</span>
                        </div>
                        <div class="feature-item d-flex align-items-center">
                            <div style="width: 32px; height: 32px; background: var(--bg-light); border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; margin-right: 12px;">
                                <i class="fas fa-certificate" style="color: var(--accent-rose);"></i>
                            </div>
                            <span>Chứng chỉ hoàn thành</span>
                        </div>
                    </div>
                </div>

                <!-- Instructor Info -->
                @if($course->instructor)
                <div class="instructor-card p-4" style="background: white; border-radius: var(--radius-lg); box-shadow: var(--shadow-md);">
                    <h5 class="mb-3" style="font-weight: 700; color: var(--text-dark);">
                        <i class="fas fa-user-tie me-2" style="color: var(--primary-color);"></i>
                        Giảng viên
                    </h5>
                    <div class="instructor-info d-flex align-items-center">
                        <div class="instructor-avatar me-3">
                            <div class="avatar d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; background: var(--gradient-primary); border-radius: 50%;">
                                <i class="fas fa-user text-white" style="font-size: 1.5rem;"></i>
                            </div>
                        </div>
                        <div class="instructor-details">
                            <h6 class="mb-1" style="font-weight: 700; color: var(--text-dark);">{{ $course->instructor->name }}</h6>
                            <p class="text-muted mb-0" style="font-size: 0.85rem;">Chuyên gia lập trình</p>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<style>
/* Course detail page styles */
.course-title {
    font-size: 2rem;
    font-weight: 700;
    color: var(--text-dark);
}

.section-subtitle {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--text-dark);
}

.course-meta .meta-item {
    display: flex;
    align-items: center;
    font-size: 0.95rem;
}

.learning-list {
    list-style: none;
    padding: 0;
}

.learning-list li {
    padding: 0.5rem 0;
    display: flex;
    align-items: flex-start;
}

.section-header {
    cursor: pointer;
    transition: all 0.3s ease;
}

.section-header:hover > div {
    background: rgba(99, 102, 241, 0.08) !important;
}

.section-toggle {
    transition: transform 0.3s ease;
}

.section-toggle.rotated {
    transform: rotate(90deg);
}

.lesson-item {
    cursor: pointer;
    transition: all 0.2s ease;
}

.lesson-item:hover {
    background: rgba(99, 102, 241, 0.05);
    padding-left: 20px !important;
}

.course-enroll-card {
    box-shadow: 0 10px 40px rgba(0,0,0,0.1);
}

.price {
    font-weight: 700;
    font-size: 2rem;
}

.course-features .feature-item {
    font-size: 0.9rem;
    color: var(--text-dark-2);
}

.instructor-card {
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
}

.cursor-pointer {
    cursor: pointer;
}

/* Button hover effects */
.btn-primary-custom {
    position: relative;
    overflow: hidden;
}

.btn-primary-custom::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s ease;
}

.btn-primary-custom:hover::before {
    left: 100%;
}

/* Responsive */
@media (max-width: 991px) {
    .course-sidebar {
        position: static !important;
        margin-top: 2rem;
    }
}

@media (max-width: 768px) {
    .course-title {
        font-size: 1.5rem;
    }

    .course-meta {
        gap: 1rem !important;
    }

    .meta-item {
        font-size: 0.85rem;
    }
}
</style>

<script>
function toggleSection(index) {
    const content = document.getElementById('section-' + index);
    const toggle = document.getElementById('toggle-' + index);

    if (content.classList.contains('show')) {
        content.classList.remove('show');
        toggle.classList.remove('rotated');
    } else {
        content.classList.add('show');
        toggle.classList.add('rotated');
    }
}

function toggleAllSections() {
    const allSections = document.querySelectorAll('.section-content');
    const allToggles = document.querySelectorAll('.section-toggle');
    const toggleText = document.getElementById('toggleText');

    let allExpanded = true;
    allSections.forEach(section => {
        if (!section.classList.contains('show')) {
            allExpanded = false;
        }
    });

    if (allExpanded) {
        allSections.forEach(section => section.classList.remove('show'));
        allToggles.forEach(toggle => toggle.classList.remove('rotated'));
        toggleText.textContent = 'Mở rộng tất cả';
    } else {
        allSections.forEach(section => section.classList.add('show'));
        allToggles.forEach(toggle => toggle.classList.add('rotated'));
        toggleText.textContent = 'Thu gọn tất cả';
    }
}

// Enhanced SweetAlert confirmation
function confirmPayment() {
    Swal.fire({
        title: '<span style="font-size: 1.5rem; font-weight: 700;">Xác nhận thanh toán</span>',
        html: `
            <div class="text-start" style="padding: 10px 0;">
                <div style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.1) 0%, rgba(139, 92, 246, 0.1) 100%); padding: 15px; border-radius: 12px; margin-bottom: 15px;">
                    <p class="mb-2" style="font-size: 0.9rem; color: #64748b;">Khóa học</p>
                    <p class="mb-0" style="font-weight: 600; color: #1e293b;">{{ $course->title }}</p>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3" style="padding: 10px 0; border-bottom: 1px solid #f1f5f9;">
                    <span style="color: #64748b;">Giá</span>
                    <span style="font-size: 1.25rem; font-weight: 700; background: linear-gradient(135deg, #0ea5e9 0%, #06b6d4 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">{{ number_format($course->price, 0, ',', '.') }}đ</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3" style="padding: 10px 0; border-bottom: 1px solid #f1f5f9;">
                    <span style="color: #64748b;">Tổng bài học</span>
                    <span style="font-weight: 600;">{{ $totalLessons }} bài</span>
                </div>
                <div class="d-flex justify-content-between align-items-center" style="padding: 10px 0;">
                    <span style="color: #64748b;">Thời lượng</span>
                    <span style="font-weight: 600;">{{ gmdate('H \g\i\ờ i \p\h\ú\t', $totalDuration * 60) }}</span>
                </div>
            </div>
        `,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-credit-card me-2"></i>Thanh toán ngay',
        cancelButtonText: '<i class="fas fa-times me-2"></i>Hủy bỏ',
        confirmButtonColor: '#0ea5e9',
        cancelButtonColor: '#94a3b8',
        customClass: {
            popup: 'payment-confirm-popup',
            confirmButton: 'btn-primary-custom',
            cancelButton: 'btn-outline-custom'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: '<span style="font-size: 1.25rem; font-weight: 700;">Đang xử lý...</span>',
                html: '<p>Vui lòng chờ trong giây lát</p>',
                icon: 'info',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            document.getElementById('enrollForm').submit();
        }
    });
}

function confirmFreeEnroll() {
    Swal.fire({
        title: '<span style="font-size: 1.5rem; font-weight: 700;">Đăng ký khóa học miễn phí</span>',
        html: `
            <div class="text-start" style="padding: 10px 0;">
                <div style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(6, 182, 212, 0.1) 100%); padding: 15px; border-radius: 12px; margin-bottom: 15px;">
                    <p class="mb-2" style="font-size: 0.9rem; color: #64748b;">Khóa học</p>
                    <p class="mb-0" style="font-weight: 600; color: #1e293b;">{{ $course->title }}</p>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3" style="padding: 10px 0; border-bottom: 1px solid #f1f5f9;">
                    <span style="color: #64748b;">Giá</span>
                    <span style="font-size: 1.25rem; font-weight: 700; color: #10b981;">Miễn phí</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3" style="padding: 10px 0; border-bottom: 1px solid #f1f5f9;">
                    <span style="color: #64748b;">Tổng bài học</span>
                    <span style="font-weight: 600;">{{ $totalLessons }} bài</span>
                </div>
                <div class="d-flex justify-content-between align-items-center" style="padding: 10px 0;">
                    <span style="color: #64748b;">Thời lượng</span>
                    <span style="font-weight: 600;">{{ gmdate('H \g\i\ờ i \p\h\ú\t', $totalDuration * 60) }}</span>
                </div>
            </div>
        `,
        icon: 'success',
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-graduation-cap me-2"></i>Đăng ký ngay',
        cancelButtonText: '<i class="fas fa-times me-2"></i>Hủy bỏ',
        confirmButtonColor: '#10b981',
        cancelButtonColor: '#94a3b8',
        customClass: {
            popup: 'free-enroll-popup'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: '<span style="font-size: 1.25rem; font-weight: 700;">Đang xử lý...</span>',
                html: '<p>Vui lòng chờ trong giây lát</p>',
                icon: 'info',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            document.getElementById('enrollForm').submit();
        }
    });
}
</script>

<style>
.payment-confirm-popup .swal2-html-container,
.free-enroll-popup .swal2-html-container {
    text-align: left !important;
}

.payment-confirm-popup .swal2-title,
.free-enroll-popup .swal2-title {
    font-size: 24px !important;
    font-weight: 700 !important;
}
</style>
@endsection
