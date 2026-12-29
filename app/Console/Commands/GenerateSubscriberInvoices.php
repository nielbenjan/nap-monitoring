<?php

namespace App\Console\Commands;

use App\Services\SubscriberInvoiceGenerator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('invoices:generate')]
#[Description('Generate invoices for subscribers with automatic billing due today.')]
class GenerateSubscriberInvoices extends Command
{
    public function handle(SubscriberInvoiceGenerator $generator): int
    {
        $count = $generator->generateDueInvoices();
        $this->info("Generated {$count} subscriber invoice(s).");

        return self::SUCCESS;
    }
}
