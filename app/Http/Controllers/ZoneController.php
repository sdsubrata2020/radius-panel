<?php

namespace App\Http\Controllers;

use App\Models\EventLog;
use App\Models\Pop;
use App\Models\Router;
use App\Models\SubZone;
use App\Models\Zone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ZoneController extends Controller
{
    public function index(): View
    {
        return view('zones.index', [
            'zones' => Zone::query()->with(['pop', 'router', 'subZones'])->withCount('subZones')->orderBy('name')->get(),
            'pops' => Pop::query()->orderBy('name')->get(),
            'routers' => Router::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'pop_id' => ['nullable', 'exists:pops,id'],
            'router_id' => ['nullable', 'exists:routers,id'],
        ]);
        $zone = Zone::query()->create($data + ['is_active' => true]);
        EventLog::record('zone', "Zone {$zone->name} created");

        return back()->with('success', "Zone {$zone->name} created.");
    }

    public function update(Request $request, Zone $zone): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'pop_id' => ['nullable', 'exists:pops,id'],
            'router_id' => ['nullable', 'exists:routers,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        $zone->update($data);

        return back()->with('success', 'Zone updated.');
    }

    public function destroy(Zone $zone): RedirectResponse
    {
        $name = $zone->name;
        $zone->delete();
        EventLog::record('zone', "Zone {$name} deleted");

        return back()->with('success', 'Zone deleted.');
    }

    public function storeSub(Request $request, Zone $zone): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $zone->subZones()->create($data);

        return back()->with('success', 'Sub zone added.');
    }

    public function destroySub(SubZone $subZone): RedirectResponse
    {
        $subZone->delete();

        return back()->with('success', 'Sub zone removed.');
    }
}
