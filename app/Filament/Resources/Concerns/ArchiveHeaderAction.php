<?php

namespace App\Filament\Resources\Concerns;

use App\Filament\Pages\ArchiveRecords;
use App\Filament\Resources\Devices\DeviceResource;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Lcps\LcpResource;
use App\Filament\Resources\Modems\ModemResource;
use App\Filament\Resources\Naps\NapResource;
use App\Filament\Resources\Olts\OltResource;
use App\Filament\Resources\Packages\PackageResource;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Resources\Subscribers\SubscriberResource;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\Action;
use Filament\Facades\Filament;

class ArchiveHeaderAction
{
    public static function make(string $type = 'all'): Action
    {
        $panelId = Filament::getCurrentPanel()->getId();
        $returnResource = match ($type) {
            'olts' => OltResource::class,
            'lcps' => LcpResource::class,
            'naps' => NapResource::class,
            'modems' => ModemResource::class,
            'subscribers' => SubscriberResource::class,
            'packages' => PackageResource::class,
            'invoices' => InvoiceResource::class,
            'payments' => PaymentResource::class,
            'users' => UserResource::class,
            default => DeviceResource::class,
        };

        return Action::make('archive')
            ->label('Archive')
            ->icon('heroicon-o-archive-box')
            ->color('gray')
            ->visible(function () use ($type): bool {
                $user = auth()->user();
                if (! $user) {
                    return false;
                }

                return $user->role === 'ADMIN'
                    || ($type !== 'all' && $user->canPerform($type, 'archive'));
            })
            ->url(ArchiveRecords::getUrl(
                parameters: [
                    'type' => $type,
                    'return' => $returnResource::getUrl(panel: $panelId),
                ],
                panel: $panelId,
            ));
    }
}
