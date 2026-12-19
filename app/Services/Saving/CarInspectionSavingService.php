<?php

namespace App\Services\Saving;

use App\Models\CarInspection;
use App\Services\BaseSavingService;

class CarInspectionSavingService extends BaseSavingService
{
    public string $modelName = CarInspection::class;

    public function prepareArray($params)
    {
        $bodyPaint = [];
        foreach (array_keys(CarInspection::allBodyParts()) as $part) {
            $bodyPaint[$part] = $params['body_paint'][$part] ?? null;
        }

        $mechanical = [];
        foreach (array_keys(CarInspection::MECHANICAL_ITEMS) as $item) {
            $mechanical[$item] = [
                'status' => $params['mechanical'][$item]['status'] ?? null,
                'note' => isset($params['mechanical'][$item]['note'])
                    ? trim((string) $params['mechanical'][$item]['note'])
                    : null,
            ];
        }

        $params['body_paint'] = $bodyPaint;
        $params['mechanical'] = $mechanical;
        $params['car_name'] = trim((string) ($params['car_name'] ?? ''));
        $params['owner_phone'] = trim((string) ($params['owner_phone'] ?? ''));
        $params['general_notes'] = isset($params['general_notes'])
            ? trim((string) $params['general_notes'])
            : null;

        if ($params['general_notes'] === '') {
            $params['general_notes'] = null;
        }

        return $params;
    }

    public function validate($params)
    {
        if (empty($params['car_name'])) {
            throw new \Exception('اسم العربية مطلوب');
        }

        if (empty($params['owner_phone'])) {
            throw new \Exception('رقم التليفون مطلوب');
        }

        $exteriorValues = array_keys(CarInspection::EXTERIOR_PAINT_OPTIONS);
        foreach (array_keys(CarInspection::EXTERIOR_PARTS) as $part) {
            if (!in_array($params['body_paint'][$part] ?? null, $exteriorValues, true)) {
                throw new \Exception('اختار حالة الدهان لكل جزء من الخوارج');
            }
        }

        $interiorValues = array_keys(CarInspection::INTERIOR_PAINT_OPTIONS);
        foreach (array_keys(CarInspection::INTERIOR_PARTS) as $part) {
            if (!in_array($params['body_paint'][$part] ?? null, $interiorValues, true)) {
                throw new \Exception('اختار حالة الدهان لكل جزء من الدواخل');
            }
        }

        $statusValues = array_keys(CarInspection::MECHANICAL_STATUSES);
        foreach (array_keys(CarInspection::MECHANICAL_ITEMS) as $item) {
            if (!in_array($params['mechanical'][$item]['status'] ?? null, $statusValues, true)) {
                throw new \Exception('اختار حالة الميكانيكا لكل بند');
            }
        }
    }
}
