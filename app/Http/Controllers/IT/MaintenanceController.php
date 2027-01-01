<?php

namespace App\Http\Controllers\IT;

use App\Http\Controllers\Controller;
use App\Http\Requests\IT\MaintenanceRequest;
use App\Models\Support\MaintenanceRecord;
use App\Services\Shared\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    public function index(): View
    {
        return view('pages.it.maintenance', [
            'records' => MaintenanceRecord::with('performer')->orderByRaw("CASE WHEN status = 'scheduled' THEN 0 ELSE 1 END")->latest('scheduled_at')->latest('id')->paginate(15),
        ]);
    }

    public function store(MaintenanceRequest $request): RedirectResponse
    {
        MaintenanceRecord::create([...$request->validated(), 'performed_by' => $request->user()->id, 'status' => 'scheduled']);

        return redirect()->route('it.maintenance.index')->with('success', 'Maintenance scheduled.');
    }

    public function complete(Request $request, MaintenanceRecord $record, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['result_notes' => ['required', 'string', 'max:3000']]);
        $record->update([...$data, 'status' => 'completed', 'completed_at' => now(), 'performed_by' => $request->user()->id]);
        $audit->record('maintenance.completed', 'system', $record);

        return redirect()->route('it.maintenance.index')->with('success', 'Maintenance completed.');
    }
}
