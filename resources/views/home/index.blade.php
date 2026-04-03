@extends('layouts.app')

@section('title', __('home.meta_title'))

@php
    $copy = trans('home');
    $portalStudentActive = session()->has('portal_student_id');
    $isAuthenticated = auth()->check() || $portalStudentActive;
    $isStudentAccount = $portalStudentActive || (bool) auth()->user()?->student_id;

    $lookupUrl = $isAuthenticated ? route('tuition.lookup') : route('login');
    $paymentUrl = $isAuthenticated ? route('tuition.payment') : route('login');
    $historyUrl = $isAuthenticated ? route('tuition.history') : route('login');

    $quickCardUrls = [
        'lookup' => $lookupUrl,
        'payment' => $paymentUrl,
        'history' => $historyUrl,
    ];

    $quickCards = collect($copy['quick_cards'])->map(function (array $item) use ($quickCardUrls, $lookupUrl) {
        $item['url'] = $quickCardUrls[$item['action']] ?? $lookupUrl;

        return $item;
    })->values()->all();

    $heroMetrics = $copy['hero_metrics'];
    $journeySteps = $copy['journey_steps'];
    $supportHighlights = $copy['support_highlights'];
    $faqItems = $copy['faq'];
    $hero = $copy['hero'];
    $processSection = $copy['process'];
    $assuranceSection = $copy['assurance'];
    $faqSection = $copy['faq_section'];
    $marqueeItems = array_merge($copy['marquee_items'], $copy['marquee_items']);
@endphp

@section('content')
<div class="page-wrap section-stack home-page">
    <section class="home-hero">
        <div class="home-hero__grid">
            <div class="home-intro">
                <h1>{{ $hero['title'] }}</h1>
                <p class="home-intro__lead">{{ $hero['lead'] }}</p>

                <div class="hero-actions">
                    <a href="{{ $lookupUrl }}" class="btn-primary-custom">
                        <i class="fas fa-magnifying-glass-dollar"></i>
                        {{ $isStudentAccount ? $hero['primary_button_student'] : $hero['primary_button_guest'] }}
                    </a>
                    <a href="{{ route('contact') }}" class="btn-outline-custom">
                        <i class="fas fa-headset"></i>
                        {{ $hero['secondary_button'] }}
                    </a>
                </div>

                <div class="home-shortcuts" aria-label="{{ $copy['marquee_aria'] }}">
                    @foreach($quickCards as $item)
                        <a href="{{ $item['url'] }}" class="home-shortcut">
                            <span class="home-shortcut__icon" aria-hidden="true">
                                <i class="fas {{ $item['icon'] }}"></i>
                            </span>
                            <span class="home-shortcut__copy">
                                <strong>{{ $item['title'] }}</strong>
                                <span>{{ $item['button'] }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>

                <div class="home-metrics home-metrics--compact" aria-label="{{ $hero['metrics_aria'] }}">
                    @foreach($heroMetrics as $item)
                        <span class="home-metric-inline"><strong>{{ $item['value'] }}</strong> {{ $item['label'] }}</span>
                    @endforeach
                </div>

                <section class="home-lookup-card hero-card">
                    <div class="home-lookup-card__head">
                        <h2>{{ $hero['lookup_title'] }}</h2>
                    </div>
                    <form action="{{ route('home.quick-lookup') }}" method="GET" class="home-lookup-form">
                        <div>
                            <label for="student_code" class="form-label">{{ $hero['student_code_label'] }}</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="student_code"
                                    name="student_code"
                                    value="{{ request('student_code') }}"
                                    placeholder="{{ $hero['student_code_placeholder'] }}"
                                    required
                                >
                            </div>
                        </div>

                        <button type="submit" class="btn-primary-custom home-lookup-form__button">
                            <i class="fas fa-arrow-right"></i>
                            {{ $hero['lookup_button'] }}
                        </button>
                    </form>
                </section>
            </div>
        </div>
    </section>

    <section class="card-grid home-quick-grid">
        @foreach($quickCards as $item)
            <article class="feature-card home-quick-card">
                <span class="home-quick-card__index">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                <div class="icon-badge"><i class="fas {{ $item['icon'] }}"></i></div>
                <h3>{{ $item['title'] }}</h3>
                <p>{{ $item['text'] }}</p>
                <a href="{{ $item['url'] }}" class="btn-outline-custom home-quick-card__button">
                    <i class="fas fa-arrow-right"></i>
                    {{ $item['button'] }}
                </a>
            </article>
        @endforeach
    </section>

    <section class="home-marquee" aria-label="{{ $copy['marquee_aria'] }}">
        <div class="home-marquee__track">
            @foreach($marqueeItems as $item)
                <span>{{ $item }}</span>
            @endforeach
        </div>
    </section>

    <section class="home-section home-process">
        <div class="home-section__heading">
            <div>
                <span class="home-kicker">{{ $processSection['kicker'] }}</span>
                <h2>{{ $processSection['title'] }}</h2>
            </div>
            <p>{{ $processSection['description'] }}</p>
        </div>

        <div class="home-process__grid">
            @foreach($journeySteps as $item)
                <article class="home-process-card">
                    <span class="home-process-card__step">{{ $item['step'] }}</span>
                    <div class="home-process-card__icon">
                        <i class="fas {{ $item['icon'] }}"></i>
                    </div>
                    <h3>{{ $item['title'] }}</h3>
                    <p>{{ $item['text'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section class="home-detail-grid">
        <article class="home-assurance">
            <div class="home-section__heading home-section__heading--compact">
                <div>
                    <span class="home-kicker">{{ $assuranceSection['kicker'] }}</span>
                    <h2>{{ $assuranceSection['title'] }}</h2>
                </div>
                <p>{{ $assuranceSection['description'] }}</p>
            </div>

            <div class="home-assurance__list">
                @foreach($supportHighlights as $item)
                    <article class="home-assurance__item">
                        <div class="home-assurance__icon">
                            <i class="fas {{ $item['icon'] }}"></i>
                        </div>
                        <div>
                            <h3>{{ $item['title'] }}</h3>
                            <p>{{ $item['text'] }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </article>

        <article class="home-faq">
            <div class="home-section__heading home-section__heading--compact">
                <div>
                    <span class="home-kicker">{{ $faqSection['kicker'] }}</span>
                    <h2>{{ $faqSection['title'] }}</h2>
                </div>
            </div>

            <div class="home-faq__list">
                @foreach($faqItems as $item)
                    <article class="home-faq__item">
                        <h3>{{ $item['question'] }}</h3>
                        <p>{{ $item['answer'] }}</p>
                    </article>
                @endforeach
            </div>
        </article>
    </section>
</div>
@endsection
@push('styles')
<link rel="stylesheet" href="{{ asset('css/home-page.css') }}?v=1">
@endpush

@push('scripts')
<script src="{{ asset('js/home-page.js') }}?v=1" defer></script>
@endpush
