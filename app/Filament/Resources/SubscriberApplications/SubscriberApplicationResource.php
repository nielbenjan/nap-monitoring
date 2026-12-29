<?php

namespace App\Filament\Resources\SubscriberApplications;

use App\Filament\Resources\Concerns\AuthorizesNetworkPermission;
use App\Filament\Resources\SubscriberApplications\Pages\ListSubscriberApplications;
use App\Filament\Resources\SubscriberApplications\Schemas\SubscriberApplicationForm;
use App\Filament\Resources\SubscriberApplications\Tables\SubscriberApplicationsTable;
use App\Models\SubscriberApplication;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SubscriberApplicationResource extends Resource
{
    use AuthorizesNetworkPermission;

    protected static string $requiredPermission = 'subscribers';

    protected static ?string $model = SubscriberApplication::class;

    protected static ?string $navigationLabel = 'Subscriber Applications';

    protected static ?int $navigationSort = 6;

    protected static ?string $modelLabel = 'Subscriber Application';

    protected static ?string $pluralModelLabel = 'Subscriber Applications';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function getNavigationBadge(): ?string
    {
        $pendingApplicationCount = static::getPendingApplicationCount();

        return $pendingApplicationCount > 0 ? (string) $pendingApplicationCount : null;
    }

    public static function getPendingApplicationCount(): int
    {
        return static::getEloquentQuery()
            ->whereIn('status', ['PENDING', 'UNDER_REVIEW'])
            ->count();
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'info';
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('assignedTo');
        $user = auth()->user();

        if ($user?->role === 'ADMIN' || ($user?->isStaff() && $user->hasPermission('subscribers'))) {
            return $query;
        }

        return $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return SubscriberApplicationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SubscriberApplicationsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubscriberApplications::route('/'),
        ];
    }
}
