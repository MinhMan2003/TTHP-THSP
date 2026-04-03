@extends('layouts.app')

@section('title', __('contact.meta_title'))

@php
    $copy = trans('contact');
    $hero = $copy['hero'];
    $schedule = $copy['schedule'];
    $contacts = $copy['contacts'];
    $prepare = $copy['prepare'];
    $faqSection = $copy['faq_section'];
    $faq = $copy['faq'];
@endphp

@section('content')
<div class="page-wrap section-stack contact-page">
    <section class="hero-panel">
        <div class="hero-grid">
            <div class="hero-copy">
                <span class="eyebrow">{{ $hero['eyebrow'] }}</span>
                <h1>{{ $hero['title'] }}</h1>
                <p>{{ $hero['description'] }}</p>
                <div class="hero-actions mt-4">
                    <a href="tel:02943330000" class="btn-primary-custom">
                        <i class="fas fa-phone"></i>
                        {{ $hero['call_button'] }}
                    </a>
                    <a href="mailto:thptspham@travinh.edu.vn" class="btn-ghost-custom">
                        <i class="fas fa-envelope"></i>
                        {{ $hero['email_button'] }}
                    </a>
                </div>
            </div>

            <div class="hero-card contact-schedule-card">
                <div class="section-head mb-3">
                    <div>
                        <h2 class="section-title fs-4">{{ $schedule['title'] }}</h2>
                        <p class="mb-0 text-muted">{{ $schedule['description'] }}</p>
                    </div>
                </div>
                <div class="d-grid gap-3">
                    @foreach($schedule['items'] as $item)
                        <div class="soft-pill"><i class="fas {{ $item['icon'] }}"></i>{{ $item['text'] }}</div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section>
        <div class="card-grid contact-channel-grid">
            @foreach($contacts as $item)
                <article class="feature-card contact-channel-card">
                    <div class="contact-channel-card__header">
                        <div class="icon-badge"><i class="fas {{ $item['icon'] }}"></i></div>
                        <div>
                            <h3>{{ $item['title'] }}</h3>
                            <p>{{ $item['text'] }}</p>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section class="split-grid contact-support-grid">
        <article class="surface-card contact-help-card">
            <div class="section-head">
                <div>
                    <h2 class="section-title fs-4">{{ $prepare['title'] }}</h2>
                    <p class="text-muted">{{ $prepare['description'] }}</p>
                </div>
            </div>
            <div class="d-grid gap-3">
                @foreach($prepare['items'] as $item)
                    <div class="soft-pill"><i class="fas {{ $item['icon'] }}"></i>{{ $item['text'] }}</div>
                @endforeach
            </div>
        </article>

        <article class="surface-card contact-help-card">
            <div class="section-head">
                <div>
                    <h2 class="section-title fs-4">{{ $faqSection['title'] }}</h2>
                    <p class="text-muted">{{ $faqSection['description'] }}</p>
                </div>
            </div>
            <div class="d-grid gap-3">
                @foreach($faq as $item)
                    <div>
                        <h3 class="fs-6 fw-bold mb-1">{{ $item['title'] }}</h3>
                        <p class="mb-0 text-muted">{{ $item['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </article>
    </section>
</div>
@endsection
@push('styles')
<link rel="stylesheet" href="{{ asset('css/contact-page.css') }}?v=1">
@endpush
