<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\WebsiteContentRequest;
use App\Models\Website\WebsiteBanner;
use App\Models\Website\WebsitePromotion;
use App\Models\Website\WebsiteSection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class WebsiteController extends Controller
{
    private const MODELS = ['banners' => WebsiteBanner::class, 'promotions' => WebsitePromotion::class];

    public function index(): View
    {
        return view('pages.admin.website.index', [
            'banners' => WebsiteBanner::orderBy('sort_order')->orderBy('id')->get(),
            'promotions' => WebsitePromotion::latest('id')->get(),
            'sections' => WebsiteSection::all()->keyBy('section_key'),
        ]);
    }

    public function create(string $type): View
    {
        return view('pages.admin.website.form', ['type' => $type, 'item' => new (self::MODELS[$type])(['is_active' => true])]);
    }

    public function store(WebsiteContentRequest $request, string $type): RedirectResponse
    {
        return $this->save($request, new (self::MODELS[$type]));
    }

    public function edit(string $type, int $id): View
    {
        return view('pages.admin.website.form', ['type' => $type, 'item' => self::MODELS[$type]::findOrFail($id)]);
    }

    public function update(WebsiteContentRequest $request, string $type, int $id): RedirectResponse
    {
        return $this->save($request, self::MODELS[$type]::findOrFail($id));
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        $item = self::MODELS[$type]::findOrFail($id);
        $item->delete();
        $this->deleteImage($item->image_path);

        return redirect()->route('admin.website.index')->with('success', "{$item->title} was deleted.");
    }

    public function sections(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sections' => ['required', 'array:hero,about,membership'],
            'sections.*.title' => ['nullable', 'string', 'max:180'],
            'sections.*.content' => ['nullable', 'string', 'max:5000'],
        ]);

        foreach ($data['sections'] as $key => $section) {
            WebsiteSection::updateOrCreate(['section_key' => $key], [...$section, 'is_published' => true]);
        }

        return redirect()->route('admin.website.index')->with('success', 'Website text saved.');
    }

    private function save(WebsiteContentRequest $request, Model $item): RedirectResponse
    {
        $oldImage = null;
        $item->fill(Arr::except($request->validated(), 'image'));

        if ($request->hasFile('image')) {
            $oldImage = $item->image_path;
            $item->image_path = $request->file('image')->store('website', 'public');
        }

        $item->save();
        $this->deleteImage($oldImage);

        return redirect()->route('admin.website.index')->with('success', "{$item->title} was saved.");
    }

    private function deleteImage(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
