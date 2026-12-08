@extends('layouts.app')

@section('title', 'المدونة - E7lal.com')

@push('meta')
    <meta name="description" content="اقرأ أحدث المقالات والنصائح حول شراء وبيع السيارات المستعملة في مصر. دليلك الشامل لتبديل السيارات بأفضل الأسعار والعروض في E7lal.com.">
    <link rel="canonical" href="https://www.e7lal.com/blog">
    
    <meta property="og:title" content="المدونة - E7lal.com">
    <meta property="og:description" content="اقرأ أحدث المقالات والنصائح حول شراء وبيع السيارات المستعملة في مصر. دليلك الشامل لتبديل السيارات بأفضل الأسعار.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://www.e7lal.com/blog">
    <meta property="og:image" content="https://www.e7lal.com/imgs/logo.png">
    <meta property="og:locale" content="ar_EG">
    <meta property="og:site_name" content="E7lal.com">
    
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="المدونة - E7lal.com">
    <meta name="twitter:description" content="اقرأ أحدث المقالات والنصائح حول شراء وبيع السيارات المستعملة في مصر. دليلك الشامل لتبديل السيارات.">
    <meta name="twitter:image" content="https://www.e7lal.com/imgs/logo.png">
@endpush

@section('content')
<section class="page-header">
    <div class="container">
        <h1>مدونة E7lal.com</h1>
        <p>نصائح ومقارنات وأدلة شراء السيارات المستعملة في مصر</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        @if($posts->isEmpty())
            <div class="text-center py-5">
                <i class="bi bi-journal-text display-1 text-muted"></i>
                <p class="text-muted mt-3">لا توجد مقالات منشورة حالياً</p>
            </div>
        @else
            <div class="row g-4">
                @foreach($posts as $post)
                    <div class="col-lg-4 col-md-6">
                        <article class="custom-card h-100">
                            @if($post->cover_image)
                                <a href="{{ route('blog.show', $post->slug) }}">
                                    <img src="{{ $post->cover_image }}" 
                                         alt="{{ $post->title }}"
                                         class="img-fluid rounded mb-3"
                                         style="width: 100%; height: 200px; object-fit: cover;">
                                </a>
                            @endif
                            
                            <div class="mb-3">
                                <small class="text-muted">
                                    <i class="bi bi-calendar3 me-1"></i>{{ $post->formatted_date }}
                                    <span class="mx-2">•</span>
                                    <i class="bi bi-clock me-1"></i>{{ $post->reading_time }} دقيقة قراءة
                                </small>
                            </div>

                            <h3 class="h5 mb-3">
                                <a href="{{ route('blog.show', $post->slug) }}" class="text-decoration-none text-dark">
                                    {{ $post->title }}
                                </a>
                            </h3>

                            @if($post->excerpt)
                                <p class="text-muted mb-3">{{ $post->excerpt }}</p>
                            @endif

                            <a href="{{ route('blog.show', $post->slug) }}" class="btn btn-primary-custom btn-sm">
                                اقرأ المزيد <i class="bi bi-arrow-left me-2"></i>
                            </a>
                        </article>
                    </div>
                @endforeach
            </div>

            <div class="mt-5">
                {{ $posts->links() }}
            </div>
        @endif
    </div>
</section>
@endsection
