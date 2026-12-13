<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'expire_date' => 'date',
            'dob' => 'date',
            'is_paid' => 'boolean',
            'is_vip' => 'boolean',
            'is_listed' => 'boolean',
            'installation_charge' => 'decimal:2',
            'is_static_ip' => 'boolean',
            'mac_binding' => 'boolean',
            'is_online' => 'boolean',
            'last_seen_at' => 'datetime',
            'synced_at' => 'datetime',
            'approved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public const STATUSES = ['active', 'disabled', 'deactive', 'expired', 'pending', 'closed'];

    public function pop(): BelongsTo { return $this->belongsTo(Pop::class); }
    public function area(): BelongsTo { return $this->belongsTo(Area::class); }
    public function package(): BelongsTo { return $this->belongsTo(Package::class); }
    public function billingCycle(): BelongsTo { return $this->belongsTo(BillingCycle::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function router(): BelongsTo { return $this->belongsTo(Router::class); }
    public function zone(): BelongsTo { return $this->belongsTo(Zone::class); }
    public function subZone(): BelongsTo { return $this->belongsTo(SubZone::class); }
    public function invoices(): HasMany { return $this->hasMany(Invoice::class)->latest(); }
    public function payments(): HasMany { return $this->hasMany(Payment::class)->latest('paid_on'); }
    public function activities(): HasMany { return $this->hasMany(CustomerActivity::class)->latest(); }
    public function usageSamples(): HasMany { return $this->hasMany(CustomerUsageSample::class)->latest('sampled_at'); }

    public function logActivity(string $activity, ?string $remarks = null, ?array $old = null, ?array $new = null): void
    {
        $this->activities()->create([
            'activity' => $activity,
            'remarks' => $remarks,
            'old_data' => $old,
            'new_data' => $new,
            'user_id' => auth()->id(),
        ]);
    }

    public function scopeStatus(Builder $q, string|array $status): Builder
    {
        return $q->whereIn('status', (array) $status);
    }

    /** Restrict rows to the POPs a user may see. Admins see everything. */
    public function scopeVisibleTo(Builder $q, ?User $user): Builder
    {
        if (! $user || $user->isAdmin()) {
            return $q;
        }
        return $q->whereIn('pop_id', $user->allowedPopIds());
    }

    /** Shared filter set used by every customer list and the search page. */
    public function scopeFilter(Builder $q, array $f): Builder
    {
        return $q
            ->when($f['manager'] ?? null, fn ($q, $v) => $q->whereHas('pop', fn ($p) => $p->where('manager_id', $v)->orWhere('sub_manager_id', $v)))
            ->when($f['pop'] ?? null, fn ($q, $v) => $q->where('pop_id', $v))
            ->when($f['area'] ?? null, fn ($q, $v) => $q->where('area_id', $v))
            ->when($f['package'] ?? null, fn ($q, $v) => $q->where('package_id', $v))
            ->when($f['billing_cycle'] ?? null, fn ($q, $v) => $q->where('billing_cycle_id', $v))
            ->when($f['state'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['connection_type'] ?? null, fn ($q, $v) => $q->where('connection_type', $v))
            ->when($f['customer_type'] ?? null, fn ($q, $v) => $q->where('customer_type', $v))
            ->when($f['cid'] ?? null, fn ($q, $v) => $q->where('cid', 'like', "%$v%"))
            ->when($f['username'] ?? null, fn ($q, $v) => $q->where('username', 'like', "%$v%"))
            ->when($f['name'] ?? null, fn ($q, $v) => $q->where('name', 'like', "%$v%"))
            ->when($f['building'] ?? null, fn ($q, $v) => $q->where('building_name', 'like', "%$v%"))
            ->when($f['contact'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('contact_no', 'like', "%$v%")->orWhere('other_contact', 'like', "%$v%")))
            ->when($f['box'] ?? null, fn ($q, $v) => $q->where('box', 'like', "%$v%"))
            ->when($f['expire_from'] ?? null, fn ($q, $v) => $q->whereDate('expire_date', '>=', $v))
            ->when($f['expire_to'] ?? null, fn ($q, $v) => $q->whereDate('expire_date', '<=', $v))
            ->when($f['from_date'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($f['to_date'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when(! empty($f['static_ip']), fn ($q) => $q->where('static_ip', 'like', '%'.$f['static_ip'].'%'))
            ->when(! empty($f['all_static']), fn ($q) => $q->where('is_static_ip', true))
            ->when($f['payment_deadline'] ?? null, fn ($q, $v) => $q->whereDate('expire_date', '<=', now()->addDays((int) $v)))
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w
                ->where('username', 'like', "%$v%")->orWhere('name', 'like', "%$v%")
                ->orWhere('cid', 'like', "%$v%")->orWhere('contact_no', 'like', "%$v%")));
    }

    public function getFullAddressAttribute(): string
    {
        return collect([$this->flat_no, $this->building_name, $this->road_village, $this->block_sector, $this->union_area, $this->thana, $this->upazila, $this->district])
            ->filter()->implode(', ');
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'active' => 'success', 'expired' => 'warning', 'pending' => 'info',
            'disabled', 'deactive' => 'secondary', 'closed' => 'dark', default => 'light',
        };
    }

    /** Human-readable download + upload for the current PPP session. */
    public function getSessionUsageLabelAttribute(): string
    {
        if (! $this->is_online) {
            return '—';
        }
        $down = self::formatBytes($this->session_bytes_in);
        $up = self::formatBytes($this->session_bytes_out);
        if ($down === null && $up === null) {
            return '—';
        }

        return '↓ '.($down ?? '?').' / ↑ '.($up ?? '?');
    }

    /** Pretty MikroTik uptime, e.g. 3h26m39s → 3h 26m 39s */
    public function getSessionUptimeLabelAttribute(): string
    {
        if (! $this->is_online) {
            return '—';
        }

        return self::formatUptime($this->session_uptime) ?? '—';
    }

    public static function formatBytes(int|string|null $bytes): ?string
    {
        if ($bytes === null || $bytes === '') {
            return null;
        }
        $n = (float) $bytes;
        if ($n < 0) {
            return null;
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        while ($n >= 1024 && $i < count($units) - 1) {
            $n /= 1024;
            $i++;
        }

        return ($i === 0 ? (string) (int) $n : number_format($n, 1)).' '.$units[$i];
    }

    /**
     * Format RouterOS uptime strings (1w2d3h4m5s / 3h26m39s) for display.
     */
    public static function formatUptime(null|string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        $weeks = $days = $hours = $mins = $secs = 0;
        if (preg_match('/^(?:(\d+)w)?(?:(\d+)d)?(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?$/i', $raw, $m)) {
            $weeks = (int) ($m[1] ?? 0);
            $days = (int) ($m[2] ?? 0);
            $hours = (int) ($m[3] ?? 0);
            $mins = (int) ($m[4] ?? 0);
            $secs = (int) ($m[5] ?? 0);
        } else {
            return $raw; // unknown format — show as-is
        }

        $parts = [];
        if ($weeks > 0) {
            $parts[] = $weeks.'w';
        }
        if ($days > 0) {
            $parts[] = $days.'d';
        }
        if ($hours > 0) {
            $parts[] = $hours.'h';
        }
        if ($mins > 0 || ($weeks === 0 && $days === 0 && $hours === 0 && $secs === 0)) {
            $parts[] = $mins.'m';
        }
        if ($secs > 0 || $parts === []) {
            $parts[] = $secs.'s';
        }

        // 3h26m39s → "3h 26m 39s", 1d9h31m9s → "1d 9h 31m 9s"
        return implode(' ', $parts);
    }

    public static function nextCid(): string
    {
        $max = (int) static::query()->max('id');
        return (string) (10000 + $max + 1);
    }
}
