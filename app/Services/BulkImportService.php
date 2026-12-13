<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\ImportBatch;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BulkImportService
{
    /** @return array{headers:array<int,string>,rows:array<int,array<string,string>>,errors:array<int,string>} */
    public function parseCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return ['headers' => [], 'rows' => [], 'errors' => ['Could not read upload.']];
        }
        $headers = fgetcsv($handle) ?: [];
        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $headers);
        $rows = [];
        $errors = [];
        $line = 1;
        while (($data = fgetcsv($handle)) !== false) {
            $line++;
            if (count(array_filter($data, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $row = [];
            foreach ($headers as $i => $key) {
                $row[$key] = trim((string) ($data[$i] ?? ''));
            }
            if (empty($row['username'])) {
                $errors[] = "Line $line: username required.";

                continue;
            }
            $rows[] = $row;
        }
        fclose($handle);

        return compact('headers', 'rows', 'errors');
    }

    /** @param  array<int,array<string,string>>  $rows */
    public function commit(ImportBatch $batch, array $rows, User $by): ImportBatch
    {
        $created = $updated = $skipped = 0;

        DB::transaction(function () use ($rows, &$created, &$updated, &$skipped) {
            foreach ($rows as $row) {
                $username = $row['username'];
                $customer = Customer::query()->where('username', $username)->first();
                if (! $customer) {
                    $skipped++;

                    continue;
                }
                $attrs = [];
                foreach (['name', 'contact_no', 'bill_amount', 'is_vip', 'is_listed', 'installation_charge'] as $field) {
                    if (! array_key_exists($field, $row) || $row[$field] === '') {
                        continue;
                    }
                    if (in_array($field, ['is_vip', 'is_listed'], true)) {
                        $attrs[$field] = in_array(strtolower($row[$field]), ['1', 'yes', 'true', 'y'], true);
                    } else {
                        $attrs[$field] = $row[$field];
                    }
                }
                if ($attrs === []) {
                    $skipped++;

                    continue;
                }
                $customer->update($attrs);
                $customer->logActivity('Bulk import', 'Updated via import batch');
                $updated++;
            }
        });

        $summary = ['created' => $created, 'updated' => $updated, 'skipped' => $skipped, 'total' => count($rows)];
        $batch->update(['status' => 'committed', 'summary' => $summary]);

        return $batch->fresh();
    }
}