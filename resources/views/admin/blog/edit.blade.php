@extends('layouts.dashboard')

@section('title', 'تعديل مقال - E7lal.com')
@section('page-title', 'تعديل مقال')

@section('content')
<div class="mb-4">
    <a href="{{ route('admin.blog.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-right me-2"></i>رجوع
    </a>
</div>

<div class="table-card">
    <form action="{{ route('admin.blog.update', $post) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="mb-3">
            <label class="form-label fw-bold">العنوان *</label>
            <input type="text" 
                   name="title" 
                   class="form-control @error('title') is-invalid @enderror" 
                   value="{{ old('title', $post->title) }}" 
                   required>
            @error('title')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label class="form-label fw-bold">الرابط (Slug)</label>
            <input type="text" 
                   name="slug" 
                   class="form-control @error('slug') is-invalid @enderror" 
                   value="{{ old('slug', $post->slug) }}">
            @error('slug')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label class="form-label fw-bold">المقتطف</label>
            <textarea name="excerpt" 
                      class="form-control @error('excerpt') is-invalid @enderror" 
                      rows="2">{{ old('excerpt', $post->excerpt) }}</textarea>
            @error('excerpt')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label class="form-label fw-bold">المحتوى *</label>
            <textarea name="body" 
                      class="form-control @error('body') is-invalid @enderror" 
                      rows="15" 
                      required>{{ old('body', $post->body) }}</textarea>
            @error('body')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label class="form-label fw-bold">رابط صورة الغلاف</label>
            <input type="url" 
                   name="cover_image" 
                   class="form-control @error('cover_image') is-invalid @enderror" 
                   value="{{ old('cover_image', $post->cover_image) }}">
            @error('cover_image')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label class="form-label fw-bold">عنوان SEO (Meta Title)</label>
            <input type="text" 
                   name="meta_title" 
                   class="form-control @error('meta_title') is-invalid @enderror" 
                   value="{{ old('meta_title', $post->meta_title) }}">
            @error('meta_title')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label class="form-label fw-bold">وصف SEO (Meta Description)</label>
            <textarea name="meta_description" 
                      class="form-control @error('meta_description') is-invalid @enderror" 
                      rows="2">{{ old('meta_description', $post->meta_description) }}</textarea>
            @error('meta_description')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="row mb-3">
            <div class="col-md-6">
                <label class="form-label fw-bold">الحالة *</label>
                <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                    <option value="draft" {{ old('status', $post->status) === 'draft' ? 'selected' : '' }}>مسودة</option>
                    <option value="published" {{ old('status', $post->status) === 'published' ? 'selected' : '' }}>منشور</option>
                </select>
                @error('status')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-bold">تاريخ النشر</label>
                <input type="datetime-local" 
                       name="published_at" 
                       class="form-control @error('published_at') is-invalid @enderror" 
                       value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}">
                @error('published_at')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary-custom">
                <i class="bi bi-check-circle me-2"></i>حفظ التغييرات
            </button>
            <a href="{{ route('admin.blog.index') }}" class="btn btn-outline-secondary">
                إلغاء
            </a>
        </div>
    </form>
</div>
@endsection
