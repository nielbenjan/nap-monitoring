<?php

namespace App\Filament\Resources\Packages\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class PackageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Package details')
                    ->description('Set the package name, speed, reference price, and availability.')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label('Package name')
                                ->live(debounce: 300)
                                ->required()
                                ->maxLength(255),
                            TextInput::make('speed')
                                ->live(debounce: 300)
                                ->required()
                                ->maxLength(255),
                            TextInput::make('price')
                                ->label('Reference price')
                                ->live(debounce: 300)
                                ->required()
                                ->numeric()
                                ->minValue(0)
                                ->prefix('₱')
                                ->helperText('Catalog reference only; billing is not handled here.'),
                            Textarea::make('description')
                                ->live(debounce: 300)
                                ->default(null)
                                ->columnSpanFull(),
                            Toggle::make('status')
                                ->label('Active')
                                ->live()
                                ->default(true)
                                ->required(),
                        ]),
                    ]),
                Placeholder::make('package_preview')
                    ->label('Package Preview')
                    ->content(function (Get $get): HtmlString {
                        $name = trim((string) $get('name'));
                        $speed = trim((string) $get('speed'));
                        $price = trim((string) $get('price'));
                        $description = trim((string) $get('description'));
                        $active = (bool) $get('status');

                        if ($name === '' && $speed === '' && $price === '' && $description === '') {
                            return new HtmlString('<div class="package-preview-empty"><span class="package-preview-empty-icon" aria-hidden="true">▣</span><p>Fill in the fields above to see a preview.</p></div>');
                        }

                        $details = array_filter([
                            $speed !== '' ? '<div class="package-preview-detail"><span>Speed</span><strong>'.e($speed).'</strong></div>' : null,
                            $price !== '' ? '<div class="package-preview-detail"><span>Reference price</span><strong>₱'.e(number_format((float) $price, 2)).'</strong></div>' : null,
                        ]);

                        return new HtmlString('<div class="package-preview-card"><div class="package-preview-card-heading"><div><span class="package-preview-eyebrow">PACKAGE PREVIEW</span><strong>'.e($name !== '' ? $name : 'Package name').'</strong></div><span class="package-preview-status '.($active ? 'is-active' : 'is-inactive').'">'.($active ? 'ACTIVE' : 'INACTIVE').'</span></div>'.($details !== [] ? '<div class="package-preview-details">'.implode('', $details).'</div>' : '').($description !== '' ? '<p class="package-preview-description">'.e($description).'</p>' : '').'</div>');
                    })
                    ->extraAttributes(['class' => 'package-preview']),
            ]);
    }
}
