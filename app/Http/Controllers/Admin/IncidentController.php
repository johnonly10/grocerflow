<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IncidentRequest;
use App\Models\Inventory\InventoryIncident;
use App\Models\Inventory\InventoryIncidentAttachment;
use App\Models\Product\Product;
use App\Services\Inventory\IncidentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IncidentController extends Controller
{
    public function __construct(private IncidentService $incidents) {}

    public function index(): View
    {
        return view('pages.admin.incidents.index', ['incidents' => InventoryIncident::with('reporter')->latest('id')->paginate(20)]);
    }

    public function create(): View
    {
        return view('pages.admin.incidents.create', ['products' => Product::options()]);
    }

    public function store(IncidentRequest $request): RedirectResponse
    {
        $incident = $this->incidents->report($request->user(), $request->safe()->except('photos'), $request->file('photos', []));

        return redirect()->route('admin.incidents.show', $incident)->with('success', 'Incident reported.');
    }

    public function show(InventoryIncident $incident): View
    {
        return view('pages.admin.incidents.show', ['incident' => $incident->load(['items.product', 'attachments', 'reporter'])]);
    }

    public function verify(Request $request, InventoryIncident $incident): RedirectResponse
    {
        $this->incidents->verify($incident, $request->user());

        return back()->with('success', 'Incident verified.');
    }

    public function decide(Request $request, InventoryIncident $incident): RedirectResponse
    {
        $this->incidents->decide($incident, $request->user(), $this->isApproval($request));

        return back()->with('success', 'Decision saved.');
    }

    public function attachment(InventoryIncident $incident, InventoryIncidentAttachment $attachment): StreamedResponse
    {
        return Storage::disk('local')->response($attachment->file_path, null, ['X-Content-Type-Options' => 'nosniff']);
    }
}
