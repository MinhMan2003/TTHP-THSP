@extends('layouts.app')

@section('title', __('blog.meta_title'))

@php
    $posts = trans('blog.articles');
@endphp

@section('content')
<div class="page-wrap section-stack blog-index-page">
    <section class="hero-panel">
        <div class="hero-grid">
            <div class="hero-copy">
                <span class="eyebrow">{{ __('blog.index.hero.eyebrow') }}</span>
                <h1>{{ __('blog.index.hero.title') }}</h1>
                <p>{{ __('blog.index.hero.description') }}</p>
            </div>
            <div class="hero-card">
                <h2 class="section-title fs-4 mb-3">{{ __('blog.index.hero.highlights_title') }}</h2>
                <div class="d-grid gap-2">
                    @foreach(trans('blog.index.hero.highlights') as $item)
                        <div class="soft-pill"><i class="fas fa-check"></i>{{ $item }}</div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section>
        <div class="section-head">
            <div>
                <h2 class="section-title">{{ __('blog.index.section.title') }}</h2>
                <p class="text-muted">{{ __('blog.index.section.description') }}</p>
            </div>
        </div>

        <div class="card-grid">
            @foreach($posts as $postId => $post)
                <article class="feature-card h-100 blog-story-card">
                    <div class="blog-school-thumb">
                        <img src="{{ $post['image_url'] }}" alt="{{ $post['title'] }}" class="blog-school-thumb__img" loading="lazy" decoding="async" fetchpriority="low" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='{{ asset('images/logothsp-web.png') }}';">
                    </div>
                    <div class="blog-story-card__meta">
                        <span class="soft-pill">{{ $post['category'] }}</span>
                        <span class="soft-pill"><i class="fas fa-eye"></i>{{ number_format((int) $post['views']) }}</span>
                    </div>
                    <h3>{{ $post['title'] }}</h3>
                    <p class="blog-story-card__excerpt">{{ $post['excerpt'] }}</p>
                    <div class="blog-story-card__footer">
                        <span class="blog-story-card__reading"><i class="fas fa-clock"></i> {{ $post['reading_time'] }}</span>
                        <a href="{{ route('blog.show', $postId) }}" class="blog-source-link blog-source-link--action">
                            <i class="fas fa-arrow-right"></i>{{ __('blog.index.read_article') }}
                        </a>
                    </div>
                    <div class="blog-story-card__actions">
                        <a href="{{ $post['source_url'] }}" class="blog-source-link blog-source-link--muted" target="_blank" rel="noopener">
                            <i class="fas fa-up-right-from-square"></i>{{ __('blog.index.official_source') }}
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/blog-index-page.css') }}?v=1">
@endpush
