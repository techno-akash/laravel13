<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContentPageRequest;
use App\Models\ContentPage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ContentPageController extends Controller
{
    public function index(): View
    {
        return view('admin.content-pages.index', ['pages' => ContentPage::query()->latest('updated_at')->paginate(15)]);
    }

    public function create(): View
    {
        return view('admin.content-pages.form', ['page' => new ContentPage]);
    }

    public function store(ContentPageRequest $request): RedirectResponse
    {
        ContentPage::query()->create($request->validated());

        return redirect()->route('admin.pages.index')->with('success', 'Page saved.');
    }

    public function edit(ContentPage $page): View
    {
        return view('admin.content-pages.form', compact('page'));
    }

    public function update(ContentPageRequest $request, ContentPage $page): RedirectResponse
    {
        $page->update($request->validated());

        return redirect()->route('admin.pages.index')->with('success', 'Page saved.');
    }
}
