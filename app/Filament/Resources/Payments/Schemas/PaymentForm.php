<?php

namespace App\Filament\Resources\Payments\Schemas;

use App\Models\Invoice;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class PaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Payment details')
                ->description('Select an invoice and record how and when it was paid.')
                ->schema([
                    Grid::make(2)->schema([
                        Select::make('invoice_id')
                            ->label('Invoice')
                            ->options(fn (): array => Invoice::query()
                                ->with('subscriber')
                                ->latest('invoice_date')
                                ->get()
                                ->mapWithKeys(fn (Invoice $invoice): array => [
                                    $invoice->getKey() => $invoice->invoice_number.' · '.($invoice->subscriber?->display_name ?? 'Subscriber').' · Balance ₱'.number_format((float) $invoice->balance_due, 2),
                                ])->all())
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (mixed $state, Set $set): void {
                                $invoice = filled($state) ? Invoice::query()->find($state) : null;
                                if ($invoice) {
                                    $set('amount', number_format(max(0, (float) $invoice->balance_due), 2, '.', ''));
                                }
                            }),
                        TextInput::make('amount')
                            ->numeric()
                            ->minValue(0.01)
                            ->step('0.01')
                            ->prefix('₱')
                            ->required()
                            ->helperText(fn (Get $get): ?string => filled($get('invoice_id'))
                                ? 'Outstanding balance: ₱'.number_format((float) (Invoice::query()->find($get('invoice_id'))?->balance_due ?? 0), 2)
                                : null),
                        DatePicker::make('payment_date')->label('Payment date')->default(today())->required(),
                        Select::make('payment_method')
                            ->label('Payment method')
                            ->options([
                                'cash' => 'Cash',
                                'bank_transfer' => 'Bank transfer',
                                'online' => 'Online payment',
                                'other' => 'Other',
                            ])
                            ->default('cash')
                            ->required(),
                        Select::make('status')
                            ->options([
                                'completed' => 'Completed',
                                'pending' => 'Pending',
                                'failed' => 'Failed',
                            ])
                            ->default('completed')
                            ->required(),
                        TextInput::make('reference_number')->label('Reference number')->maxLength(255),
                    ]),
                ]),
            Section::make('Notes')
                ->schema([
                    Textarea::make('notes')->label('Notes')->rows(3)->columnSpanFull(),
                ]),
        ]);
    }
}
