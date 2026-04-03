@extends('layouts.app')

@section('title', __('blog.detail.meta_title'))

@php
    $articles = trans('blog.articles');
    $article = $articles[(int) $id] ?? collect($articles)->first();
    $relatedPosts = collect($articles)
        ->except((int) $id)
        ->take(3)
        ->map(function ($item, $key) {
            return array_merge(['id' => $key], $item);
        })
        ->values();
@endphp

@section('content')
<div class="page-wrap section-stack blog-detail-page">
    <section class="hero-panel">
        <div class="hero-copy">
            <span class="eyebrow">{{ $article['category'] }}</span>
            <h1>{{ $article['title'] }}</h1>
            <p>{{ $article['summary'] }}</p>
            <div class="chip-row mt-4">
                <span><i class="fas fa-school"></i>{{ __('blog.detail.school_badge') }}</span>
                <span><i class="fas fa-calendar-days"></i>{{ $article['date'] }}</span>
                <span><i class="fas fa-clock"></i>{{ $article['reading_time'] }}</span>
            </div>
        </div>
    </section>

    <section class="split-grid blog-detail-layout">
        <article class="surface-card blog-detail-card">
            <div class="blog-school-hero mb-4">
                <img src="{{ $article['image_url'] }}" alt="{{ $article['title'] }}" class="blog-school-hero__img" loading="eager" decoding="async" fetchpriority="high" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='{{ asset('images/logothsp-web.png') }}';">
            </div>

            <div class="d-grid gap-4">
                <div>
                    <h2 class="section-title fs-4 mb-2">{{ __('blog.detail.story_title') }}</h2>
                    <p class="mb-0 text-muted">{{ $article['summary'] }}</p>
                </div>

                <div>
                    <h2 class="section-title fs-4 mb-2">{{ __('blog.detail.impact_title') }}</h2>
                    <p class="mb-0 text-muted">{{ $article['excerpt'] }}</p>
                </div>

                <div>
                    <h2 class="section-title fs-4 mb-3">{{ __('blog.detail.focus_points_title') }}</h2>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($article['highlights'] as $item)
                            <div class="soft-pill"><i class="fas fa-check"></i>{{ $item }}</div>
                        @endforeach
                    </div>
                </div>
            </div>
        </article>

        <aside class="d-grid gap-3 blog-detail-aside">
            <div class="surface-card blog-detail-side-card">
                <h2 class="section-title fs-5 mb-3">{{ __('blog.detail.school_info') }}</h2>
                <div class="d-grid gap-2">
                    <div class="soft-pill"><i class="fas fa-building-columns"></i>{{ __('blog.detail.school_managed_by') }}</div>
                    <div class="soft-pill"><i class="fas fa-location-dot"></i>{{ __('blog.detail.school_address') }}</div>
                    <div class="soft-pill"><i class="fas fa-users"></i>{{ __('blog.detail.school_environment') }}</div>
                </div>
                <a href="{{ $article['source_url'] }}" class="blog-source-link mt-3" target="_blank" rel="noopener">
                    <i class="fas fa-up-right-from-square"></i>{{ __('blog.detail.official_source') }}
                </a>
            </div>
        </aside>
    </section>

    <section class="surface-card">
        <div class="section-head">
            <div>
                <h2 class="section-title fs-4">{{ __('blog.detail.related_title') }}</h2>
                <p class="text-muted">{{ __('blog.detail.related_description') }}</p>
            </div>
        </div>
        <div class="card-grid">
            @foreach($relatedPosts as $item)
                <a href="{{ route('blog.show', $item['id']) }}" class="text-decoration-none">
                    <article class="feature-card h-100">
                        <div class="blog-school-thumb">
                            <img src="{{ $item['image_url'] }}" alt="{{ $item['title'] }}" class="blog-school-thumb__img" loading="lazy" decoding="async" fetchpriority="low" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='{{ asset('images/logothsp-web.png') }}';">
                        </div>
                        <span class="soft-pill mt-3">{{ $item['category'] }}</span>
                        <h3 class="mt-3">{{ $item['title'] }}</h3>
                    </article>
                </a>
            @endforeach
        </div>
    </section>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/blog-detail-page.css') }}?v=1">
@endpush
