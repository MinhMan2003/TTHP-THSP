@extends('layouts.app')

@section('title', __('about.meta_title'))

@php
    $copy = trans('about');
    $highlights = $copy['highlights'];
    $audiences = $copy['audiences'];
    $features = $copy['features'];
    $process = $copy['process'];
    $commitments = $copy['commitments'];
    $supportCases = $copy['support_cases'];
    $hero = $copy['hero'];
    $goal = $copy['goal'];
    $audienceSection = $copy['audience_section'];
    $featuresSection = $copy['features_section'];
    $processSection = $copy['process_section'];
    $commitmentsSection = $copy['commitments_section'];
    $supportSection = $copy['support_section'];
@endphp

@section('content')
<div class="page-wrap section-stack about-page">
    <section class="hero-panel about-hero">
        <div class="hero-grid">
            <div class="hero-copy">
                <span class="eyebrow">{{ $hero['eyebrow'] }}</span>
                <h1>{{ $hero['title'] }}</h1>
                <p>{{ $hero['description'] }}</p>

                <div class="hero-actions mt-4">
                    <a href="{{ auth()->check() ? route('tuition.lookup') : route('login') }}" class="btn-primary-custom">
                        <i class="fas fa-magnifying-glass-dollar"></i>
                        {{ $hero['lookup_button'] }}
                    </a>
                    <a href="{{ route('contact') }}" class="btn-outline-custom">
                        <i class="fas fa-headset"></i>
                        {{ $hero['support_button'] }}
                    </a>
                </div>
            </div>

            <div class="hero-card about-hero-card">
                <div class="section-head mb-3">
                    <div>
                        <h2 class="section-title fs-4">{{ $goal['title'] }}</h2>
                        <p class="mb-0 text-muted">{{ $goal['description'] }}</p>
                    </div>
                </div>

                <div class="about-point-list">
                    @foreach($goal['points'] as $item)
                        <div class="soft-pill"><i class="fas fa-circle-check"></i>{{ $item }}</div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section>
        <div class="card-grid">
            @foreach($highlights as $item)
                <article class="feature-card about-feature-card">
                    <div class="icon-badge mb-3"><i class="fas {{ $item['icon'] }}"></i></div>
                    <h3>{{ $item['title'] }}</h3>
                    <p class="mb-0">{{ $item['text'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section class="split-grid">
        <article class="surface-card">
            <div class="section-head">
                <div>
                    <h2 class="section-title fs-4">{{ $audienceSection['title'] }}</h2>
                    <p class="text-muted">{{ $audienceSection['description'] }}</p>
                </div>
            </div>

            <div class="about-list">
                @foreach($audiences as $item)
                    <div class="about-list-item">
                        <i class="fas fa-user-check"></i>
                        <span>{{ $item }}</span>
                    </div>
                @endforeach
            </div>
        </article>

        <article class="surface-card">
            <div class="section-head">
                <div>
                    <h2 class="section-title fs-4">{{ $featuresSection['title'] }}</h2>
                    <p class="text-muted">{{ $featuresSection['description'] }}</p>
                </div>
            </div>

            <div class="about-list">
                @foreach($features as $item)
                    <div class="about-list-item">
                        <i class="fas fa-angle-right"></i>
                        <span>{{ $item }}</span>
                    </div>
                @endforeach
            </div>
        </article>
    </section>

    <section class="surface-card about-process">
        <div class="section-head">
            <div>
                <h2 class="section-title">{{ $processSection['title'] }}</h2>
                <p class="text-muted">{{ $processSection['description'] }}</p>
            </div>
        </div>

        <div class="about-process-grid">
            @foreach($process as $index => $item)
                <article class="about-process-card">
                    <span class="about-process-number">{{ $index + 1 }}</span>
                    <h3>{{ $item['title'] }}</h3>
                    <p>{{ $item['text'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section class="split-grid">
        <article class="surface-card">
            <div class="section-head">
                <div>
                    <h2 class="section-title fs-4">{{ $commitmentsSection['title'] }}</h2>
                    <p class="text-muted">{{ $commitmentsSection['description'] }}</p>
                </div>
            </div>

            <div class="about-list">
                @foreach($commitments as $item)
                    <div class="about-list-item">
                        <i class="fas fa-shield-heart"></i>
                        <span>{{ $item }}</span>
                    </div>
                @endforeach
            </div>
        </article>

        <article class="surface-card">
            <div class="section-head">
                <div>
                    <h2 class="section-title fs-4">{{ $supportSection['title'] }}</h2>
                    <p class="text-muted">{{ $supportSection['description'] }}</p>
                </div>
            </div>

            <div class="about-list">
                @foreach($supportCases as $item)
                    <div class="about-list-item">
                        <i class="fas fa-circle-info"></i>
                        <span>{{ $item }}</span>
                    </div>
                @endforeach
            </div>

            <div class="actions-row mt-4">
                <a href="{{ route('contact') }}" class="btn-outline-custom">
                    <i class="fas fa-envelope"></i>
                    {{ $supportSection['contact_button'] }}
                </a>
                <a href="{{ auth()->check() ? route('tuition.history') : route('login') }}" class="btn-outline-custom">
                    <i class="fas fa-clock-rotate-left"></i>
                    {{ $supportSection['history_button'] }}
                </a>
            </div>
        </article>
    </section>
</div>
@endsection
@push('styles')
<link rel="stylesheet" href="{{ asset('css/about-page.css') }}?v=1">
@endpush
