<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerUsageSample;
use Illuminate\Support\Collection;

class CustomerUsageService
{
    /** Minimum seconds between samples for the same customer. */
    public const SAMPLE_INTERVAL = 1;

    /** Keep samples for this many hours (1s polling keeps the window short). */
    public const RETENTION_HOURS = 2;

    public function record(Customer $customer, bool $force = false, ?int $rxBps = null, ?int $txBps = null): ?CustomerUsageSample
    {
        if (! $force) {
            $recent = CustomerUsageSample::query()
                ->where('customer_id', $customer->id)
                ->where('sampled_at', '>=', now()->subSeconds(self::SAMPLE_INTERVAL))
                ->exists();
            if ($recent) {
                return null;
            }
        }

        $sample = CustomerUsageSample::query()->create([
            'customer_id' => $customer->id,
            'bytes_in' => (int) ($customer->session_bytes_in ?? 0),
            'bytes_out' => (int) ($customer->session_bytes_out ?? 0),
            'rx_bps' => $rxBps,
            'tx_bps' => $txBps,
            'is_online' => (bool) $customer->is_online,
            'session_ip' => $customer->is_online ? $customer->session_ip : null,
            'sampled_at' => now(),
        ]);

        if (random_int(1, 20) === 1) {
            $this->prune($customer);
        }

        return $sample;
    }

    public function prune(?Customer $customer = null): int
    {
        $q = CustomerUsageSample::query()
            ->where('sampled_at', '<', now()->subHours(self::RETENTION_HOURS));
        if ($customer) {
            $q->where('customer_id', $customer->id);
        }

        return $q->delete();
    }

    /**
     * Chart payload for download/upload totals and live Mbps rates.
     *
     * @return array{
     *   labels: list<string>,
     *   down_mb: list<float>,
     *   up_mb: list<float>,
     *   down_mbps: list<float|null>,
     *   up_mbps: list<float|null>,
     *   current: array<string, mixed>
     * }
     */
    public function chart(Customer $customer, int $hours = 2): array
    {
        /** @var Collection<int, CustomerUsageSample> $samples */
        $samples = CustomerUsageSample::query()
            ->where('customer_id', $customer->id)
            ->where('sampled_at', '>=', now()->subHours(max(1, min($hours, self::RETENTION_HOURS))))
            ->orderBy('sampled_at')
            ->get();

        // Keep the live dialog responsive — last ~3 minutes at 1s polling.
        if ($samples->count() > 180) {
            $samples = $samples->slice(-180)->values();
        }

        $labels = [];
        $downMb = [];
        $upMb = [];
        $downMbps = [];
        $upMbps = [];
        $prev = null;

        foreach ($samples as $s) {
            $labels[] = $s->sampled_at->format('H:i:s');
            $downMb[] = round($s->bytes_in / 1_048_576, 3);
            $upMb[] = round($s->bytes_out / 1_048_576, 3);

            $rateDown = null;
            $rateUp = null;

            // Prefer MikroTik monitor-traffic bitrates (real live graph).
            if ($s->tx_bps !== null || $s->rx_bps !== null) {
                $rateDown = round(((int) $s->tx_bps) / 1_000_000, 3);
                $rateUp = round(((int) $s->rx_bps) / 1_000_000, 3);
            } elseif ($prev && $s->is_online && $prev->is_online) {
                $secs = max(1, $prev->sampled_at->diffInSeconds($s->sampled_at));
                $dIn = $s->bytes_in - $prev->bytes_in;
                $dOut = $s->bytes_out - $prev->bytes_out;
                if ($dIn >= 0 && $dOut >= 0) {
                    $rateDown = round(($dIn * 8) / $secs / 1_000_000, 3);
                    $rateUp = round(($dOut * 8) / $secs / 1_000_000, 3);
                }
            }

            $downMbps[] = $rateDown;
            $upMbps[] = $rateUp;
            $prev = $s;
        }

        $last = $samples->last();
        $lastRateDown = $last && $last->tx_bps !== null
            ? round(((int) $last->tx_bps) / 1_000_000, 3)
            : collect($downMbps)->filter(fn ($v) => $v !== null)->last();
        $lastRateUp = $last && $last->rx_bps !== null
            ? round(((int) $last->rx_bps) / 1_000_000, 3)
            : collect($upMbps)->filter(fn ($v) => $v !== null)->last();

        return [
            'labels' => $labels,
            'down_mb' => $downMb,
            'up_mb' => $upMb,
            'down_mbps' => $downMbps,
            'up_mbps' => $upMbps,
            'current' => [
                'online' => (bool) $customer->is_online,
                'usage_label' => $customer->session_usage_label,
                'uptime_label' => $customer->session_uptime_label,
                'session_ip' => $customer->is_online ? ($customer->session_ip ?? '—') : 'Offline',
                'bytes_in' => (int) ($customer->session_bytes_in ?? 0),
                'bytes_out' => (int) ($customer->session_bytes_out ?? 0),
                'down_mbps' => $lastRateDown,
                'up_mbps' => $lastRateUp,
                'sampled_at' => now()->toIso8601String(),
                'points' => count($labels),
            ],
        ];
    }
}
