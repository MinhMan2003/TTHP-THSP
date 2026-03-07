@extends('layouts.app')

@section('title', 'DevStark - Học Lập Trình Để Đi Làm')

@section('styles')
<style>
    @media (max-width: 576px) {
        .hero-content h1 {
            font-size: 1.3rem !important;
        }
        
        .hero-content p {
            font-size: 0.9rem !important;
        }
        
        .hero-buttons .btn {
            padding: 0.6rem 1rem !important;
            font-size: 0.85rem !important;
        }
        
        .course-card .card-image {
            height: 130px !important;
        }
    }
</style>
@endsection

@section('content')
<!-- Hero Banner -->
@if(!isset($query) || empty($query))
<section class="hero-section">
    <div id="heroCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="5000">
        <div class="carousel-indicators">
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2"></button>
        </div>

        <div class="carousel-inner">
            <!-- Slide 1: ReactJS -->
            <div class="carousel-item active">
                <div class="hero-slide slide-1">
                    <div class="container">
                        <div class="row align-items-center">
                            <div class="col-lg-6">
                                <div class="hero-content animate-fade-in-left">
                                    <h1>Học ReactJS Miễn phí</h1>
                                    <p>Khóa học ReactJS từ cơ bản đến nâng cao. Kết quả của khóa học này là bạn có thể làm hầu hết các dự án thường gặp với ReactJS</p>

                                    <div class="hero-buttons">
                                        <a href="#courses" class="btn btn-light">
                                            <i class="fas fa-play me-2"></i>Học thử miễn phí
                                        </a>
                                        <a href="#courses" class="btn btn-outline-light">
                                            <i class="fas fa-graduation-cap me-2"></i>Khám phá khóa học
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="hero-image animate-fade-in-right">
                                    <img src="{{ asset('images/Banner_web_ReactJS.png') }}"
                                         alt="ReactJS">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Slide 2: Javascript Pro -->
            <div class="carousel-item">
                <div class="hero-slide slide-2">
                    <div class="container">
                        <div class="row align-items-center">
                            <div class="col-lg-6">
                                <div class="hero-content animate-fade-in-left">
                                    <h1>JavaScript Pro <span class="badge bg-warning text-dark ms-2" style="font-size: 0.5em;">HOT</span></h1>
                                    <p>Khóa học JavaScript chuyên sâu với hàng trăm bài tập thực tế. Từ cơ bản đến nâng cao với các dự án thực hành.</p>

                                    <div class="hero-buttons">
                                        <a href="#courses" class="btn btn-light">
                                            <i class="fas fa-rocket me-2"></i>Bắt đầu ngay
                                        </a>
                                        <a href="#courses" class="btn btn-outline-light">
                                            <i class="fas fa-book me-2"></i>Xem khóa học
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="hero-image animate-fade-in-right">
                                    <img src="{{ asset('images/Banner_web_Javascript.png') }}"
                                         alt="JavaScript Pro">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Slide 3: HTML/CSS -->
            <div class="carousel-item">
                <div class="hero-slide slide-3">
                    <div class="container">
                        <div class="row align-items-center">
                            <div class="col-lg-6">
                                <div class="hero-content animate-fade-in-left">
                                    <h1>HTML & CSS Pro</h1>
                                    <p>Thực hành dự án với Figma, hàng trăm bài tập, hướng dẫn 100% bởi chuyên gia. Xây dựng nền tảng vững chắc.</p>

                                    <div class="hero-buttons">
                                        <a href="#courses" class="btn btn-light">
                                            <i class="fas fa-play me-2"></i>Học thử miễn phí
                                        </a>
                                        <a href="#courses" class="btn btn-outline-light">
                                            <i class="fas fa-graduation-cap me-2"></i>Khám phá ngay
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="hero-image animate-fade-in-right">
                                    <img src="{{ asset('images/Banner_web_Figma.png') }}"
                                         alt="HTML CSS">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
            <i class="fas fa-chevron-left"></i>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
            <i class="fas fa-chevron-right"></i>
        </button>
    </div>
</section>
@endif

<!-- Search Results or Featured Courses Section -->
<section class="py-4" id="courses">
    <div class="container">
        <div class="row">
            <div class="col-12">
                @if(isset($query) && !empty($query))
                    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
                        <h2 class="section-title">
                            Kết quả tìm kiếm cho: "<span class="text-primary">{{ $query }}</span>"
                        </h2>
                        <a href="{{ route('home') }}" class="btn-outline-custom btn-sm">
                            <i class="fas fa-times me-1"></i>Xóa tìm kiếm
                        </a>
                    </div>

                    @if($featuredCourses->count() > 0)
                        <div class="alert-custom alert-info">
                            <i class="fas fa-search mt-1"></i>
                            <div>
                                <strong>Tìm thấy {{ $featuredCourses->count() }} khóa học phù hợp</strong>
                                <p class="mb-0 mt-1" style="font-size: 0.9rem;">Khám phá các khóa học dưới đây</p>
                            </div>
                        </div>
                    @else
                        <div class="alert-custom alert-warning">
                            <i class="fas fa-exclamation-triangle mt-1"></i>
                            <div>
                                <strong>Không tìm thấy khóa học nào</strong>
                                <p class="mb-0 mt-1" style="font-size: 0.9rem;">Thử tìm kiếm với từ khóa khác</p>
                            </div>
                        </div>
                        <div class="text-center py-4">
                            <p class="text-muted mb-3">Gợi ý tìm kiếm:</p>
                            <div class="d-flex flex-wrap justify-content-center gap-2">
                                <a href="{{ route('home', ['search' => 'JavaScript']) }}" class="btn btn-outline-secondary btn-sm">JavaScript</a>
                                <a href="{{ route('home', ['search' => 'HTML']) }}" class="btn btn-outline-secondary btn-sm">HTML</a>
                                <a href="{{ route('home', ['search' => 'CSS']) }}" class="btn btn-outline-secondary btn-sm">CSS</a>
                                <a href="{{ route('home', ['search' => 'React']) }}" class="btn btn-outline-secondary btn-sm">React</a>
                                <a href="{{ route('home', ['search' => 'PHP']) }}" class="btn btn-outline-secondary btn-sm">PHP</a>
                            </div>
                        </div>
                    @endif
                @else
                    <h2 class="section-title">
                        Khóa học nổi bật
                        <span class="badge ms-2" style="background: var(--gradient-primary); color: white; font-size: 0.6em;">MỚI</span>
                    </h2>
                @endif
            </div>
        </div>

        <div class="row g-4">
            @forelse($featuredCourses as $index => $course)
                <div class="col-lg-4 col-md-6">
                    <a href="{{ route('course.show', $course->id) }}" class="text-decoration-none">
                        <div class="course-card">
                            <div class="card-image">
                                @if($course->thumbnail)
                                    <img src="{{ $course->thumbnail_url }}"
                                         alt="{{ $course->title }}">
                                @else
                                    <div class="placeholder-course w-100 h-100">
                                        <i class="fas fa-laptop-code"></i>
                                    </div>
                                @endif
                                @if($course->price == 0)
                                    <span class="card-badge" style="background: var(--accent-emerald);">MIỄN PHÍ</span>
                                @else
                                    <span class="card-badge">HOT</span>
                                @endif
                            </div>

                            <div class="card-body">
                                <h5 class="card-title">{{ $course->title }}</h5>
                                <p class="card-instructor">
                                    <i class="fas fa-user-circle"></i>
                                    {{ $course->instructor->name ?? 'Chuyên gia' }}
                                </p>

                                <div class="card-meta">
                                    @php
    $totalLessons = $course->sections->reduce(function ($carry, $section) {
        return $carry + $section->lessons->count();
    }, 0);
    $totalDuration = $course->sections->reduce(function ($carry, $section) {
        return $carry + $section->lessons->sum('duration');
    }, 0);
@endphp
<span><i class="fas fa-play-circle"></i> {{ $totalLessons }} bài</span>
<span><i class="fas fa-clock"></i> {{ gmdate('H:i', $totalDuration * 60) }}</span>
                                </div>

                                <div class="card-price">
                                    @if($course->price > 0)
                                        <span class="price-current">{{ number_format($course->price, 0, ',', '.') }}đ</span>
                                    @else
                                        <span class="price-free">Miễn phí</span>
                                    @endif
                                    <i class="fas fa-arrow-right" style="color: var(--text-light); font-size: 0.8rem;"></i>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            @empty
                <div class="col-12">
                    <div class="text-center py-5">
                        <div style="width: 80px; height: 80px; background: var(--bg-light); border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                            <i class="fas fa-search fa-2x text-muted"></i>
                        </div>
                        <h4 class="text-muted">Chưa có khóa học nào</h4>
                        <p class="text-muted">Hiện tại chưa có khóa học nào trong hệ thống.</p>
                    </div>
                </div>
            @endforelse
        </div>

        @if($featuredCourses->count() > 0)
            <div class="text-center mt-5">
                <a href="{{ route('courses.all') }}" class="btn-primary-custom btn-lg">
                    <i class="fas fa-th-large me-2"></i>Xem tất cả khóa học
                    <i class="fas fa-arrow-right ms-2"></i>
                </a>
            </div>
        @endif
    </div>
</section>

<!-- Free Courses Section -->
@if(!isset($query) || empty($query))
<section class="py-4" style="background-color: white;">
    <div class="container">
        <div class="row">
            <div class="col-12">
                <h2 class="section-title">
                    Khóa học miễn phí
                    <span class="badge ms-2" style="background: linear-gradient(135deg, #10b981 0%, #06b6d4 100%); color: white; font-size: 0.6em;">0đ</span>
                </h2>
            </div>
        </div>

        <div class="row g-4">
            @forelse($freeCourses as $index => $course)
                <div class="col-lg-4 col-md-6">
                    <a href="{{ route('course.show', $course->id) }}" class="text-decoration-none">
                        <div class="course-card">
                            <div class="card-image">
                                @if($course->thumbnail)
                                    <img src="{{ $course->thumbnail_url }}"
                                         alt="{{ $course->title }}">
                                @else
                                    <div class="placeholder-course w-100 h-100">
                                        <i class="fas fa-laptop-code"></i>
                                    </div>
                                @endif
                                <span class="card-badge" style="background: var(--accent-emerald);">MIỄN PHÍ</span>
                            </div>

                            <div class="card-body">
                                <h5 class="card-title">{{ $course->title }}</h5>
                                <p class="card-instructor">
                                    <i class="fas fa-user-circle"></i>
                                    {{ $course->instructor->name ?? 'Chuyên gia' }}
                                </p>

                                <div class="card-meta">
                                    @php
    $totalLessons = $course->sections->reduce(function ($carry, $section) {
        return $carry + $section->lessons->count();
    }, 0);
    $totalDuration = $course->sections->reduce(function ($carry, $section) {
        return $carry + $section->lessons->sum('duration');
    }, 0);
@endphp
<span><i class="fas fa-play-circle"></i> {{ $totalLessons }} bài</span>
<span><i class="fas fa-clock"></i> {{ gmdate('H:i', $totalDuration * 60) }}</span>
                                </div>

                                <div class="card-price">
                                    <span class="price-free">Miễn phí</span>
                                    <i class="fas fa-arrow-right" style="color: var(--text-light); font-size: 0.8rem;"></i>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            @empty
                <div class="col-12">
                    <div class="text-center py-5">
                        <div style="width: 80px; height: 80px; background: var(--bg-light); border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                            <i class="fas fa-gift fa-2x text-muted"></i>
                        </div>
                        <h4 class="text-muted">Chưa có khóa học miễn phí</h4>
                        <p class="text-muted">Hiện tại chưa có khóa học miễn phí nào trong hệ thống.</p>
                    </div>
                </div>
            @endforelse
        </div>

        @if($freeCourses->count() > 0)
            <div class="text-center mt-5">
                <a href="{{ route('courses.free') }}" class="btn-outline-custom btn-lg">
                    <i class="fas fa-graduation-cap me-2"></i>Xem tất cả khóa học miễn phí
                </a>
            </div>
        @endif
    </div>
</section>
@endif
@endsection

@push('styles')
<style>
    /* Hero section text colors - ensure visibility on gradient backgrounds */
    .hero-slide h1,
    .hero-slide .h1 {
        color: #ffffff !important;
    }
    
    .hero-slide p,
    .hero-slide .lead {
        color: rgba(255, 255, 255, 0.95) !important;
    }
    
    .hero-slide .text-muted {
        color: rgba(255, 255, 255, 0.85) !important;
    }

    /* Hero section styling */
    .hero-section {
        margin-bottom: 2rem;
        position: relative;
    }

    .carousel-inner {
        overflow: hidden;
    }

    .carousel-item {
        transition: transform 0.8s ease-in-out;
    }

    .hero-content {
        opacity: 0;
        animation: fadeInLeft 0.8s ease-out 0.3s forwards;
    }

    .hero-image {
        opacity: 0;
        animation: fadeInRight 0.8s ease-out 0.5s forwards;
    }

    /* Carousel custom controls */
    .carousel-control-prev,
    .carousel-control-next {
        width: 45px;
        height: 45px;
        background: rgba(255, 255, 255, 0.2);
        border-radius: 50%;
        top: 50%;
        transform: translateY(-50%);
        opacity: 0;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        backdrop-filter: blur(10px);
    }

    .carousel:hover .carousel-control-prev,
    .carousel:hover .carousel-control-next {
        opacity: 1;
    }

    .carousel-control-prev {
        left: 15px;
    }

    .carousel-control-next {
        right: 15px;
    }

    .carousel-control-prev:hover,
    .carousel-control-next:hover {
        background: rgba(255, 255, 255, 0.9);
        color: var(--primary-color);
        transform: translateY(-50%) scale(1.1);
    }

    .carousel-control-prev i,
    .carousel-control-next i {
        font-size: 1.2rem;
    }

    /* Carousel indicators */
    .carousel-indicators {
        bottom: 15px;
        margin-bottom: 0;
        z-index: 15;
    }

    .carousel-indicators [data-bs-target] {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background-color: rgba(255, 255, 255, 0.5);
        border: 2px solid rgba(255, 255, 255, 0.8);
        margin: 0 4px;
        transition: all 0.3s ease;
    }

    .carousel-indicators [data-bs-target].active {
        background-color: white;
        transform: scale(1.2);
    }

    /* Section spacing */
    .section-title {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    /* Course card hover effect */
    .course-card {
        opacity: 0;
        animation: fadeInUp 0.6s ease-out forwards;
    }

    .course-card:nth-child(1) { animation-delay: 0.1s; }
    .course-card:nth-child(2) { animation-delay: 0.2s; }
    .course-card:nth-child(3) { animation-delay: 0.3s; }
    .course-card:nth-child(4) { animation-delay: 0.4s; }
    .course-card:nth-child(5) { animation-delay: 0.5s; }
    .course-card:nth-child(6) { animation-delay: 0.6s; }

    /* Responsive */
    @media (max-width: 768px) {
        .hero-content,
        .hero-image {
            animation: fadeInUp 0.6s ease-out forwards;
        }

        .carousel-control-prev,
        .carousel-control-next {
            display: none;
        }
    }
</style>
@endpush

@push('scripts')
<script>
    // Initialize carousel with smooth transitions
    document.addEventListener('DOMContentLoaded', function() {
        var heroCarousel = new bootstrap.Carousel(document.getElementById('heroCarousel'), {
            interval: 4000,
            ride: 'carousel',
            pause: 'hover',
            wrap: true,
            touch: true
        });

        // Add custom slide event listeners for smooth animations
        const carousel = document.getElementById('heroCarousel');
        
        carousel.addEventListener('slide.bs.carousel', function (e) {
            // Reset animations for new slide
            const newSlide = e.relatedTarget;
            const heroContent = newSlide.querySelector('.hero-content');
            const heroImage = newSlide.querySelector('.hero-image');
            
            if (heroContent) {
                heroContent.style.animation = 'none';
                heroContent.offsetHeight; // Trigger reflow
                heroContent.style.animation = 'slideInLeft 1s ease-out 0.3s forwards';
            }
            
            if (heroImage) {
                heroImage.style.animation = 'none';
                heroImage.offsetHeight; // Trigger reflow
                heroImage.style.animation = 'slideInRight 1s ease-out 0.5s forwards';
            }
        });
    });

    // Add animation when elements come into view
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate-fade-in');
            }
        });
    }, observerOptions);

    // Observe all course cards
    document.querySelectorAll('.course-card').forEach(card => {
        observer.observe(card);
    });
</script>
@endpush
