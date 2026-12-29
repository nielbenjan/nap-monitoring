<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentWriter
{
    /** @param array<string, mixed> $data */
    public function create(array $data, ?string $userId): Payment
    {
        return DB::transaction(function () use ($data, $userId): Payment {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($data['invoice_id']);
            $amount = round((float) $data['amount'], 2);

            if ($invoice->status === 'cancelled') {
                throw ValidationException::withMessages(['invoice_id' => 'Payments cannot be recorded against a cancelled invoice.']);
            }

            if ($amount <= 0 || $amount > (float) $invoice->balance_due) {
                throw ValidationException::withMessages(['amount' => 'Enter an amount greater than zero and no more than the invoice balance.']);
            }

            $payment = Payment::query()->create([
                ...$data,
                'amount' => $amount,
                'user_id' => $userId,
            ]);

            if ($payment->status === 'completed') {
                $this->applyCompletedAmount($invoice, $amount);
            }

            return $payment;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(Payment $payment, array $data, ?string $userId): Payment
    {
        return DB::transaction(function () use ($payment, $data, $userId): Payment {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());
            $oldInvoice = Invoice::query()->lockForUpdate()->findOrFail($payment->invoice_id);
            $invoiceId = $data['invoice_id'] ?? $oldInvoice->getKey();
            $invoice = (string) $invoiceId === (string) $oldInvoice->getKey()
                ? $oldInvoice
                : Invoice::query()->lockForUpdate()->findOrFail($invoiceId);
            $oldCompletedAmount = $payment->status === 'completed' ? (float) $payment->amount : 0.0;
            $newAmount = round((float) $data['amount'], 2);
            $newCompletedAmount = ($data['status'] ?? $payment->status) === 'completed' ? $newAmount : 0.0;
            $otherPaidAmount = (float) $oldInvoice->amount_paid - $oldCompletedAmount;
            $invoicePaidAmount = $invoice->getKey() === $oldInvoice->getKey()
                ? $otherPaidAmount + $newCompletedAmount
                : (float) $invoice->amount_paid + $newCompletedAmount;

            if ($newAmount <= 0 || $invoicePaidAmount > (float) $invoice->total) {
                throw ValidationException::withMessages(['amount' => 'The completed payment amount cannot exceed the invoice balance.']);
            }
            if ($invoice->status === 'cancelled') {
                throw ValidationException::withMessages(['invoice_id' => 'Payments cannot be recorded against a cancelled invoice.']);
            }

            $payment->update([
                ...$data,
                'invoice_id' => $invoice->getKey(),
                'amount' => $newAmount,
                'updated_by' => $userId,
            ]);

            if ($invoice->getKey() !== $oldInvoice->getKey()) {
                $oldInvoice->forceFill(['amount_paid' => max(0, $otherPaidAmount)]);
                $this->synchronizeInvoiceStatus($oldInvoice);
            }
            $invoice->forceFill(['amount_paid' => max(0, $invoicePaidAmount)]);
            $this->synchronizeInvoiceStatus($invoice);

            return $payment;
        });
    }

    public function archive(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($payment->invoice_id);

            if ($payment->status === 'completed') {
                $invoice->forceFill(['amount_paid' => max(0, (float) $invoice->amount_paid - (float) $payment->amount)]);
                $this->synchronizeInvoiceStatus($invoice);
            }

            $payment->delete();
        });
    }

    public function restoreArchived(string $paymentId): void
    {
        DB::transaction(function () use ($paymentId): void {
            $payment = Payment::onlyTrashed()->lockForUpdate()->findOrFail($paymentId);
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($payment->invoice_id);

            if ($payment->status === 'completed' && (float) $payment->amount > (float) $invoice->balance_due) {
                throw ValidationException::withMessages(['archive' => 'This payment cannot be restored because the invoice balance has since been paid by another payment.']);
            }

            $payment->restore();

            if ($payment->status === 'completed') {
                $invoice->forceFill(['amount_paid' => (float) $invoice->amount_paid + (float) $payment->amount]);
                $this->synchronizeInvoiceStatus($invoice);
            }
        });
    }

    private function applyCompletedAmount(Invoice $invoice, float $amount): void
    {
        $invoice->forceFill(['amount_paid' => (float) $invoice->amount_paid + $amount]);
        $this->synchronizeInvoiceStatus($invoice);
    }

    private function synchronizeInvoiceStatus(Invoice $invoice): void
    {
        $isPaid = (float) $invoice->amount_paid >= (float) $invoice->total;
        $invoice->status = $isPaid
            ? 'paid'
            : ($invoice->due_date?->lt(today()) ? 'overdue' : 'sent');
        $invoice->save();
    }
}
