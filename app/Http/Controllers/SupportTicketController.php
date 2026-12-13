<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\SupportTicket;
use App\Models\TicketReply;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    public function index(Request $request): View
    {
        $tickets = SupportTicket::query()->with(['customer', 'assignee', 'creator'])
            ->where(fn ($q) => $q->whereNull('customer_id')
                ->orWhereHas('customer', fn ($c) => $c->visibleTo($request->user())))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->latest('id')->paginate(25)->withQueryString();

        return view('support.tickets.index', compact('tickets'));
    }

    public function create(): View
    {
        return view('support.tickets.form', ['ticket' => new SupportTicket(['priority' => 'normal', 'status' => 'open'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
            'priority' => ['nullable', Rule::in(['low', 'normal', 'high', 'urgent'])],
        ]);
        if ($data['customer_id'] ?? null) {
            Customer::query()->visibleTo($request->user())->findOrFail($data['customer_id']);
        }
        $ticket = SupportTicket::query()->create([
            'customer_id' => $data['customer_id'] ?? null,
            'subject' => $data['subject'],
            'body' => $data['body'],
            'priority' => $data['priority'] ?? 'normal',
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('tickets.show', $ticket)->with('success', 'Ticket opened.');
    }

    public function show(Request $request, SupportTicket $ticket): View
    {
        if ($ticket->customer) {
            $this->authorizeCustomer($ticket->customer);
        }
        $ticket->load(['replies.user', 'customer', 'assignee']);

        return view('support.tickets.show', compact('ticket'));
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        if ($ticket->customer) {
            $this->authorizeCustomer($ticket->customer);
        }
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        TicketReply::query()->create([
            'support_ticket_id' => $ticket->id,
            'body' => $data['body'],
            'user_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Reply added.');
    }
}