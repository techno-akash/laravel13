<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContentPageRequest;
use App\Models\ContentPage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContentPageController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['published', 'draft'])],
            'sort' => ['nullable', Rule::in(['title', 'oldest'])],
        ]);
        $search = $filters['q'] ?? '';
        $status = $filters['status'] ?? null;

        $query = ContentPage::query()
            ->when($search !== '', fn (Builder $query): Builder => $query
                ->where(fn (Builder $matches): Builder => $matches
                    ->whereLike('title', "%{$search}%")->orWhereLike('slug', "%{$search}%")))
            ->when($status !== null, fn (Builder $query): Builder => $query->where('is_published', $status === 'published'));

        match ($filters['sort'] ?? null) {
            'title' => $query->orderBy('title'),
            'oldest' => $query->oldest('updated_at'),
            default => $query->latest('updated_at'),
        };

        $pages = $query->orderByDesc('id')->paginate(15)->withQueryString();

        return view('admin.content-pages.index', compact('pages', 'filters'));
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
