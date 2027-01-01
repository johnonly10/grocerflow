<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product\Product;
use App\Models\Product\ProductCategory;
use App\Models\Website\WebsiteBanner;
use App\Models\Website\WebsitePromotion;
use App\Models\Website\WebsiteSection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        return view('pages.public.home', [
            'hero' => WebsiteSection::published('hero'),
            'banners' => WebsiteBanner::displayedNow()->orderBy('sort_order')->orderBy('id')->get(),
            'promotions' => WebsitePromotion::displayedNow()->latest('id')->limit(6)->get(),
            'featuredProducts' => Product::active()->withAvailability()->with(['category', 'primaryImage'])->where('is_featured', true)->orderBy('name')->orderBy('id')->limit(8)->get(),
            'categories' => $this->categories(),
        ]);
    }

    public function grocery(Request $request): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'category' => ['nullable', 'string', 'max:140']]);

        return view('pages.public.grocery', [
            'products' => Product::active()->withAvailability()->with(['category', 'primaryImage'])
                ->search($filters['search'] ?? null)
                ->when($filters['category'] ?? null, fn ($query, $slug) => $query->whereRelation('category', 'slug', $slug))
                ->orderBy('name')->orderBy('id')
                ->paginate(24)->withQueryString(),
            'categories' => $this->categories(),
        ]);
    }

    public function about(): View
    {
        return view('pages.public.about', ['about' => WebsiteSection::published('about'), 'membership' => WebsiteSection::published('membership')]);
    }

    private function categories()
    {
        return ProductCategory::where('is_active', true)
            ->withCount(['products' => fn ($query) => $query->active()])
            ->orderBy('sort_order')->orderBy('name')->get();
    }
}
