<?php

namespace App\Http\Controllers;

use App\Models\TelegramLink;
use App\Models\TelegramMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TelegramController extends Controller
{
    public function index(): View
    {
        return view('comms.telegram.index', [
            'links' => TelegramLink::query()->with('customer')->latest('id')->limit(50)->get(),
            'messages' => TelegramMessage::query()->latest('id')->limit(50)->get(),
        ]);
    }

    public function storeLink(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'chat_id' => ['required', 'string', 'max:40'],
            'username' => ['nullable', 'string', 'max:100'],
        ]);
        TelegramLink::query()->updateOrCreate(
            ['customer_id' => $data['customer_id']],
            ['chat_id' => $data['chat_id'], 'username' => $data['username'] ?? null, 'linked_at' => now()]
        );

        return back()->with('success', 'Telegram link saved.');
    }

    public function webhook(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        TelegramMessage::query()->create([
            'direction' => 'in',
            'chat_id' => (string) ($request->input('message.chat.id') ?? $request->input('chat_id') ?? 'unknown'),
            'body' => $request->input('message.text') ?? $request->input('text') ?? json_encode($request->all()),
            'status' => 'received',
            'meta' => $request->all(),
        ]);

        return response()->noContent();
    }
}