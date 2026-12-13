<?php

namespace App\Http\Controllers;

use App\Models\ConnectionRequest;
use App\Models\FrontPage;
use App\Services\CustomerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FrontSettingsController extends Controller
{
    public function __construct(private CustomerService $customers)
    {
    }

    public function index(): View
    {
        return view('admin.front-settings.index', [
            'pages' => FrontPage::query()->orderBy('sort_order')->get(),
            'requests' => ConnectionRequest::query()->latest('id')->limit(50)->get(),
        ]);
    }

    public function storePage(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:80', 'alpha_dash', Rule::unique('front_pages', 'slug')],
            'title' => ['required', 'string', 'max:150'],
            'body' => ['nullable', 'string'],
            'is_published' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);
        FrontPage::query()->create($data + ['is_published' => $request->boolean('is_published', true)]);

        return back()->with('success', 'Page created.');
    }

    public function convert(Request $request, ConnectionRequest $connectionRequest): RedirectResponse
    {
        abort_if($connectionRequest->status === 'converted', 422);
        $data = $request->validate([
            'pop_id' => ['required', 'exists:pops,id'],
            'package_id' => ['required', 'exists:packages,id'],
            'username' => ['required', 'string', 'max:100', 'unique:customers,username'],
            'pppoe_password' => ['required', 'string', 'max:100'],
        ]);
        $payload = [
            'username' => $data['username'],
            'pppoe_password' => $data['pppoe_password'],
            'pop_id' => $data['pop_id'],
            'package_id' => $data['package_id'],
            'name' => $connectionRequest->name,
            'contact_no' => $connectionRequest->contact,
            'father_name' => 'N/A',
            'mother_name' => 'N/A',
            'national_id' => '0000000000',
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'upazila' => 'N/A',
            'thana' => 'N/A',
            'status' => 'pending',
            'remarks' => 'From connection request #'.$connectionRequest->id,
        ];
        $result = $this->customers->create($payload, $request->user()->id);
        $connectionRequest->update([
            'status' => 'converted',
            'converted_customer_id' => $result['customer']->id,
        ]);

        return back()->with('success', 'Customer '.$result['customer']->username.' created from request.');
    }
}