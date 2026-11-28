<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryTimeSlot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeliveryTimeSlotController extends Controller
{
    public function index(): View
    {
        $slots = DeliveryTimeSlot::query()
            ->orderBy('sort_order')
            ->orderBy('start_time')
            ->get();

        return view('admin.slots.index', compact('slots'));
    }

    public function create(): View
    {
        return view('admin.slots.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:80'],
            'start_time' => ['required', 'string', 'max:10'],
            'end_time' => ['required', 'string', 'max:10'],
            'extra_fee' => ['nullable', 'numeric', 'min:0'],
            'is_vip' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        DeliveryTimeSlot::create([
            'title' => $validated['title'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'extra_fee' => $validated['extra_fee'] ?? 0.00,
            'is_vip' => $request->boolean('is_vip', false),
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()
            ->route('admin.slots.index')
            ->with('status', '🌸 Yeni teslimat saat dilimi başarıyla eklendi.');
    }

    public function edit(DeliveryTimeSlot $slot): View
    {
        return view('admin.slots.edit', compact('slot'));
    }

    public function update(Request $request, DeliveryTimeSlot $slot): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:80'],
            'start_time' => ['required', 'string', 'max:10'],
            'end_time' => ['required', 'string', 'max:10'],
            'extra_fee' => ['nullable', 'numeric', 'min:0'],
            'is_vip' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $slot->update([
            'title' => $validated['title'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'extra_fee' => $validated['extra_fee'] ?? 0.00,
            'is_vip' => $request->boolean('is_vip', false),
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()
            ->route('admin.slots.index')
            ->with('status', '🌸 Saat dilimi başarıyla güncellendi.');
    }

    public function destroy(DeliveryTimeSlot $slot): RedirectResponse
    {
        $slot->delete();

        return redirect()
            ->route('admin.slots.index')
            ->with('status', 'Saat dilimi silindi.');
    }

    public function toggle(DeliveryTimeSlot $slot): RedirectResponse
    {
        $slot->update(['is_active' => ! $slot->is_active]);

        return back()->with('status', 'Saat dilimi aktiflik durumu güncellendi.');
    }
}
