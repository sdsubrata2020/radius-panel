<?php

namespace App\Http\Controllers;

use App\Models\Router;
use Illuminate\View\View;

class NetworkMapController extends Controller
{
    public function __invoke(): View
    {
        $routers = Router::query()->where('is_active', true)
            ->whereNotNull('latitude')->whereNotNull('longitude')->get();

        return view('network.map', compact('routers'));
    }
}