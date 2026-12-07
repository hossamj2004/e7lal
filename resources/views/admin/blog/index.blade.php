@extends('layouts.dashboard')

@section('title', 'إدارة المدونة - E7lal.com')
@section('page-title', 'إدارة المدونة')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold">مقالات المدونة</h3>
    <a href="{{ route('admin.blog.create') }}" class="btn btn-primary-custom">
        <i class="bi bi-plus-circle me-2"></i>مقال جديد
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="table-card">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>العنوان</th>
                    <th>الحالة</th>
                    <th>تاريخ النشر</th>
                    <th>آخر تحديث</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                @forelse($posts as $post)
                    <tr>
                        <td>
                            <strong>{{ $post->title }}</strong><br>
                            <small class="text-muted">/blog/{{ $post->slug }}</small>
                        </td>
                        <td>
                            @if($post->status === 'published')
                                <span class="badge bg-success">منشور</span>
                            @else
                                <span class="badge bg-secondary">مسودة</span>
                            @endif
                        </td>
                        <td>{{ $post->published_at?->format('Y-m-d') ?? '-' }}</td>
                        <td>{{ $post->updated_at->format('Y-m-d') }}</td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                @if($post->isPublished())
                                    <a href="{{ route('blog.show', $post->slug) }}" 
                                       class="btn btn-outline-primary" 
                                       target="_blank" 
                                       title="معاينة">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                @endif
                                <a href="{{ route('admin.blog.edit', $post) }}" 
                                   class="btn btn-outline-secondary"
                                   title="تعديل">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('admin.blog.destroy', $post) }}" 
                                      method="POST" 
                                      class="d-inline"
                                      onsubmit="return confirm('هل أنت متأكد من الحذف؟')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger" title="حذف">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            لا توجد مقالات حالياً
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">
        {{ $posts->links() }}
    </div>
</div>
@endsection
