<?php

namespace App\Models;

use App\Support\Billing;
use App\Support\Notify;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Invoice extends Model
{
    protected $fillable = ['year', 'sequence', 'number', 'user_id', 'plan_id', 'issued_at', 'due_at', 'period_start', 'period_end',
        'currency', 'subtotal', 'tax_rate', 'tax', 'total', 'status', 'paid_at', 'lines', 'company', 'client', 'notes'];

    protected $casts = [
        'issued_at' => 'date', 'due_at' => 'date', 'period_start' => 'date', 'period_end' => 'date', 'paid_at' => 'date',
        'lines' => 'array', 'company' => 'array', 'client' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function money($value): string
    {
        return Setting::currencySymbol($this->currency).number_format((float) $value, 2);
    }

    public function isOverdue(): bool
    {
        return $this->status === 'unpaid' && $this->due_at->lt(today());
    }

    /**
     * Writes an invoice with the next number of the year. Company and client are copied into it,
     * so editing them later does not rewrite documents that were already issued.
     *
     * @param  array<int, array{description: string, amount: float, plan_id?: int, period_start?: string, period_end?: string}>  $lines
     */
    public static function issue(User $user, array $lines, CarbonInterface $due, array $extra = []): self
    {
        $subtotal = round(array_sum(array_column($lines, 'amount')), 2);
        $rate = (float) Setting::get('invoice_tax_rate', '0');
        $tax = round($subtotal * $rate / 100, 2);
        $year = (int) now()->year;

        $invoice = DB::transaction(function () use ($user, $lines, $due, $extra, $subtotal, $rate, $tax, $year) {
            $sequence = (int) static::where('year', $year)->lockForUpdate()->max('sequence') + 1;

            return static::create($extra + [
                'year' => $year,
                'sequence' => $sequence,
                'number' => sprintf('INV-%d-%04d', $year, $sequence),
                'user_id' => $user->id,
                'issued_at' => today(),
                'due_at' => $due,
                'currency' => Setting::get('currency', 'EUR'),
                'subtotal' => $subtotal,
                'tax_rate' => $rate,
                'tax' => $tax,
                'total' => $subtotal + $tax,
                'status' => 'unpaid',
                'lines' => array_values($lines),
                'company' => Setting::company(),
                'client' => $user->only(['name', 'company', 'email', 'phone', 'address', 'address2', 'city', 'state', 'zip', 'country']),
                'notes' => Setting::get('invoice_notes', ''),
            ]);
        });
        if ((float) $invoice->total > 0) {
            Notify::client($user, 'invoice', Notify::invoice($invoice), route('client.invoices.show', $invoice), "invoice:{$invoice->id}:issued");
        }

        return $invoice;
    }

    /**
     * Months of a plan that this invoice charges. A line made from a service carries them itself;
     * automatic invoices issued before that only have the columns.
     *
     * @return array<int, array{plan_id: int, start: string, end: string}>
     */
    public function periods(): array
    {
        $found = [];
        foreach ($this->lines ?? [] as $line) {
            if (! empty($line['plan_id']) && ! empty($line['period_start'])) {
                $found[] = ['plan_id' => (int) $line['plan_id'], 'start' => $line['period_start'], 'end' => $line['period_end']];
            }
        }
        if (! $found && $this->plan_id && $this->period_start) {
            $found[] = ['plan_id' => (int) $this->plan_id, 'start' => $this->period_start->toDateString(), 'end' => $this->period_end->toDateString()];
        }

        return $found;
    }

    /** First day of the next month to charge for this client and plan. */
    private static function nextStart(Collection $services, bool $countCancelled): Carbon
    {
        $first = $services->first();
        $lastEnd = static::where('user_id', $first->user_id)
            ->when(! $countCancelled, fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->get()->flatMap->periods()->where('plan_id', (int) $first->plan_id)->max('end');
        if ($lastEnd) {
            // ordered again after a pause: the months in between are not charged
            return Carbon::parse($lastEnd)->max($services->min('created_at')?->copy()->startOfDay() ?? $lastEnd);
        }
        // never bill months from before invoicing existed
        $due = $services->min('next_due_date');

        return $due && $due->gt(today()) ? $due->copy() : today();
    }

    /** One line for a client's services on one plan: the plan is charged once, not per domain. */
    private static function serviceLine(Collection $services, Carbon $start): array
    {
        $plan = $services->first()->plan;
        $domains = $services->pluck('domain')->sort()->implode(', ');
        if ($plan->is_free || $plan->price_monthly <= 0) {
            return ['description' => $plan->name.': '.$domains, 'amount' => 0.0];
        }
        $end = $start->copy()->addMonthNoOverflow();

        return [
            'description' => $plan->name.' ('.$start->format(Setting::dateFormat()).' – '.$end->format(Setting::dateFormat()).'): '.$domains,
            'amount' => (float) $plan->price_monthly,
            'plan_id' => (int) $plan->id,
            'period_start' => $start->toDateString(),
            'period_end' => $end->toDateString(),
        ];
    }

    /**
     * What the client has, as ready invoice lines. A cancelled invoice does not count here, so the
     * administrator can issue its month again.
     */
    public static function serviceLines(User $user): array
    {
        return Subscription::with('plan')->where('user_id', $user->id)->whereIn('status', ['Active', 'Suspended'])->get()
            ->filter(fn ($s) => $s->plan)->groupBy('plan_id')
            ->map(fn ($group) => static::serviceLine($group, static::nextStart($group, false)))
            ->values()->all();
    }

    /**
     * Monthly invoices for paid plans: one per client and plan (not per domain), for the month that
     * starts within the next $daysAhead days. A month is never invoiced twice.
     *
     * @param  int|null  $userId  only this client
     * @return int invoices created
     */
    public static function generateDue(int $daysAhead = 7, ?int $userId = null): int
    {
        $created = 0;
        $groups = Subscription::with(['plan', 'user'])->where('status', 'Active')->when($userId, fn ($q) => $q->where('user_id', $userId))->get()
            // the administrator does not send bills to themselves
            ->filter(fn ($s) => $s->user && ! $s->user->is_admin && $s->plan && ! $s->plan->is_free && $s->plan->price_monthly > 0)
            ->groupBy(fn ($s) => $s->user_id.':'.$s->plan_id);

        foreach ($groups as $group) {
            $first = $group->first();
            // a cancelled month was waived: it is not generated again
            $start = static::nextStart($group, true);
            if ($start->gt(today()->addDays($daysAhead))) {
                continue;
            }
            $line = static::serviceLine($group, $start);
            try {
                static::issue($first->user, [$line], $start->lt(today()) ? today() : $start,
                    ['plan_id' => $first->plan_id, 'period_start' => $line['period_start'], 'period_end' => $line['period_end']]);
                $created++;
            } catch (UniqueConstraintViolationException) {
                // another process has just issued it
            }
        }

        return $created;
    }

    /** unpaid, paid or cancelled; the next due date of the services follows. */
    public function setStatus(string $status): void
    {
        // the webhook and the client coming back arrive together: only the first one counts
        $changed = static::whereKey($this->id)->where('status', '!=', $status)
            ->update(['status' => $status, 'paid_at' => $status === 'paid' ? today() : null]);
        $this->refresh();
        if (! $changed || ! $this->user_id) {
            return;
        }
        $mine = static::where('user_id', $this->user_id)->get();
        foreach (array_unique(array_column($this->periods(), 'plan_id')) as $planId) {
            $months = fn ($invoices) => $invoices->flatMap->periods()->where('plan_id', $planId);
            // the oldest month still unpaid, otherwise the end of the last one
            $next = $months($mine->where('status', 'unpaid'))->min('start') ?: $months($mine)->max('end');
            if ($next) {
                Subscription::where('user_id', $this->user_id)->where('plan_id', $planId)->update(['next_due_date' => $next]);
            }
        }
        if ($status === 'paid' && (float) $this->total > 0) {
            Notify::client($this->user, 'paid', Notify::invoice($this), route('client.invoices.show', $this));
        }
        if ($status !== 'unpaid') {
            try {
                Billing::settled($this);
            } catch (\Throwable $e) {
                report($e); // the payment stands even if a site could not be reached
            }
        }
    }

    /** Money that arrived through a payment service. It counts even when the invoice was cancelled meanwhile. */
    public function paidOnline(string $service, ?string $reference): bool
    {
        $this->refresh();
        if ($this->status !== 'paid') {
            $this->setStatus('paid');
            Log::info("{$service} paid invoice {$this->number}", ['reference' => $reference]);
            Notify::admin('admin_paid', Notify::invoice($this), route('admin.invoices.show', $this), "invoice:{$this->id}:online:{$reference}");
        }

        return $this->status === 'paid';
    }

    /** What the client reads after paying: only an invoice that is really paid says thank you. */
    public function backFromPayment(bool $pending): \Illuminate\Http\RedirectResponse
    {
        [$kind, $message] = match (true) {
            $this->refresh()->status === 'paid' => ['success', __('Payment received. Thank you.')],
            $pending => ['success', __('The payment is still being confirmed. The invoice changes to paid by itself: do not pay it again.')],
            default => ['error', __('The payment was not completed.')],
        };

        return redirect()->route('client.invoices')->with($kind, $message);
    }
}
