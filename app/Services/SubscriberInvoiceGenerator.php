<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Subscriber;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SubscriberInvoiceGenerator
{
    public function generateDueInvoices(): int
    {
        $created = 0;

        Subscriber::query()
            ->where('status', 'ACTIVE')
            ->where('auto_invoice', true)
            ->whereNotNull('next_billing_date')
            ->whereDate('next_billing_date', '<=', today())
                ->with(['package', 'packageAssignments.package'])
            ->chunkById(100, function ($subscribers) use (&$created): void {
                foreach ($subscribers as $subscriber) {
                    $created += $this->generateForSubscriber($subscriber);
                }
            }, 'subscriber_id');

        return $created;
    }

    private function generateForSubscriber(Subscriber $subscriber): int
    {
        return DB::transaction(function () use ($subscriber): int {
            $subscriber = Subscriber::query()->lockForUpdate()->with(['package', 'packageAssignments.package'])->find($subscriber->getKey());
            if (! $subscriber || ! $subscriber->auto_invoice || $subscriber->status !== 'ACTIVE' || ! $subscriber->next_billing_date) {
                return 0;
            }

            $intervalMonths = match ($subscriber->billing_frequency) {
                'quarterly' => 3,
                'semi_annual' => 6,
                'annual' => 12,
                default => 1,
            };
            $cycleDue = Carbon::parse($subscriber->next_billing_date);
            if ($cycleDue->isFuture()) {
                return 0;
            }

            $packages = $subscriber->packageAssignments
                ->pluck('package')
                ->filter()
                ->unique(fn ($package): string => (string) $package->getKey())
                ->values();

            if ($packages->isEmpty() && $subscriber->package) {
                $packages = collect([$subscriber->package]);
            }

            if ($packages->isEmpty()) {
                return 0;
            }

            $invoiceItems = $packages->map(fn ($package): array => [
                'description' => trim($package->name.' · '.$package->speed),
                'quantity' => $intervalMonths,
                'unit_price' => round((float) $package->price, 2),
                'total' => round((float) $package->price * $intervalMonths, 2),
                'package_id' => $package->getKey(),
            ]);
            $invoiceTotal = round($invoiceItems->sum('total'), 2);

            $periodStart = $cycleDue->copy()->subMonthsNoOverflow($intervalMonths)->toDateString();
            $periodEnd = $cycleDue->copy()->subDay()->toDateString();
            $alreadyCreated = Invoice::query()
                ->where('subscriber_id', $subscriber->getKey())
                ->whereDate('billing_period_start', $periodStart)
                ->exists();

            if (! $alreadyCreated) {
                $invoice = Invoice::query()->create([
                    'subscriber_id' => $subscriber->getKey(),
                    'invoice_number' => 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::ulid()),
                    'invoice_date' => today(),
                    'billing_period_start' => $periodStart,
                    'billing_period_end' => $periodEnd,
                    'due_date' => today()->addDays(7),
                    'subtotal' => $invoiceTotal,
                    'tax' => 0,
                    'discount' => 0,
                    'total' => $invoiceTotal,
                    'amount_paid' => 0,
                    'package_name' => $packages->pluck('name')->join(', '),
                    'package_speed' => $packages->pluck('speed')->filter()->unique()->join(', '),
                    'status' => 'draft',
                ]);

                foreach ($invoiceItems as $item) {
                    $invoice->items()->create($item);
                }
            }

            $subscriber->forceFill([
                'last_invoice_date' => today(),
                'next_billing_date' => $cycleDue->copy()->addMonthsNoOverflow($intervalMonths)->toDateString(),
            ])->save();

            return $alreadyCreated ? 0 : 1;
        });
    }
}
