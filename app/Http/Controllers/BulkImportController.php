<?php

namespace App\Http\Controllers;

use App\Models\ImportBatch;
use App\Services\BulkImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BulkImportController extends Controller
{
    public function __construct(private BulkImportService $imports)
    {
    }

    public function index(): View
    {
        $batches = ImportBatch::query()->with('user')->latest('id')->paginate(20);

        return view('customers.bulk-import', compact('batches'));
    }

    public function upload(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'router_id' => ['nullable', 'exists:routers,id'],
        ]);
        $path = $request->file('file')->store('imports');
        $parsed = $this->imports->parseCsv(Storage::disk('local')->path($path));
        if ($parsed['errors'] !== [] && $parsed['rows'] === []) {
            return back()->with('error', implode(' ', $parsed['errors']));
        }
        $batch = ImportBatch::query()->create([
            'router_id' => $data['router_id'] ?? null,
            'filename' => $request->file('file')->getClientOriginalName(),
            'status' => 'preview',
            'summary' => ['path' => $path, 'rows' => $parsed['rows'], 'preview' => array_slice($parsed['rows'], 0, 50), 'errors' => $parsed['errors'], 'total' => count($parsed['rows'])],
            'user_id' => $request->user()->id,
        ]);

        return redirect()->route('bulk-import.preview', $batch)->with('success', 'CSV parsed — review before commit.');
    }

    public function preview(ImportBatch $batch): View
    {
        abort_unless($batch->status === 'preview', 404);

        return view('customers.bulk-import-preview', compact('batch'));
    }

    public function commit(Request $request, ImportBatch $batch): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        abort_unless($batch->status === 'preview', 404);
        $rows = $batch->summary['rows'] ?? [];
        if ($rows === []) {
            $path = $batch->summary['path'] ?? null;
            abort_unless($path && is_file(Storage::disk('local')->path($path)), 404);
            $rows = $this->imports->parseCsv(Storage::disk('local')->path($path))['rows'];
        }
        $this->imports->commit($batch, $rows, $request->user());

        return redirect()->route('bulk-import.index')->with('success', 'Import committed.');
    }
}