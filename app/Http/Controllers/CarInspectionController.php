<?php

namespace App\Http\Controllers;

use App\Models\CarInspection;
use App\Services\Saving\CarInspectionSavingService;
use Illuminate\Http\Request;

class CarInspectionController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->get('q', ''));

        $inspections = CarInspection::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('car_name', 'like', '%' . $search . '%')
                        ->orWhere('owner_phone', 'like', '%' . $search . '%');
                });
            })
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.inspections.index', compact('inspections', 'search'));
    }

    public function create()
    {
        return view('admin.inspections.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validateInspection($request);
        $validated['user_id'] = auth()->id();

        try {
            $inspection = app(CarInspectionSavingService::class)->saveAndCommit($validated);

            return redirect()
                ->route('inspections.show', $inspection)
                ->with('success', 'تم حفظ كشف العربية بنجاح');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    public function show(CarInspection $inspection)
    {
        return view('admin.inspections.show', compact('inspection'));
    }

    public function edit(CarInspection $inspection)
    {
        return view('admin.inspections.edit', compact('inspection'));
    }

    public function update(Request $request, CarInspection $inspection)
    {
        $validated = $this->validateInspection($request);
        $validated['id'] = $inspection->id;
        $validated['user_id'] = $inspection->user_id ?? auth()->id();
        $validated['share_token'] = $inspection->share_token;

        try {
            app(CarInspectionSavingService::class)->saveAndCommit($validated);

            return redirect()
                ->route('inspections.show', $inspection)
                ->with('success', 'تم تحديث كشف العربية بنجاح');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    public function destroy(CarInspection $inspection)
    {
        try {
            $inspection->delete();

            return redirect()
                ->route('inspections.index')
                ->with('success', 'تم حذف كشف العربية');
        } catch (\Exception $e) {
            return back()->with('error', 'مش قادرين نحذف الكشف دلوقتي');
        }
    }

    private function validateInspection(Request $request): array
    {
        $exteriorPaintRule = 'required|in:' . implode(',', array_keys(CarInspection::EXTERIOR_PAINT_OPTIONS));
        $interiorPaintRule = 'required|in:' . implode(',', array_keys(CarInspection::INTERIOR_PAINT_OPTIONS));
        $statusRule = 'required|in:' . implode(',', array_keys(CarInspection::MECHANICAL_STATUSES));

        $rules = [
            'car_name' => 'required|string|max:150',
            'owner_phone' => 'required|string|max:30',
            'general_notes' => 'nullable|string|max:2000',
            'body_paint' => 'required|array',
            'mechanical' => 'required|array',
        ];

        foreach (array_keys(CarInspection::EXTERIOR_PARTS) as $part) {
            $rules["body_paint.$part"] = $exteriorPaintRule;
        }

        foreach (array_keys(CarInspection::INTERIOR_PARTS) as $part) {
            $rules["body_paint.$part"] = $interiorPaintRule;
        }

        foreach (array_keys(CarInspection::MECHANICAL_ITEMS) as $item) {
            $rules["mechanical.$item.status"] = $statusRule;
            $rules["mechanical.$item.note"] = 'nullable|string|max:255';
        }

        return $request->validate($rules, [
            'car_name.required' => 'اكتب اسم العربية ونوعها',
            'owner_phone.required' => 'اكتب رقم تليفون صاحبها',
            'body_paint.*.required' => 'اختار حالة الدهان لكل جزء',
            'body_paint.*.in' => 'اختيار الدهان مش صحيح',
            'mechanical.*.status.required' => 'اختار حالة الميكانيكا لكل بند',
            'mechanical.*.status.in' => 'اختيار الميكانيكا مش صحيح',
        ]);
    }
}
