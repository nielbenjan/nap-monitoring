<?php

namespace App\Filament\Resources\SubscriberApplications\Schemas;

use App\Filament\Resources\Concerns\LiveFormPreview;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SubscriberApplicationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Personal details')
                    ->description('Enter the applicant’s contact and identity information.')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('first_name')->label('First name')->required()->maxLength(32),
                            TextInput::make('last_name')->label('Last name')->required()->maxLength(32),
                            TextInput::make('middle_name')->label('Middle name')->maxLength(32),
                            Select::make('name_suffix')->label('Suffix')->options(config('name_suffixes'))->placeholder('None')->native(false),
                            DatePicker::make('birthdate')->required()->maxDate(today()),
                            TextInput::make('phone')
                                ->required()
                                ->rules(['regex:/^[0-9]{11}$/'])
                                ->inputMode('numeric')
                                ->placeholder('09XXXXXXXXX')
                                ->maxLength(11),
                            TextInput::make('email')
                                ->email()
                                ->required()
                                ->maxLength(100)
                                ->rules([
                                    Rule::unique('users', 'email'),
                                    Rule::unique('subscribers', 'subscriber_email'),
                                    Rule::unique('subscriber_applications', 'email')->where(fn ($query) => $query->whereIn('status', ['PENDING', 'UNDER_REVIEW'])),
                                ])
                                ->columnSpanFull(),
                        ]),
                    ])
                    ->columns(1),
                Section::make('Address and plan')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('barangay')->required()->maxLength(100),
                            TextInput::make('city')->required()->maxLength(100),
                            TextInput::make('province')->maxLength(100),
                            TextInput::make('plan')->label('Plan')->required()->maxLength(255),
                            TextInput::make('cable_upgrade')->label('Cable upgrade')->maxLength(255),
                            TextInput::make('hd_resolution')->label('HD resolution')->maxLength(255),
                        ]),
                    ])
                    ->columns(1),
                Section::make('Employment and housing')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('employment_status')
                                ->options(['Employed' => 'Employed', 'Self Employed' => 'Self employed', 'Unemployed' => 'Unemployed'])
                                ->required()
                                ->native(false),
                            Select::make('housing_status')
                                ->options(['Rented' => 'Rented', 'Owned' => 'Owned'])
                                ->required()
                                ->native(false),
                        ]),
                    ])
                    ->columns(1),
                Section::make('Application details')
                    ->schema([
                        KeyValue::make('application_data')
                            ->label('Additional applicant responses')
                            ->keyLabel('Application detail')
                            ->valueLabel('Applicant response')
                            ->addActionLabel('Add detail')
                            ->addAction(fn (Action $action): Action => $action->icon('heroicon-o-plus'))
                            ->default([])
                            ->reorderable(false),
                        Textarea::make('review_notes')
                            ->label('Internal review notes')
                            ->rows(3)
                            ->maxLength(2000),
                    ]),
                LiveFormPreview::make(['first_name' => 'First name', 'last_name' => 'Last name', 'phone' => 'Phone', 'email' => 'Email', 'barangay' => 'Barangay', 'city' => 'City', 'province' => 'Province', 'plan' => 'Plan']),
            ]);
    }

    public static function createData(array $data): array
    {
        return [
            ...$data,
            'reference_no' => 'APP-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
            'status' => 'PENDING',
            'application_data' => $data['application_data'] ?? [],
            'document_paths' => null,
            'signature_path' => null,
            'reviewed_at' => null,
            'reviewed_by' => null,
            'assigned_to' => null,
        ];
    }
}
