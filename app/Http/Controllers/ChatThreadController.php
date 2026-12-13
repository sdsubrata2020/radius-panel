<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\ChatThread;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatThreadController extends Controller
{
    public function index(): View
    {
        $threads = ChatThread::query()->with(['customer', 'messages' => fn ($q) => $q->latest()->limit(1)])->latest('id')->paginate(20);

        return view('support.chat.index', compact('threads'));
    }

    public function show(ChatThread $thread): View
    {
        $thread->load(['messages.user', 'customer']);

        return view('support.chat.show', compact('thread'));
    }

    public function storeMessage(Request $request, ChatThread $thread): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:4000']]);
        ChatMessage::query()->create([
            'chat_thread_id' => $thread->id,
            'body' => $data['body'],
            'sender_type' => 'staff',
            'user_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Message sent.');
    }
}