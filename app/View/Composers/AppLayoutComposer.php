<?php

namespace App\View\Composers;

use App\Support\Tenancy\CurrentBusiness;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/** Supplies the admin layout with the current shop, user, theme and menu. */
final class AppLayoutComposer
{
    public function __construct(private CurrentBusiness $current) {}

    public function compose(View $view): void
    {
        $user = auth()->user();
        $business = $this->current->get();

        $nav = collect(config($business ? 'navigation' : 'platform_navigation'))
            ->filter(fn (array $item) => Route::has($item['route'])
                && ($item['permission'] === null || $user?->can($item['permission'])))
            ->values();

        $roleKey = $business ? $user?->roleIn($business) : null;

        $view->with([
            'currentBusiness' => $business,
            'theme' => in_array($user?->theme, ['light', 'dark', 'system'], true) ? $user->theme : 'system',
            'palette' => array_key_exists((string) $user?->palette, config('palettes')) ? $user->palette : 'classic',
            'navItems' => $nav,
            'roleLabel' => $roleKey ? __(config("kada_permissions.labels.{$roleKey}")) : null,
            'viewingAsAdmin' => $business && $user?->is_super_admin
                && ! $user->businesses()->whereKey($business->id)->exists(),
            'switchableBusinesses' => $user && ! $user->is_super_admin
                ? $user->activeBusinesses()->orderBy('businesses.name')->get(['businesses.id', 'businesses.name', 'businesses.accent_color', 'businesses.business_type'])
                : collect(),
        ]);
    }
}
