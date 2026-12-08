@extends('layouts.app')

@section('title', $post->meta_title ?? $post->title)

@php
    $blogPosting = [
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => $post->title,
        'datePublished' => $post->published_at?->toIso8601String(),
        'dateModified' => $post->updated_at->toIso8601String(),
        'author' => [
            '@type' => 'Organization',
            'name' => 'E7lal.com'
        ],
        'publisher' => [
            '@type' => 'Organization',
            'name' => 'E7lal.com',
            'logo' => [
                '@type' => 'ImageObject',
                'url' => asset('imgs/logo.png')
            ]
        ],
        'mainEntityOfPage' => [
            '@type' => 'WebPage',
            '@id' => route('blog.show', $post->slug)
        ]
    ];
    
    if ($post->cover_image) {
        $blogPosting['image'] = $post->cover_image;
    }
    
    $breadcrumbList = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => 'الرئيسية',
                'item' => route('home')
            ],
            [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => 'المدونة',
                'item' => route('blog.index')
            ],
            [
                '@type' => 'ListItem',
                'position' => 3,
                'name' => $post->title,
                'item' => route('blog.show', $post->slug)
            ]
        ]
    ];
@endphp

@push('meta')
    <meta name="description" content="{{ $post->meta_description ?? $post->excerpt }}">
    <link rel="canonical" href="{{ route('blog.show', $post->slug) }}">
    
    <meta property="og:title" content="{{ $post->meta_title ?? $post->title }}">
    <meta property="og:description" content="{{ $post->meta_description ?? $post->excerpt }}">
    <meta property="og:type" content="article">
    <meta property="og:url" content="{{ route('blog.show', $post->slug) }}">
    @if($post->cover_image)
    <meta property="og:image" content="{{ $post->cover_image }}">
    @else
    <meta property="og:image" content="https://www.e7lal.com/imgs/logo.png">
    @endif
    <meta property="og:locale" content="ar_EG">
    <meta property="og:site_name" content="E7lal.com">
    
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $post->meta_title ?? $post->title }}">
    <meta name="twitter:description" content="{{ $post->meta_description ?? $post->excerpt }}">
    @if($post->cover_image)
    <meta name="twitter:image" content="{{ $post->cover_image }}">
    @else
    <meta name="twitter:image" content="https://www.e7lal.com/imgs/logo.png">
    @endif
    
    <script type="application/ld+json">
        @json($blogPosting)
    </script>

    <script type="application/ld+json">
        @json($breadcrumbList)
    </script>
@endpush

@section('content')
<section class="page-header" style="padding-bottom: 30px;">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">الرئيسية</a></li>
                <li class="breadcrumb-item"><a href="{{ route('blog.index') }}">المدونة</a></li>
                <li class="breadcrumb-item active">{{ $post->title }}</li>
            </ol>
        </nav>
        
        <h1 class="mb-3">{{ $post->title }}</h1>
        
        <div class="d-flex align-items-center gap-3 text-white-50">
            <span><i class="bi bi-calendar3 me-1"></i>{{ $post->formatted_date }}</span>
            <span><i class="bi bi-clock me-1"></i>{{ $post->reading_time }} دقيقة قراءة</span>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <article class="custom-card">
                    @if($post->cover_image)
                    <img src="{{ $post->cover_image }}" 
                         alt="{{ $post->title }}"
                         class="img-fluid rounded mb-4 w-100"
                         style="max-height: 500px; object-fit: cover;">
                    @endif

                    <div class="post-content mb-5" style="line-height: 1.8; font-size: 1.1rem;">
                        {!! $post->html_body !!}
                    </div>

                    <div class="bg-light p-4 rounded mb-4" style="border-right: 4px solid var(--primary-color);">
                        <h5 class="fw-bold mb-3"><i class="bi bi-arrow-left-right text-primary me-2"></i>جاهز تبدل عربيتك؟</h5>
                        <p class="mb-3">احنا في E7lal.com بنساعدك تبدل عربيتك القديمة بأحدث وأحسن بأسعار عادلة وشفافة</p>
                        <div class="d-flex gap-2 flex-wrap">
                            <a href="{{ route('home') }}#swap-form" class="btn btn-primary-custom">
                                <i class="bi bi-arrow-left-right me-2"></i>قدم طلب تبديل
                            </a>
                            <a href="{{ route('cars') }}" class="btn btn-accent">
                                <i class="bi bi-car-front me-2"></i>شاهد السيارات المتاحة
                            </a>
                        </div>
                    </div>

                    @if($relatedCars && count($relatedCars) > 0)
                    <div class="border-top pt-4">
                        <h5 class="fw-bold mb-4">سيارات متاحة للتبديل</h5>
                        <div class="row g-3">
                            @foreach($relatedCars as $car)
                            <div class="col-md-4">
                                <div class="card h-100 border-0 shadow-sm" style="border-radius: 15px; overflow: hidden;">
                                    @if($car->hasImages())
                                    <img src="{{ $car->getFirstImage() }}" 
                                         alt="{{ $car->full_name }}"
                                         class="card-img-top"
                                         style="height: 150px; object-fit: cover;">
                                    @endif
                                    <div class="card-body">
                                        <h6 class="mb-2">{{ $car->full_name }}</h6>
                                        <p class="text-primary fw-bold mb-2">{{ $car->formatted_price }}</p>
                                        <a href="{{ route('cars.show', $car) }}" class="btn btn-sm btn-outline-primary w-100">
                                            عرض التفاصيل
                                        </a>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </article>

                @if($recentPosts && count($recentPosts) > 0)
                <div class="mt-5">
                    <h4 class="fw-bold mb-4">مقالات ذات صلة</h4>
                    <div class="row g-4">
                        @foreach($recentPosts as $relatedPost)
                        <div class="col-md-4">
                            <article class="custom-card h-100">
                                @if($relatedPost->cover_image)
                                <img src="{{ $relatedPost->cover_image }}" 
                                     alt="{{ $relatedPost->title }}"
                                     class="img-fluid rounded mb-3"
                                     style="width: 100%; height: 150px; object-fit: cover;">
                                @endif
                                <h6 class="mb-2">
                                    <a href="{{ route('blog.show', $relatedPost->slug) }}" class="text-decoration-none text-dark">
                                        {{ $relatedPost->title }}
                                    </a>
                                </h6>
                                <small class="text-muted">{{ $relatedPost->formatted_date }}</small>
                            </article>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
