<?php

namespace App\Filament\Resources\Invoices\Schemas;

use App\Models\Subscriber;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class InvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components(self::components());
    }

    /** @return array<int, Component> */
    public static function components(): array
    {
        return [
            Section::make('Invoice details')
                ->description('Choose the subscriber and set the invoice schedule.')
                ->schema([
                    Select::make('subscriber_id')
                        ->label('Subscriber')
                        ->options(fn (): array => Subscriber::query()->orderBy('subscriber_name')->get()
                            ->mapWithKeys(fn (Subscriber $subscriber): array => [
                                $subscriber->getKey() => $subscriber->display_name.' · '.($subscriber->account_no ?? 'No account number'),
                            ])->all())
                        ->searchable()
                        ->preload()
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (mixed $state, Set $set): void {
                            $subscriber = filled($state) ? Subscriber::query()->with('package')->find($state) : null;
                            if (! $subscriber?->package) {
                                return;
                            }

                            $set('items', [[
                                'description' => $subscriber->package->name.' · '.$subscriber->package->speed,
                                'quantity' => 1,
                                'unit_price' => (float) $subscriber->package->price,
                            ]]);
                        }),
                    DatePicker::make('invoice_date')->label('Invoice date')->default(today())->required(),
                    DatePicker::make('due_date')->label('Due date')->default(today()->addDays(7))->required(),
                ])
                ->columns(2),
            Section::make('Invoice items')
                ->description('Add the charges that make up this invoice.')
                ->schema([
                    Repeater::make('items')
                        ->label('Invoice items')
                        ->schema([
                            TextInput::make('description')->required()->maxLength(255),
                            TextInput::make('quantity')->numeric()->integer()->minValue(1)->default(1)->required()->live(onBlur: true),
                            TextInput::make('unit_price')->label('Unit price')->numeric()->minValue(0)->prefix('₱')->required()->live(onBlur: true),
                        ])
                        ->columns(3)
                        ->defaultItems(1)
                        ->minItems(1)
                        ->addActionLabel('Add item')
                        ->addAction(fn (Action $action): Action => $action->icon('heroicon-o-plus'))
                        ->columnSpanFull(),
                ]),
            Section::make('Adjustments and notes')
                ->schema([
                    Grid::make(3)->schema([
                        TextInput::make('discount')->label('Discount')->numeric()->minValue(0)->default(0)->prefix('₱')->required()->live(onBlur: true),
                        TextInput::make('tax')->label('Tax')->numeric()->minValue(0)->default(0)->prefix('₱')->required()->live(onBlur: true),
                        Placeholder::make('total_preview')
                            ->label('Total')
                            ->content(function (Get $get): string {
                                $subtotal = collect($get('items') ?? [])->sum(fn (array $item): float => (float) ($item['quantity'] ?? 0) * (float) ($item['unit_price'] ?? 0));

                                return '₱'.number_format(max(0, $subtotal + (float) ($get('tax') ?? 0) - (float) ($get('discount') ?? 0)), 2);
                            }),
                    ]),
                    Textarea::make('notes')->label('Notes')->rows(3)->columnSpanFull(),
                ]),
        ];
    }
}
