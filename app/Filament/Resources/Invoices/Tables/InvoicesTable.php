<?php

namespace App\Filament\Resources\Invoices\Tables;

use App\Filament\Resources\Invoices\Schemas\InvoiceForm;
use App\Mail\SubscriberInvoiceMail;
use App\Models\Invoice;
use App\Models\Subscriber;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Mail;
use Throwable;

class InvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->extraAttributes(['class' => 'invoice-list-table'])
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('Invoice #')
                    ->limit(16)
                    ->wrap(false)
                    ->extraCellAttributes(['class' => 'invoice-number-cell'])
                    ->tooltip(fn (Invoice $record): string => $record->invoice_number)
                    ->searchable()
                    ->width('15%'),
                TextColumn::make('subscriber.display_name')->label('Subscriber')->searchable()->wrap(false)->width('15%'),
                TextColumn::make('invoice_date')->label('Issued')->date()->sortable()->width('15%'),
                TextColumn::make('due_date')->label('Due date')->date()->sortable()->width('15%'),
                TextColumn::make('total')->money('PHP')->sortable()->width('15%'),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'paid' => 'success',
                    'cancelled' => 'gray',
                    default => 'warning',
                })->width('15%'),
                TextColumn::make('emailed_at')
                    ->label('Last emailed')
                    ->dateTime()
                    ->placeholder('Not sent')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options(['draft' => 'Draft', 'sent' => 'Sent', 'paid' => 'Paid', 'overdue' => 'Overdue', 'cancelled' => 'Cancelled']),
                SelectFilter::make('subscriber_id')
                    ->label('Subscriber')
                    ->options(fn (): array => Subscriber::query()->orderBy('subscriber_name')->get()
                        ->mapWithKeys(fn (Subscriber $subscriber): array => [$subscriber->getKey() => $subscriber->display_name])
                        ->all())
                    ->searchable(),
                Filter::make('invoice_date_range')
                    ->label('Invoice date')
                    ->form([
                        DatePicker::make('from')->label('Date from'),
                        DatePicker::make('to')->label('Date to'),
                    ])
                    ->query(fn ($query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($query, $date) => $query->whereDate('invoice_date', '>=', $date))
                        ->when($data['to'] ?? null, fn ($query, $date) => $query->whereDate('invoice_date', '<=', $date))),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()
                        ->modal()
                        ->visible(fn (): bool => auth()->user()?->canPerform('invoices', 'edit') ?? false)
                        ->schema(fn (Schema $schema): Schema => InvoiceForm::configure($schema))
                        ->modalWidth('5xl')
                        ->extraModalWindowAttributes(['class' => 'structured-form-modal'])
                        ->stickyModalHeader()
                        ->stickyModalFooter()
                        ->mutateDataUsing(fn (array $data): array => [...$data, 'updated_by' => auth()->id()]),
                    Action::make('sendInvoice')
                        ->label('Email invoice')
                        ->visible(fn (Invoice $record): bool => (auth()->user()?->canPerform('invoices', 'edit') ?? false) && filled($record->subscriber?->subscriber_email))
                        ->icon('heroicon-o-envelope')
                        ->requiresConfirmation()
                        ->modalDescription(fn (Invoice $record): string => 'Send this invoice to '.($record->subscriber?->subscriber_email ?: 'the subscriber email address').'?')
                        ->action(function (Invoice $record): void {
                            try {
                                Mail::mailer('phpmailer')
                                    ->to($record->subscriber->subscriber_email)
                                    ->send(new SubscriberInvoiceMail($record));
                                $record->update([
                                    'emailed_at' => now(),
                                    'status' => $record->status === 'draft' ? 'sent' : $record->status,
                                    'updated_by' => auth()->id(),
                                ]);
                                Notification::make()->title('Invoice emailed to subscriber.')->success()->send();
                            } catch (Throwable $exception) {
                                report($exception);
                                Notification::make()->title('Invoice email could not be sent. Check the PHPMailer settings.')->danger()->send();
                            }
                        }),
                ])->label('Actions')->iconButton(),
            ])
            ->paginationPageOptions([10, 25, 50, 100])
            ->defaultPaginationPageOption(100)
            ->defaultSort('invoice_number')
            ->stackedOnMobile();
    }
}
