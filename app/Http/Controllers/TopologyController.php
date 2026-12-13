<?php

namespace App\Http\Controllers;

use App\Models\TopologyLayout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TopologyController extends Controller
{
    public function index(): View
    {
        return view('network.topology.index', ['layouts' => TopologyLayout::query()->orderBy('name')->get()]);
    }

    public function edit(TopologyLayout $topology): View
    {
        return view('network.topology.edit', compact('topology'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'nodes' => ['required', 'string'],
            'edges' => ['required', 'string'],
        ]);
        $nodes = json_decode($data['nodes'], true);
        $edges = json_decode($data['edges'], true);
        abort_unless(is_array($nodes) && is_array($edges), 422, 'Invalid JSON');
        TopologyLayout::query()->create(['name' => $data['name'], 'nodes' => $nodes, 'edges' => $edges]);

        return redirect()->route('topology.index')->with('success', 'Topology saved.');
    }

    public function update(Request $request, TopologyLayout $topology): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'nodes' => ['required', 'string'],
            'edges' => ['required', 'string'],
        ]);
        $nodes = json_decode($data['nodes'], true);
        $edges = json_decode($data['edges'], true);
        abort_unless(is_array($nodes) && is_array($edges), 422, 'Invalid JSON');
        $topology->update(['name' => $data['name'], 'nodes' => $nodes, 'edges' => $edges]);

        return back()->with('success', 'Topology updated.');
    }
}