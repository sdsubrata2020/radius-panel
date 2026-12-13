<?php

namespace App\Http\Controllers;

use App\Models\NetworkEvent;
use App\Models\Router;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NetworkEventController extends Controller
{
    public function index(): View
    {
        return view('network.events.index', [
            'events' => NetworkEvent::query()->with('router')->latest('id')->paginate(30),
            'routers' => Router::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'router_id' => ['nullable', 'exists:routers,id'],
            'type' => ['required', 'string', 'max:40'],
            'message' => ['required', 'string', 'max:500'],
            'severity' => ['nullable', 'string', 'max:20'],
        ]);
        NetworkEvent::query()->create($data + ['severity' => $data['severity'] ?? 'info']);

        return back()->with('success', 'Event logged.');
    }

    public function resolve(NetworkEvent $event): RedirectResponse
    {
        $event->update(['resolved_at' => now()]);

        return back()->with('success', 'Event resolved.');
    }
}