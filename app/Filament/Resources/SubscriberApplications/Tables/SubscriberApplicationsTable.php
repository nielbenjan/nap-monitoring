<?php

namespace App\Filament\Resources\SubscriberApplications\Tables;

use App\Models\SubscriberApplication;
use App\Models\User;
use App\Services\SubscriberApplicationReviewService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class SubscriberApplicationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference_no')->label('Reference')->searchable()->sortable(),
                TextColumn::make('display_name')->label('Subscriber')->searchable(['first_name', 'last_name']),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('plan')->wrap()->searchable(),
                TextColumn::make('document_paths')
                    ->label('Application files')
                    ->formatStateUsing(function (?array $state, SubscriberApplication $record): string {
                        $links = [];

                        foreach (['address_sketch' => 'Address sketch', 'identity_files' => 'Proof of identity', 'billing_files' => 'Proof of billing'] as $group => $label) {
                            foreach ($state[$group] ?? [] as $index => $path) {
                                if (! is_string($path)) {
                                    continue;
                                }

                                $url = route('subscriber-applications.documents.download', [$record, $group, $index]);
                                $links[] = '<a href="'.e($url).'">'.e($label.' '.($index + 1)).'</a>';
                            }
                        }

                        if ($record->signature_path) {
                            $url = route('subscriber-applications.signature.download', $record);
                            $links[] = '<a href="'.e($url).'">Signed form</a>';
                        }

                        return $links === [] ? 'No files' : implode('<br>', $links);
                    })
                    ->html(),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'APPROVED' => 'success',
                    'REJECTED' => 'danger',
                    'UNDER_REVIEW' => 'warning',
                    default => 'gray',
                }),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'PENDING' => 'Pending',
                    'UNDER_REVIEW' => 'Under review',
                    'APPROVED' => 'Approved',
                    'REJECTED' => 'Rejected',
                ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()
                        ->label('View application')
                        ->icon('heroicon-o-eye')
                        ->modalWidth('5xl')
                        ->modalHeading(fn (SubscriberApplication $record): string => 'Application '.$record->reference_no)
                        ->infolist([
                            Section::make('Application overview')
                                ->schema([
                                    TextEntry::make('reference_no')->label('Reference number')->copyable()->weight('bold'),
                                    TextEntry::make('status')
                                        ->badge()
                                        ->color(fn (string $state): string => match ($state) {
                                            'APPROVED' => 'success',
                                            'REJECTED' => 'danger',
                                            'UNDER_REVIEW' => 'warning',
                                            default => 'gray',
                                        }),
                                    TextEntry::make('created_at')->label('Submitted')->dateTime('M j, Y g:i A'),
                                ])
                                ->columns(2),
                            Section::make('Subscriber information')
                                ->schema([
                                    TextEntry::make('display_name')->label('Subscriber')->weight('bold'),
                                    TextEntry::make('birthdate')->date('M j, Y')->placeholder('Not provided'),
                                    TextEntry::make('phone')->label('Phone')->placeholder('Not provided'),
                                    TextEntry::make('email')->label('Email')->placeholder('Not provided'),
                                    TextEntry::make('barangay')
                                        ->state(fn (SubscriberApplication $record): string => (string) (data_get($record->application_data, 'address_barangay') ?: $record->barangay))
                                        ->placeholder('Not provided'),
                                    TextEntry::make('city')->label('City')->placeholder('Not provided'),
                                    TextEntry::make('province')->placeholder('Not provided'),
                                ])
                                ->columns(2),
                            Section::make('Service and applicant details')
                                ->schema([
                                    TextEntry::make('plan')->placeholder('Not provided')->columnSpanFull(),
                                    TextEntry::make('cable_upgrade')->label('Cable upgrade')->placeholder('None selected'),
                                    TextEntry::make('hd_resolution')->label('HD resolution')->placeholder('No upgrade selected'),
                                    TextEntry::make('employment_status')->label('Employment status')->placeholder('Not provided'),
                                    TextEntry::make('housing_status')->label('Housing status')->placeholder('Not provided'),
                                ])
                                ->columns(2),
                            Section::make('Uploaded documents')
                                ->schema([
                                    ViewEntry::make('document_paths')
                                        ->hiddenLabel()
                                        ->view('filament.infolists.subscriber-application-documents'),
                                ]),
                            Section::make('Additional application details')
                                ->schema([
                                    KeyValueEntry::make('application_data')
                                        ->label('Applicant responses')
                                        ->keyLabel('Question')
                                        ->valueLabel('Response')
                                        ->placeholder('No additional details were submitted.'),
                                ])
                                ->collapsible()
                                ->collapsed(),
                        ]),
                    Action::make('under_review')
                        ->label('Mark under review')
                        ->icon('heroicon-o-clock')
                        ->visible(fn (SubscriberApplication $record): bool => $record->status === 'PENDING'
                            && (auth()->user()?->canPerform('subscribers', 'edit') ?? false))
                        ->action(function (SubscriberApplication $record): void {
                            $record->update([
                                'status' => 'UNDER_REVIEW',
                                'reviewed_at' => now(),
                                'reviewed_by' => auth()->id(),
                            ]);
                        }),
                    Action::make('approve')
                        ->label('Approve')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalSubmitActionLabel('Confirm approval')
                        ->visible(fn (SubscriberApplication $record): bool => in_array($record->status, ['PENDING', 'UNDER_REVIEW'], true)
                            && auth()->user()?->role === 'ADMIN')
                        ->action(function (SubscriberApplication $record): void {
                            $reviewer = auth()->user();
                            abort_unless($reviewer instanceof User, 403);

                            try {
                                $emailSent = app(SubscriberApplicationReviewService::class)->approve($record, $reviewer);
                            } catch (ValidationException $exception) {
                                Notification::make()
                                    ->title('Application could not be approved')
                                    ->body((string) collect($exception->errors())->flatten()->first())
                                    ->danger()
                                    ->persistent()
                                    ->send();

                                return;
                            } catch (Throwable $exception) {
                                Log::error('Subscriber application approval failed.', [
                                    'application_id' => $record->getKey(),
                                    'exception' => $exception::class,
                                ]);

                                Notification::make()
                                    ->title('Application could not be approved')
                                    ->body('The application was not changed. Please try again or contact the system administrator.')
                                    ->danger()
                                    ->persistent()
                                    ->send();

                                return;
                            }

                            if ($emailSent) {
                                Notification::make()
                                    ->title('Application approved')
                                    ->body('The subscriber account was created and the approval email was sent.')
                                    ->success()
                                    ->send();

                                return;
                            }

                            Notification::make()
                                ->title('Application approved; email could not be sent')
                                ->body('The approval and subscriber account were saved. Check the mail settings or send the subscriber a password reset link.')
                                ->warning()
                                ->persistent()
                                ->send();
                        }),
                    Action::make('reject')
                        ->label('Reject')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->visible(fn (SubscriberApplication $record): bool => in_array($record->status, ['PENDING', 'UNDER_REVIEW'], true)
                            && auth()->user()?->role === 'ADMIN')
                        ->schema([
                            Textarea::make('review_notes')
                                ->label('Reason for rejection')
                                ->required()
                                ->maxLength(2000)
                                ->rows(5),
                        ])
                        ->action(function (SubscriberApplication $record, array $data): void {
                            $reviewer = auth()->user();
                            abort_unless($reviewer instanceof User, 403);

                            app(SubscriberApplicationReviewService::class)->reject($record, $reviewer, $data['review_notes']);
                        })
                        ->successNotificationTitle('Application rejected and email sent.'),
                ])
                    ->label('Actions')
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->iconButton(),
            ])
            ->recordActionsColumnLabel('Actions')
            ->toolbarActions([
                BulkActionGroup::make([]),
            ])
            ->paginationPageOptions([10, 25, 50, 100])
            ->defaultPaginationPageOption(100)
            ->defaultSort('first_name');
    }
}
