<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventoryItemController extends Controller
{
    public function index(): View
    {
        return view('inventory.items.index', ['items' => InventoryItem::query()->orderBy('name')->paginate(25)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['nullable', 'string', 'max:60', 'unique:inventory_items,sku'],
            'unit' => ['nullable', 'string', 'max:20'],
            'stock_qty' => ['nullable', 'numeric', 'min:0'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
        ]);
        InventoryItem::query()->create($data);

        return back()->with('success', 'Item created.');
    }

    public function show(InventoryItem $item): View
    {
        $item->load(['movements' => fn ($q) => $q->latest()->limit(30)]);

        return view('inventory.items.show', compact('item'));
    }

    public function move(Request $request, InventoryItem $item): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['in', 'out', 'adjust'])],
            'qty' => ['required', 'numeric', 'min:0.01'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        DB::transaction(function () use ($item, $data, $request) {
            $item = InventoryItem::query()->lockForUpdate()->findOrFail($item->id);
            $delta = (float) $data['qty'];
            if ($data['type'] === 'out') {
                $delta = -$delta;
            } elseif ($data['type'] === 'adjust') {
                $item->stock_qty = $delta;
                $item->save();
                InventoryMovement::query()->create([
                    'inventory_item_id' => $item->id,
                    'qty' => $delta,
                    'type' => 'adjust',
                    'note' => $data['note'] ?? null,
                    'user_id' => $request->user()->id,
                ]);

                return;
            }
            $item->stock_qty = (float) $item->stock_qty + $delta;
            $item->save();
            InventoryMovement::query()->create([
                'inventory_item_id' => $item->id,
                'qty' => abs((float) $data['qty']),
                'type' => $data['type'],
                'note' => $data['note'] ?? null,
                'user_id' => $request->user()->id,
            ]);
        });

        return back()->with('success', 'Stock updated.');
    }
}