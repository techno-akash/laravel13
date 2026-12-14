<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AttributeRequest;
use App\Models\Attribute;
use App\Services\AttributeService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttributeController extends Controller
{
    public function __construct(private readonly AttributeService $attributes) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', Rule::in(['text', 'color'])],
            'sort' => ['nullable', Rule::in(['name-desc', 'options'])],
        ]);
        $search = $filters['q'] ?? '';
        $type = $filters['type'] ?? null;

        $query = Attribute::query()->withCount('values')
            ->when($search !== '', fn (Builder $query): Builder => $query
                ->where(fn (Builder $matches): Builder => $matches->whereLike('name', "%{$search}%")
                    ->orWhereHas('values', fn (Builder $values): Builder => $values->whereLike('value', "%{$search}%"))))
            ->when($type !== null, fn (Builder $query): Builder => $query->where('type', $type));

        match ($filters['sort'] ?? null) {
            'name-desc' => $query->orderByDesc('name'),
            'options' => $query->orderByDesc('values_count')->orderBy('name'),
            default => $query->orderBy('name'),
        };

        $attributes = $query->orderBy('id')->paginate(15)->withQueryString();

        return view('admin.attributes.index', compact('attributes', 'filters'));
    }

    public function create(): View
    {
        return view('admin.attributes.form', ['attribute' => new Attribute]);
    }

    public function store(AttributeRequest $request): RedirectResponse
    {
        $this->attributes->create($request->validated());

        return redirect()->route('admin.attributes.index')->with('success', 'Attribute created.');
    }

    public function edit(Attribute $attribute): View
    {
        $attribute->load('values');

        return view('admin.attributes.form', compact('attribute'));
    }

    public function update(AttributeRequest $request, Attribute $attribute): RedirectResponse
    {
        $this->attributes->update($attribute, $request->validated());

        return redirect()->route('admin.attributes.index')->with('success', 'Attribute updated.');
    }

    public function destroy(Attribute $attribute): RedirectResponse
    {
        $this->attributes->delete($attribute);

        return redirect()->route('admin.attributes.index')->with('success', 'Attribute deleted.');
    }
}
