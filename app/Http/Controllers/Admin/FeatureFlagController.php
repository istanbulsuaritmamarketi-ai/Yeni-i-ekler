<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeatureFlag;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FeatureFlagController extends Controller
{
    public function index(): View
    {
        $flags = FeatureFlag::query()
            ->orderBy('sort_order')
            ->get();

        return view('admin.feature-flags.index', compact('flags'));
    }

    public function toggle(FeatureFlag $flag): RedirectResponse
    {
        $flag->update(['is_enabled' => ! $flag->is_enabled]);
        FeatureFlag::clearCache();

        return back()->with('status', "🌸 {$flag->name} özelliği güncellendi.");
    }
}
