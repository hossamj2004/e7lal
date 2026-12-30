@extends('layouts.swap-crm')

@section('title', $lead->client_name . ' — CRM البدل')

@section('header_actions')
    <a href="{{ route('swap-crm.index') }}" class="btn btn-crm-ghost btn-sm">
        <i class="bi bi-arrow-right"></i> اللوحة
    </a>
    <button type="button" class="btn btn-crm-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addLeadModal">
        <i class="bi bi-plus-lg"></i> إضافة ليد
    </button>
@endsection

@section('content')
    @php($resolved = $lead->resolvedAction())
    <div class="d-flex flex-wrap justify-content-between gap-2 align-items-start mb-3">
        <div style="min-width:0">
            <h1 class="h3 fw-bold mb-1">{{ $lead->client_name }}</h1>
            <div class="meta-line">
                {{ $lead->phone }} · {{ $lead->source_label }} · {{ $lead->stage_label }}
            </div>
            <div class="action-row mt-2">
                @include('swap-crm.partials.lead-action-badges', ['lead' => $lead, 'resolved' => $resolved, 'size' => 'lg'])
                @if(($resolved['source'] ?? '') === 'manual')
                    <span class="badge text-bg-light border">يدوي</span>
                @else
                    <span class="badge text-bg-light border">تلقائي</span>
                @endif
            </div>
            <div class="meta-line" style="overflow-wrap:anywhere">
                <i class="bi bi-geo-alt"></i>
                مكان العميل: <strong>{{ $lead->city ?: 'غير معروف' }}</strong>
                @if(filled($lead->location_details))
                    · <span style="white-space:pre-line">{{ $lead->location_details }}</span>
                @endif
                @if(filled($lead->city) || filled($lead->location_details))
                    · <a href="{{ $lead->locationMapUrl() }}" target="_blank" rel="noopener noreferrer">عرض على الخريطة</a>
                @endif
            </div>
        </div>
        <div class="quick-row">
            @if($lead->tel_url)
                <a class="btn btn-outline-primary" href="{{ $lead->tel_url }}">
                    <i class="bi bi-telephone"></i> اتصال
                </a>
            @endif
            @if($lead->whatsapp_url)
                <a class="btn btn-success" href="{{ $lead->whatsapp_url }}" target="_blank" rel="noopener">
                    <i class="bi bi-whatsapp"></i> واتساب
                </a>
            @endif
            @if($resolved['is_human'] ?? false)
                <form method="post" action="{{ route('swap-crm.leads.next-action.complete', $lead) }}">
                    @csrf
                    <button type="submit" class="btn btn-crm-done">
                        <i class="bi bi-check2"></i> تم الإجراء
                    </button>
                </form>
            @endif
            @if($lead->source_url)
                <a class="btn btn-outline-secondary" href="{{ $lead->source_url }}" target="_blank" rel="noopener">
                    <i class="bi bi-link-45deg"></i> الإعلان
                </a>
            @endif
        </div>
    </div>

    <div class="panel next-action-panel">
        <h2>الإجراء المطلوب</h2>
        <p class="next-action-hero">{{ $resolved['label'] }}</p>
        <div class="meta-line mb-3">
            الأولوية: <strong>{{ $resolved['priority_label'] }}</strong>
            @if(!empty($resolved['due_at']))
                · معاد:
                {{ \Illuminate\Support\Carbon::parse($resolved['due_at'])->timezone('Africa/Cairo')->format('Y-m-d H:i') }}
            @endif
        </div>

        <form method="post" action="{{ route('swap-crm.leads.next-action.update', $lead) }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-4">
                <label class="form-label" for="next_action_override">تعديل الإجراء (يدوي)</label>
                <select name="next_action_override" id="next_action_override" class="form-select">
                    <option value="">— تلقائي حسب المرحلة والمحادثة —</option>
                    @foreach(\App\Support\SwapLeadActionResolver::ACTIONS as $key => $label)
                        <option value="{{ $key }}" @selected(old('next_action_override', $lead->next_action_override) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="priority_override">تعديل الأولوية</label>
                <select name="priority_override" id="priority_override" class="form-select">
                    <option value="">— تلقائي —</option>
                    @foreach(\App\Support\SwapLeadActionResolver::PRIORITIES as $key => $label)
                        <option value="{{ $key }}" @selected(old('priority_override', $lead->priority_override) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="next_action_due_at">ميعاد الإجراء</label>
                <input type="datetime-local" name="next_action_due_at" id="next_action_due_at" class="form-control"
                       value="{{ old('next_action_due_at', optional($lead->next_action_due_at)->format('Y-m-d\\TH:i')) }}">
            </div>
            <div class="col-md-2 d-grid gap-2">
                <button type="submit" class="btn btn-crm-primary">حفظ</button>
            </div>
        </form>

        <form method="post" action="{{ route('swap-crm.leads.next-action.update', $lead) }}" class="mt-2">
            @csrf
            <input type="hidden" name="clear_overrides" value="1">
            <button type="submit" class="btn btn-sm btn-link">ارجع للتلقائي</button>
        </form>

        @if($resolved['is_human'] ?? false)
            <hr>
            <form method="post" action="{{ route('swap-crm.leads.next-action.complete', $lead) }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-5">
                    <label class="form-label" for="complete_next_action">بعد ما تخلّص — الإجراء التالي</label>
                    <select name="next_action" id="complete_next_action" class="form-select">
                        <option value="">مستني رد العميل (افتراضي)</option>
                        @foreach(\App\Support\SwapLeadActionResolver::suggestedFollowUps($resolved['action']) as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="complete_note">ملاحظة (اختياري)</label>
                    <input type="text" name="note" id="complete_note" class="form-control" maxlength="2000" placeholder="اتكلمنا واتفقنا على…">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-crm-done w-100">
                        <i class="bi bi-check2"></i> تم
                    </button>
                </div>
            </form>
        @endif
    </div>

    <div class="panel">
        <h2>تغيير المرحلة بسرعة</h2>
        <form method="post" action="{{ route('swap-crm.leads.stage', $lead) }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-4">
                <label class="form-label">المرحلة</label>
                <select name="stage" class="form-select" required>
                    @foreach(\App\Models\SwapLead::STAGES as $key => $label)
                        <option value="{{ $key }}" @selected($lead->stage === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">ملاحظة الانتقال</label>
                <input type="text" name="note" class="form-control" placeholder="اختياري">
            </div>
            <div class="col-md-3">
                <label class="form-label">سبب الإغلاق</label>
                <input type="text" name="closed_reason" class="form-control" value="{{ $lead->closed_reason }}" placeholder="عند الإغلاق">
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-crm-primary w-100">حفظ</button>
            </div>
        </form>
        <div class="quick-row mt-3">
            @foreach(\App\Models\SwapLead::STAGES as $key => $label)
                <form method="post" action="{{ route('swap-crm.leads.stage', $lead) }}">
                    @csrf
                    <input type="hidden" name="stage" value="{{ $key }}">
                    <button type="submit" class="btn btn-sm {{ $lead->stage === $key ? 'btn-primary' : 'btn-outline-secondary' }}">
                        {{ $label }}
                    </button>
                </form>
            @endforeach
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="panel">
                <h2>بيانات الليد</h2>
                <form method="post" action="{{ route('swap-crm.leads.update', $lead) }}">
                    @csrf
                    @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">اسم العميل</label>
                            <input type="text" name="client_name" class="form-control" required value="{{ old('client_name', $lead->client_name) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">رقم الهاتف</label>
                            <input type="text" name="phone" class="form-control" required value="{{ old('phone', $lead->phone) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">المصدر</label>
                            <select name="source" class="form-select" required>
                                @foreach(\App\Models\SwapLead::SOURCES as $key => $label)
                                    <option value="{{ $key }}" @selected(old('source', $lead->source) === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">لينك المصدر</label>
                            <input type="url" name="source_url" class="form-control" value="{{ old('source_url', $lead->source_url) }}">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">عربية العميل</label>
                            <input type="text" name="car_title" class="form-control" required value="{{ old('car_title', $lead->car_title) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">السعر</label>
                            <input type="number" name="asking_price" class="form-control" min="0" step="1" value="{{ old('asking_price', $lead->asking_price) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">مواصفات / حالة</label>
                            <textarea name="car_specs" class="form-control" rows="2">{{ old('car_specs', $lead->car_specs) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">نوع البدل</label>
                            <select name="swap_type" class="form-select" required>
                                @foreach(\App\Models\SwapLead::SWAP_TYPES as $key => $label)
                                    <option value="{{ $key }}" @selected(old('swap_type', $lead->swap_type) === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">عربية من المخزون</label>
                            <select name="target_car_id" class="form-select">
                                <option value="">— لا يوجد —</option>
                                @foreach($cars as $car)
                                    <option value="{{ $car->id }}" @selected(old('target_car_id', $lead->target_car_id) == $car->id)>
                                        {{ $car->full_name }} — {{ $car->formatted_price }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">العربية المطلوبة</label>
                            <input type="text" name="wanted_car" class="form-control" value="{{ old('wanted_car', $lead->wanted_car) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="edit-lead-city">مدينة / منطقة العميل</label>
                            <input type="text" id="edit-lead-city" name="city" class="form-control" maxlength="255"
                                   list="edit-lead-city-options" placeholder="مثال: العاشر من رمضان، بلبيس، الشروق"
                                   value="{{ old('city', $lead->city) }}">
                            <datalist id="edit-lead-city-options">
                                @foreach(\App\Support\LeadLocationExtractor::cities() as $cityOption)
                                    <option value="{{ $cityOption }}"></option>
                                @endforeach
                            </datalist>
                            @error('city') <div class="text-danger small">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="edit-lead-location-details">المكان بالتفصيل / لينك خرائط جوجل</label>
                            <textarea id="edit-lead-location-details" name="location_details" class="form-control" rows="2"
                                      maxlength="2000" placeholder="العنوان، علامة مميزة، أو لينك Google Maps">{{ old('location_details', $lead->location_details) }}</textarea>
                            @error('location_details') <div class="text-danger small">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">موعد المعاينة</label>
                            <input type="datetime-local" name="meeting_at" class="form-control"
                                   value="{{ old('meeting_at', optional($lead->meeting_at)->format('Y-m-d\\TH:i')) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">مكان المعاينة</label>
                            <input type="text" name="meeting_location" class="form-control" value="{{ old('meeting_location', $lead->meeting_location) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">ملاحظات</label>
                            <textarea name="notes" class="form-control" rows="2">{{ old('notes', $lead->notes) }}</textarea>
                        </div>
                        @if($lead->closed_reason)
                            <div class="col-12">
                                <label class="form-label">سبب الإغلاق</label>
                                <input type="text" name="closed_reason" class="form-control" value="{{ old('closed_reason', $lead->closed_reason) }}">
                            </div>
                        @else
                            <input type="hidden" name="closed_reason" value="">
                        @endif
                        <div class="col-12">
                            <button type="submit" class="btn btn-crm-primary">حفظ التعديلات</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="panel">
                <h2>المحادثة</h2>
                <div class="chat-thread mb-3">
                    @forelse($lead->messages as $message)
                        @php($chatDir = $message->normalized_direction)
                        <div class="chat-row chat-row--{{ $chatDir }}">
                            <div class="chat-bubble chat-bubble--{{ $chatDir }}">
                                <div class="chat-body">{{ $message->body }}</div>
                                <div class="chat-meta">
                                    <span class="chat-meta-who">
                                        <span class="chat-meta-role">{{ $message->direction_label }}</span>
                                        @if(filled($message->sender_label) && $message->sender_label !== $message->direction_label)
                                            <span class="chat-meta-sep">·</span>
                                            <span class="chat-meta-sender">{{ $message->sender_label }}</span>
                                        @endif
                                        @if($message->from_paste)
                                            <span class="chat-meta-sep">·</span>
                                            <span class="chat-meta-paste">لصق</span>
                                        @endif
                                    </span>
                                    @if($message->formatted_sent_at)
                                        <time class="chat-meta-time" datetime="{{ optional($message->sent_at)->toIso8601String() }}">{{ $message->formatted_sent_at }}</time>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-muted text-center py-3">مفيش رسائل لسه</div>
                    @endforelse
                </div>

                <form method="post" action="{{ route('swap-crm.leads.messages.store', $lead) }}" class="row g-2 mb-3">
                    @csrf
                    <div class="col-md-3">
                        <select name="direction" class="form-select" required>
                            @foreach(\App\Models\SwapLeadMessage::DIRECTIONS as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-9">
                        <textarea name="body" class="form-control" rows="2" required placeholder="اكتب رسالة..."></textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-sm btn-outline-primary">إضافة رسالة</button>
                    </div>
                </form>

                <form method="post" action="{{ route('swap-crm.leads.chat-paste', $lead) }}">
                    @csrf
                    <label class="form-label">لصق محادثة واتساب كاملة</label>
                    <textarea name="transcript" class="form-control" rows="5" required placeholder="الصق تصدير واتساب أو أي محادثة هنا..."></textarea>
                    <button type="submit" class="btn btn-sm btn-crm-primary mt-2">حفظ المحادثة</button>
                </form>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="panel">
                <h2>المتابعات</h2>
                @forelse($lead->followUps as $followUp)
                    <div class="follow-up-item {{ $followUp->status_class }}">
                        <div class="d-flex justify-content-between gap-2 align-items-start">
                            <div style="min-width:0">
                                <strong>{{ $followUp->due_at->format('Y-m-d H:i') }}</strong>
                                @if($followUp->isOverdue()) <span class="badge text-bg-danger">متأخر</span> @endif
                                @if($followUp->isDueToday()) <span class="badge text-bg-warning">اليوم</span> @endif
                                @if($followUp->isCompleted()) <span class="badge text-bg-success">تم</span> @endif
                                <div class="meta-line">{{ $followUp->note ?: '—' }}</div>
                            </div>
                            @unless($followUp->isCompleted())
                                <form method="post" action="{{ route('swap-crm.follow-ups.complete', $followUp) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-success" type="submit">تم</button>
                                </form>
                            @endunless
                        </div>
                    </div>
                @empty
                    <div class="text-muted mb-2">مفيش متابعات</div>
                @endforelse

                <form method="post" action="{{ route('swap-crm.leads.follow-ups.store', $lead) }}" class="row g-2 mt-2">
                    @csrf
                    <div class="col-md-6">
                        <input type="datetime-local" name="due_at" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <input type="text" name="note" class="form-control" placeholder="ملاحظة المتابعة">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-sm btn-outline-primary">إضافة متابعة</button>
                    </div>
                </form>
            </div>

            <div class="panel">
                <h2>سجل المراحل</h2>
                @forelse($lead->history as $item)
                    <div class="timeline-item">
                        <div class="fw-bold">
                            @if($item->from_stage_label)
                                من {{ $item->from_stage_label }} إلى {{ $item->to_stage_label }}
                            @else
                                {{ $item->to_stage_label }}
                            @endif
                        </div>
                        @if($item->note)
                            <div class="meta-line">{{ $item->note }}</div>
                        @endif
                        <div class="meta-line">{{ $item->created_at->format('Y-m-d H:i') }}</div>
                    </div>
                @empty
                    <div class="text-muted">مفيش سجل بعد</div>
                @endforelse
            </div>

            @if($lead->exchangeRequest)
                <div class="panel">
                    <h2>طلب الموقع</h2>
                    <div class="meta-line">طلب تبديل #{{ $lead->exchange_request_id }}</div>
                    <div class="meta-line">{{ $lead->exchangeRequest->car_model }} · {{ $lead->exchangeRequest->phone }}</div>
                </div>
            @endif
        </div>
    </div>

    @include('swap-crm.partials.add-lead-modal', ['cars' => $cars])
@endsection
