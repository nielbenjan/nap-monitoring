<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Subscriber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InvoiceWriter
{
    /** @param array<string, mixed> $data */
    public function create(array $data, ?string $userId): Invoice
    {
        return DB::transaction(function () use ($data, $userId): Invoice {
            $subscriber = Subscriber::query()->with('package')->findOrFail($data['subscriber_id']);
            $items = collect($data['items'] ?? [])->map(fn (array $item): array => [
                'description' => trim($item['description']),
                'quantity' => (int) $item['quantity'],
                'unit_price' => (float) $item['unit_price'],
            ]);
            $subtotal = $items->sum(fn (array $item): float => $item['quantity'] * $item['unit_price']);
            $discount = max(0, (float) ($data['discount'] ?? 0));
            $tax = max(0, (float) ($data['tax'] ?? 0));

            $invoice = Invoice::query()->create([
                'subscriber_id' => $subscriber->getKey(),
                'invoice_number' => 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::ulid()),
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'],
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'total' => max(0, $subtotal + $tax - $discount),
                'amount_paid' => 0,
                'package_name' => $subscriber->package?->name,
                'package_speed' => $subscriber->package?->speed,
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
                'user_id' => $userId,
            ]);

            foreach ($items as $item) {
                $invoice->items()->create([
                    ...$item,
                    'total' => round($item['quantity'] * $item['unit_price'], 2),
                ]);
            }

            return $invoice;
        });
    }
}
