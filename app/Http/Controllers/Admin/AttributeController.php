<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AttributeRequest;
use App\Models\Attribute;
use App\Services\AttributeService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class AttributeController extends Controller
{
    public function __construct(private readonly AttributeService $attributes) {}

    public function index(): View
    {
        $attributes = Attribute::query()->withCount('values')->orderBy('name')->get();

        return view('admin.attributes.index', compact('attributes'));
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
