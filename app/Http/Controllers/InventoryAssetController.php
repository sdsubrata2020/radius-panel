<?php

namespace App\Http\Controllers;

use App\Models\InventoryAsset;
use App\Models\InventoryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryAssetController extends Controller
{
    public function index(): View
    {
        return view('inventory.assets.index', [
            'assets' => InventoryAsset::query()->with(['item', 'customer'])->latest('id')->paginate(25),
            'items' => InventoryItem::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'inventory_item_id' => ['nullable', 'exists:inventory_items,id'],
            'serial' => ['nullable', 'string', 'max:100'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'status' => ['nullable', 'string', 'max:20'],
        ]);
        InventoryAsset::query()->create($data + [
            'assigned_at' => $data['customer_id'] ?? null ? now() : null,
        ]);

        return back()->with('success', 'Asset logged.');
    }
}