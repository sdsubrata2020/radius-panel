<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Payment;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function customers(Request $request): StreamedResponse
    {
        $filename = 'customers-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($request) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['CID', 'Username', 'Name', 'Status', 'POP', 'Expire', 'Bill', 'Due', 'VIP', 'Listed']);
            Customer::query()->with('pop')->visibleTo($request->user())
                ->orderBy('id')->chunk(500, function ($chunk) use ($out) {
                    foreach ($chunk as $c) {
                        fputcsv($out, [
                            $c->cid, $c->username, $c->name, $c->status, $c->pop?->name,
                            optional($c->expire_date)->toDateString(), $c->bill_amount, $c->due_amount,
                            $c->is_vip ? 'yes' : 'no', $c->is_listed ? 'yes' : 'no',
                        ]);
                    }
                });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function finance(Request $request): StreamedResponse
    {
        $filename = 'finance-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($request) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Invoice', 'Date', 'Customer', 'Amount', 'Type', 'POP']);
            Payment::query()->with(['customer', 'pop'])
                ->whereHas('customer', fn ($c) => $c->visibleTo($request->user()))
                ->latest('paid_on')->chunk(500, function ($chunk) use ($out) {
                    foreach ($chunk as $p) {
                        fputcsv($out, [
                            $p->invoice_no, $p->paid_on, $p->customer?->username, $p->amount, $p->type, $p->pop?->name,
                        ]);
                    }
                });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}