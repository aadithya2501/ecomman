<?php

namespace App\Actions\Businesses;

use App\Actions\Catalogue\ApplyCatalogPreset;
use App\Actions\Staff\AddStaffMember;
use App\Models\Business;
use Illuminate\Support\Facades\DB;

/** Creates a shop from its type preset together with its owner, all or nothing. */
final class OnboardShop
{
    public function __construct(
        private CreateBusiness $createBusiness,
        private SetupDefaultRoles $setupRoles,
        private AddStaffMember $addStaff,
        private ApplyCatalogPreset $applyCatalogPreset,
    ) {}

    /**
     * @param  array{name: string, business_type: string, gstin?: ?string, phone?: ?string, accent_color?: ?string}  $shop
     * @param  array{name: string, email: string, password?: ?string}  $owner
     */
    public function handle(array $shop, array $owner): Business
    {
        return DB::transaction(function () use ($shop, $owner) {
            $business = $this->createBusiness->handle(
                $shop['name'],
                $shop['business_type'],
                array_filter(array_intersect_key($shop, array_flip(['gstin', 'phone', 'accent_color'])), filled(...)),
            );

            $this->setupRoles->handle($business);
            $this->applyCatalogPreset->handle($business);
            $this->addStaff->handle($business, [
                'name' => $owner['name'] ?? '',
                'email' => (string) ($owner['email'] ?? ''),
                'password' => $owner['password'] ?? null,
                'role' => 'owner',
            ]);

            return $business;
        });
    }
}
