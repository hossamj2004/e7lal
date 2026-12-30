<div class="modal fade" id="addLeadModal" tabindex="-1" aria-labelledby="addLeadModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form method="post" action="{{ route('swap-crm.leads.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="addLeadModalLabel">إضافة ليد بدل</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">اسم العميل</label>
                            <input type="text" name="client_name" class="form-control" required value="{{ old('client_name') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">رقم الهاتف</label>
                            <input type="text" name="phone" class="form-control" required placeholder="01xxxxxxxxx" value="{{ old('phone') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">المصدر</label>
                            <select name="source" class="form-select" required>
                                @foreach(\App\Models\SwapLead::SOURCES as $key => $label)
                                    <option value="{{ $key }}" @selected(old('source', 'manual') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">لينك الإعلان / المصدر</label>
                            <input type="url" name="source_url" class="form-control" value="{{ old('source_url') }}" placeholder="https://...">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">عربية العميل (نوع وموديل)</label>
                            <input type="text" name="car_title" class="form-control" required value="{{ old('car_title') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">السعر المطلوب</label>
                            <input type="number" name="asking_price" class="form-control" min="0" step="1" value="{{ old('asking_price') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">مواصفات / حالة</label>
                            <textarea name="car_specs" class="form-control" rows="2">{{ old('car_specs') }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">نوع البدل</label>
                            <select name="swap_type" class="form-select" id="addSwapType" required>
                                @foreach(\App\Models\SwapLead::SWAP_TYPES as $key => $label)
                                    <option value="{{ $key }}" @selected(old('swap_type', 'my_stock') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6" id="addTargetCarWrap">
                            <label class="form-label">عربية من المخزون</label>
                            <select name="target_car_id" class="form-select">
                                <option value="">— اختياري —</option>
                                @foreach($cars as $car)
                                    <option value="{{ $car->id }}" @selected(old('target_car_id') == $car->id)>
                                        {{ $car->full_name }} — {{ $car->formatted_price }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12" id="addWantedCarWrap">
                            <label class="form-label">العربية المطلوبة (نص)</label>
                            <input type="text" name="wanted_car" class="form-control" value="{{ old('wanted_car') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="add-lead-city">مدينة / منطقة العميل</label>
                            <input type="text" id="add-lead-city" name="city" class="form-control" maxlength="255"
                                   list="add-lead-city-options" placeholder="مثال: العاشر من رمضان، بلبيس، الشروق"
                                   value="{{ old('city', null) }}">
                            <datalist id="add-lead-city-options">
                                @foreach(\App\Support\LeadLocationExtractor::cities() as $cityOption)
                                    <option value="{{ $cityOption }}"></option>
                                @endforeach
                            </datalist>
                            @error('city') <div class="text-danger small">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="add-lead-location-details">المكان بالتفصيل / لينك خرائط جوجل</label>
                            <textarea id="add-lead-location-details" name="location_details" class="form-control" rows="2"
                                      maxlength="2000" placeholder="العنوان، علامة مميزة، أو لينك Google Maps">{{ old('location_details', null) }}</textarea>
                            @error('location_details') <div class="text-danger small">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">موعد المعاينة</label>
                            <input type="datetime-local" name="meeting_at" class="form-control" value="{{ old('meeting_at') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">مكان المعاينة</label>
                            <input type="text" name="meeting_location" class="form-control" value="{{ old('meeting_location') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">ملاحظات</label>
                            <textarea name="notes" class="form-control" rows="2">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-crm-primary">حفظ الليد</button>
                </div>
            </form>
        </div>
    </div>
</div>
