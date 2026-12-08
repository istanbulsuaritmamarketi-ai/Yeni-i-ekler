<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PageController extends Controller
{
    public function index()
    {
        $pages = Page::latest()->get();

        return view('admin.pages.index', compact('pages'));
    }

    public function create()
    {
        return view('admin.pages.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:pages,slug',
            'content' => 'required|string',
        ]);

        $baseSlug = Str::slug((string) ($request->input('slug') ?: $request->input('title')));
        $slug = $baseSlug;
        $counter = 2;
        while (Page::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        Page::create([
            'title' => $request->title,
            'slug' => $slug,
            'content' => $request->content,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.pages.index')->with('success', 'Sayfa eklendi.');
    }

    public function edit(Page $page)
    {
        return view('admin.pages.edit', compact('page'));
    }

    public function update(Request $request, Page $page)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:pages,slug,'.$page->id,
            'content' => 'required|string',
        ]);

        $newSlug = trim((string) $request->input('slug', ''));
        $resolvedSlug = $newSlug !== '' ? Str::slug($newSlug) : $page->slug;

        $page->update([
            'title' => $request->title,
            'slug' => $resolvedSlug,
            'content' => $request->content,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.pages.index')->with('success', 'Sayfa güncellendi.');
    }

    public function destroy(Page $page)
    {
        $page->delete();

        return redirect()->route('admin.pages.index')->with('success', 'Sayfa silindi.');
    }
}
