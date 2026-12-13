<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(private InvoiceService $invoices)
    {
    }

    public function index(Request $request): View
    {
        $invoices = Invoice::query()->with(['customer.pop', 'creator'])
            ->whereHas('customer', fn ($c) => $c->visibleTo($request->user()))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->latest('id')->paginate(25)->withQueryString();

        return view('accounts.invoices.index', compact('invoices'));
    }

    public function create(Request $request): View
    {
        return view('accounts.invoices.form', [
            'invoice' => new Invoice(['status' => 'open', 'due_date' => now()->addDays(7)->toDateString()]),
            'customers' => Customer::query()->visibleTo($request->user())->orderBy('username')->limit(500)->get(['id', 'username', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'late_fee' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $customer = Customer::query()->visibleTo($request->user())->findOrFail($data['customer_id']);
        Invoice::query()->create([
            'customer_id' => $customer->id,
            'invoice_no' => Invoice::nextInvoiceNo(),
            'amount' => $data['amount'],
            'discount' => $data['discount'] ?? 0,
            'late_fee' => $data['late_fee'] ?? 0,
            'due_date' => $data['due_date'],
            'status' => 'open',
            'notes' => $data['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('invoices.index')->with('success', 'Invoice created.');
    }

    public function show(Request $request, Invoice $invoice): View
    {
        $invoice->load(['customer.pop', 'creator']);
        $this->authorizeCustomer($invoice->customer);

        return view('accounts.invoices.show', compact('invoice'));
    }

    public function void(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $this->authorizeCustomer($invoice->customer);
        $this->invoices->void($invoice);

        return back()->with('success', 'Invoice voided.');
    }
}