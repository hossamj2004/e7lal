@if(isset($importableRequests) && $importableRequests->isNotEmpty())
<div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="importModalLabel">استيراد من طلبات التبديل</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">اضغط استيراد لتحويل طلب الموقع لليد في CRM البدل (بدون تكرار بنفس الهاتف).</p>
                <div class="list-group">
                    @foreach($importableRequests as $req)
                        <div class="list-group-item d-flex flex-wrap justify-content-between gap-2 align-items-center">
                            <div style="min-width:0">
                                <div class="fw-bold">{{ $req->car_model }} · {{ $req->phone }}</div>
                                <div class="small text-muted">
                                    {{ $req->location }}
                                    @if($req->car_price) · {{ $req->formatted_price }} @endif
                                    · #{{ $req->id }}
                                </div>
                            </div>
                            <form method="post" action="{{ route('swap-crm.import.exchange-request', $req) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-crm-primary">استيراد</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endif
