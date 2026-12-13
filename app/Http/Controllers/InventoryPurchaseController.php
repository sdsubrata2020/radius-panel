<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\InventoryPurchase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InventoryPurchaseController extends Controller
{
    public function index(): View
    {
        return view('inventory.purchases.index', [
            'purchases' => InventoryPurchase::query()->with('item')->latest('id')->paginate(25),
            'items' => InventoryItem::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'inventory_item_id' => ['required', 'exists:inventory_items,id'],
            'qty' => ['required', 'numeric', 'min:0.01'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
            'purchased_at' => ['required', 'date'],
            'vendor' => ['nullable', 'string', 'max:150'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        DB::transaction(function () use ($data, $request) {
            InventoryPurchase::query()->create($data);
            $item = InventoryItem::query()->lockForUpdate()->findOrFail($data['inventory_item_id']);
            $item->stock_qty = (float) $item->stock_qty + (float) $data['qty'];
            $item->save();
            InventoryMovement::query()->create([
                'inventory_item_id' => $item->id,
                'qty' => $data['qty'],
                'type' => 'in',
                'reference' => 'purchase',
                'note' => $data['note'] ?? null,
                'user_id' => $request->user()->id,
            ]);
        });

        return back()->with('success', 'Purchase recorded.');
    }
}