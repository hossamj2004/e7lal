<?php

namespace App\Http\Controllers;

use App\Models\CarInspection;

class CarInspectionShareController extends Controller
{
    public function show(string $token)
    {
        $inspection = CarInspection::where('share_token', $token)->firstOrFail();

        return view('inspections.share', compact('inspection'));
    }
}
