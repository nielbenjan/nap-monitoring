<?php

namespace App\Support;

class RolePermissionCatalog
{
    /** @return array<string, string> */
    public static function pagesFor(string $roleKey): array
    {
        if ($roleKey === 'SUBSCRIBER') {
            return [
                'subscriber_dashboard' => 'Dashboard',
                'subscriber_packages' => 'Packages',
                'subscriber_profile' => 'Profile & settings',
            ];
        }

        return [
            'olts' => 'OLT management',
            'lcps' => 'LCP management',
            'naps' => 'NAP management',
            'modems' => 'Modem management',
            'subscribers' => 'Subscribers',
            'invoices' => 'Invoices',
            'payments' => 'Payments',
        ];
    }

    /** @return array<string, string> */
    public static function actionsFor(string $page): array
    {
        return match ($page) {
            'subscriber_dashboard' => ['view' => 'View only', 'create' => 'Report a payment'],
            'subscriber_profile' => ['view' => 'View only', 'edit' => 'Edit'],
            'subscriber_packages' => ['view' => 'View only', 'create' => 'Add', 'edit' => 'Edit'],
            default => ['view' => 'View only', 'create' => 'Add', 'edit' => 'Edit', 'archive' => 'Archive'],
        };
    }

    /** @param array<mixed> $permissions
     * @return list<string>
     */
    public static function normalize(string $roleKey, array $permissions): array
    {
        $normalized = [];
        foreach (self::pagesFor($roleKey) as $page => $_label) {
            $actions = self::actionsFor($page);
            if (in_array($page, $permissions, true)) {
                foreach (array_keys($actions) as $action) {
                    $normalized[] = $page.':'.$action;
                }

                continue;
            }

            $selected = [];
            foreach (array_keys($actions) as $action) {
                if (in_array($page.':'.$action, $permissions, true)) {
                    $selected[] = $action;
                }
            }
            if (collect($selected)->contains(fn (string $action): bool => $action !== 'view') && isset($actions['view'])) {
                array_unshift($selected, 'view');
            }
            foreach (array_unique($selected) as $action) {
                $normalized[] = $page.':'.$action;
            }
        }

        if ($roleKey !== 'SUBSCRIBER') {
            foreach (['modems' => ['lcps', 'naps', 'subscribers'], 'invoices' => ['subscribers'], 'payments' => ['subscribers']] as $page => $legacyAliases) {
                $hasExplicitRules = collect($permissions)->contains(fn ($permission): bool => is_string($permission) && str_starts_with($permission, $page.':'));
                if (! $hasExplicitRules && collect($legacyAliases)->contains(fn (string $alias): bool => in_array($alias, $permissions, true))) {
                    foreach (array_keys(self::actionsFor($page)) as $action) {
                        $normalized[] = $page.':'.$action;
                    }
                }
            }
        }

        return array_values(array_unique($normalized));
    }

    /** @return list<string> */
    public static function validTokens(string $roleKey): array
    {
        $tokens = [];
        foreach (self::pagesFor($roleKey) as $page => $_label) {
            foreach (array_keys(self::actionsFor($page)) as $action) {
                $tokens[] = $page.':'.$action;
            }
            $tokens[] = $page; // Accept legacy permission tokens while existing clients transition.
        }

        return $tokens;
    }
}
