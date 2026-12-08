<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Delivery;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SettingsController extends Controller
{
    public function edit(Delivery $delivery)
    {
        return Inertia::render('Admin/Settings/Index', [
            'weights' => $delivery->classOptions(),
            'rules' => $delivery->rules(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'weights' => 'required|array',
            'weights.*' => 'required|numeric|min:0.01',
            'rules' => 'required|array',
            'rules.tier1_min' => 'required|numeric|min:0',
            'rules.tier1_free_fee_max' => 'required|numeric|min:0',
            'rules.tier1_discount' => 'required|numeric|min:0|max:100',
            'rules.tier2_min' => 'required|numeric|min:0',
            'rules.tier2_free_fee_below' => 'required|numeric|min:0',
            'rules.tier2_discount' => 'required|numeric|min:0|max:100',
        ]);

        foreach (array_keys(Delivery::WEIGHT_CLASSES) as $class) {
            if (isset($data['weights'][$class])) {
                Setting::put('weight_'.$class, $data['weights'][$class]);
            }
        }

        foreach (Delivery::RULE_KEYS as $name => [$key]) {
            Setting::put($key, $data['rules'][$name]);
        }

        return back()->with('success', 'Settings saved');
    }
}
