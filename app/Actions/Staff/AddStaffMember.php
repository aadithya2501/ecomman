<?php

namespace App\Actions\Staff;

use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AddStaffMember
{
    /**
     * Adds a person to the shop with a role. An existing account (matched by
     * email) is attached as-is: their name and password are not changed.
     *
     * @param  array{name: string, email: string, password?: ?string, role: string}  $data
     */
    public function handle(Business $business, array $data): User
    {
        return DB::transaction(function () use ($business, $data) {
            $email = Str::lower(trim($data['email']));

            if ($email === '') {
                throw ValidationException::withMessages(['email' => __('An email address is required.')]);
            }
            $user = User::whereRaw('lower(email) = ?', [$email])->first();

            if ($user && $business->users()->whereKey($user->id)->exists()) {
                throw ValidationException::withMessages(['email' => __('This person is already on your staff.')]);
            }

            // Someone removed earlier comes back with the role chosen now.
            if ($user && $business->removedUsers()->whereKey($user->id)->exists()) {
                $business->allMembers()->updateExistingPivot($user->id, ['removed_at' => null, 'is_active' => true]);
                $user->assignRoleIn($business, $data['role']);

                return $user;
            }

            if ($user === null) {
                if (blank($data['password'] ?? null)) {
                    throw ValidationException::withMessages(['password' => __('Set a password for this new account.')]);
                }

                $user = User::create(['name' => $data['name'], 'email' => $email, 'password' => $data['password']]);
            }

            $business->users()->attach($user, ['is_active' => true]);
            $user->assignRoleIn($business, $data['role']);

            return $user;
        });
    }
}
