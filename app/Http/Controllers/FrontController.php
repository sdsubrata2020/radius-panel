<?php

namespace App\Http\Controllers;

use App\Models\ConnectionRequest;
use App\Models\FrontPage;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FrontController extends Controller
{
    public function home(): View
    {
        $pages = FrontPage::query()->where('is_published', true)->orderBy('sort_order')->get();
        $setting = Setting::current();

        return view('front.home', compact('pages', 'setting'));
    }

    public function page(string $slug): View
    {
        $page = FrontPage::query()->where('slug', $slug)->where('is_published', true)->firstOrFail();

        return view('front.page', compact('page'));
    }

    public function connectionForm(): View
    {
        return view('front.connection-request');
    }

    public function connectionStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'contact' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'package_interest' => ['nullable', 'string', 'max:150'],
        ]);
        ConnectionRequest::query()->create($data);

        return back()->with('success', 'Request submitted — we will contact you soon.');
    }
}