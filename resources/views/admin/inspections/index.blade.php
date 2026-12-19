@extends('layouts.dashboard')

@section('title', 'كشف السيارات - E7lal.com')
@section('page-title', 'كشوفات السيارات المحفوظة')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <p class="text-muted mb-0">ارجع لأي كشف سابق، دور بالاسم أو رقم التليفون</p>
    <a href="{{ route('admin.inspections.create') }}" class="btn btn-primary-custom">
        <i class="bi bi-plus-circle me-2"></i>كشف جديد
    </a>
</div>

<div class="table-card mb-4">
    <form method="GET" action="{{ route('admin.inspections.index') }}" class="row g-2 align-items-end">
        <div class="col-md-8">
            <label class="form-label fw-semibold">بحث</label>
            <input type="search" name="q" value="{{ $search }}" class="form-control"
                   placeholder="اسم العربية أو رقم التليفون...">
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary-custom flex-grow-1">
                <i class="bi bi-search me-1"></i>بحث
            </button>
            @if($search !== '')
                <a href="{{ route('admin.inspections.index') }}" class="btn btn-outline-secondary">مسح</a>
            @endif
        </div>
    </form>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>#</th>
                    <th>العربية</th>
                    <th>التليفون</th>
                    <th>التاريخ</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                @forelse($inspections as $inspection)
                    <tr>
                        <td>{{ $inspection->id }}</td>
                        <td class="fw-semibold">{{ $inspection->car_name }}</td>
                        <td dir="ltr">{{ $inspection->owner_phone }}</td>
                        <td>{{ $inspection->created_at->format('Y-m-d H:i') }}</td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                <a href="{{ route('admin.inspections.show', $inspection) }}" class="btn btn-sm btn-outline-primary" title="عرض">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="{{ route('admin.inspections.edit', $inspection) }}" class="btn btn-sm btn-outline-secondary" title="تعديل">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="{{ $inspection->share_url }}" class="btn btn-sm btn-outline-success" target="_blank" title="رابط المشاركة">
                                    <i class="bi bi-share"></i>
                                </a>
                                <form action="{{ route('admin.inspections.destroy', $inspection) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('متأكد إنك عايز تحذف الكشف ده؟')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="حذف">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-5">
                            مفيش كشوفات محفوظة
                            @if($search !== '')
                                مطابقة للبحث
                            @endif
                            .
                            <a href="{{ route('admin.inspections.create') }}">اعمل كشف جديد</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $inspections->links() }}
</div>
@endsection
