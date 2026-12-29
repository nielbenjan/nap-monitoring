<?php

namespace App\Filament\Resources\Payments\Tables;

use App\Filament\Resources\Payments\Schemas\PaymentForm;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\PaymentWriter;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->extraAttributes(['class' => 'payment-list-table'])
            ->columns([
                TextColumn::make('payment_id')
                    ->label('Payment #')
                    ->searchable()
                    ->limit(16)
                    ->wrap(false)
                    ->extraCellAttributes(['class' => 'payment-number-cell'])
                    ->tooltip(fn (Payment $record): string => $record->payment_id)
                    ->width('15%'),
                TextColumn::make('invoice.invoice_number')
                    ->label('Invoice / subscriber')
                    ->limit(16)
                    ->wrap(false)
                    ->tooltip(fn (Payment $record): ?string => $record->invoice?->invoice_number)
                    ->description(fn (Payment $record): ?string => $record->invoice?->subscriber?->display_name)
                    ->searchable()
                    ->width('15%'),
                TextColumn::make('amount')->money('PHP')->sortable()->width('15%'),
                TextColumn::make('payment_date')->label('Date')->date()->sortable()->width('15%'),
                TextColumn::make('payment_method')->label('Method')->formatStateUsing(fn (string $state): string => match ($state) {
                    'bank_transfer' => 'Bank transfer',
                    'online' => 'Online payment',
                    default => ucfirst($state),
                })->width('15%'),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'completed' => 'success',
                    'pending' => 'warning',
                    'failed' => 'danger',
                    default => 'gray',
                })->width('15%'),
            ])
            ->filters([
                SelectFilter::make('invoice_id')
                    ->label('Invoice')
                    ->options(fn (): array => Invoice::query()->with('subscriber')->latest('invoice_date')->get()
                        ->mapWithKeys(fn (Invoice $invoice): array => [$invoice->getKey() => $invoice->invoice_number.' · '.($invoice->subscriber?->display_name ?? 'Subscriber')])
                        ->all())
                    ->searchable(),
                SelectFilter::make('status')->options([
                    'completed' => 'Completed',
                    'pending' => 'Pending',
                    'failed' => 'Failed',
                ]),
                Filter::make('payment_date_range')
                    ->label('Payment date')
                    ->form([
                        DatePicker::make('from')->label('From'),
                        DatePicker::make('to')->label('To'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('payment_date', '>=', $date))
                        ->when($data['to'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('payment_date', '<=', $date))),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make()
                        ->modal()
                        ->visible(fn (): bool => auth()->user()?->canPerform('payments', 'edit') ?? false)
                        ->schema(fn (Schema $schema): Schema => PaymentForm::configure($schema))
                        ->modalWidth('3xl')
                        ->extraModalWindowAttributes(['class' => 'structured-form-modal'])
                        ->stickyModalHeader()
                        ->stickyModalFooter()
                        ->using(fn (array $data, Payment $record): Payment => app(PaymentWriter::class)->update($record, $data, auth()->id())),
                    Action::make('archivePayment')
                        ->label('Archive payment')
                        ->visible(fn (): bool => auth()->user()?->canPerform('payments', 'archive') ?? false)
                        ->icon('heroicon-o-archive-box')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->modalDescription('Archiving a completed payment will restore the outstanding amount on its invoice. You can restore the payment from Archived records.')
                        ->action(function (Payment $record): void {
                            app(PaymentWriter::class)->archive($record);
                            Notification::make()->title('Payment archived and invoice balance updated.')->success()->send();
                        }),
                ])->label('Actions')->iconButton(),
            ])
            ->defaultSort('payment_id')
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(100)
            ->emptyStateHeading('No payments yet')
            ->stackedOnMobile();
    }
}
