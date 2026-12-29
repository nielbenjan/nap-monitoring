<?php

namespace App\Filament\Pages;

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
use App\Http\Controllers\ArchiveController;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;

class ArchiveRecords extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'archive';

    protected static ?string $title = 'Archived records';

    protected string $view = 'filament.pages.archive-records';

    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getViewData(): array
    {
        return [
            ...app(ArchiveController::class)->getArchiveData(request()),
            'archivePageUrl' => static::getUrl(panel: Filament::getCurrentPanel()->getId()),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Back')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(fn (): string => $this->getReturnUrl()),
        ];
    }

    private function getReturnUrl(): string
    {
        $panelId = Filament::getCurrentPanel()->getId();
        $archivePath = parse_url(static::getUrl(panel: $panelId), PHP_URL_PATH);
        $returnUrl = request()->query('return');

        if (is_string($returnUrl) && $this->isSafeReturnUrl($returnUrl, $archivePath)) {
            return $returnUrl;
        }

        $previousUrl = url()->previous();
        $previousPath = parse_url($previousUrl, PHP_URL_PATH);

        if ($this->isSafeReturnUrl($previousUrl, $archivePath) && ! in_array($previousPath, ['/admin', '/staff'], true)) {
            return $previousUrl;
        }

        $resource = match (request()->query('type', 'all')) {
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

        return $resource::getUrl(panel: $panelId);
    }

    private function isSafeReturnUrl(string $url, ?string $archivePath): bool
    {
        $parts = parse_url($url);

        if (! is_array($parts)) {
            return false;
        }

        $path = $parts['path'] ?? null;

        return isset($parts['host'])
            && strcasecmp($parts['host'], request()->getHost()) === 0
            && (! isset($parts['scheme']) || strcasecmp($parts['scheme'], request()->getScheme()) === 0)
            && (! isset($parts['port']) || $parts['port'] === request()->getPort())
            && $path !== $archivePath
            && ! str_starts_with($path ?? '', '/archive')
            && ! str_starts_with($path ?? '', '/livewire');
    }

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user !== null && ($user->role === 'ADMIN' || $user->isStaff());
    }
}
