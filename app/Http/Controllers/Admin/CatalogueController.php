<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product\Brand;
use App\Models\Product\ProductCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Product categories and brands, which work the same way. */
class CatalogueController extends Controller
{
    private const MODELS = ['categories' => ProductCategory::class, 'brands' => Brand::class];

    public function index(string $type): View
    {
        return view('pages.admin.catalogue', ['type' => $type, 'items' => self::MODELS[$type]::orderBy('name')->orderBy('id')->paginate(50)]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        return $this->save($request, $type, new (self::MODELS[$type]));
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        return $this->save($request, $type, self::MODELS[$type]::findOrFail($id));
    }

    private function save(Request $request, string $type, Model $item): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique($item->getTable())->ignore($item)],
            'is_active' => ['required', 'boolean'],
        ]);

        if (! $item->exists) {
            $data['slug'] = Str::slug($data['name']).'-'.Str::lower(Str::random(4));
        }

        $item->fill($data)->save();

        return redirect()->route('admin.catalogue.index', $type)->with('success', "{$item->name} was saved.");
    }
}
