<?php

namespace App\Http\Controllers;

use App\Actions\Staff\AddStaffMember;
use App\Actions\Staff\RemoveStaffMember;
use App\Actions\Staff\UpdateStaffMember;
use App\Http\Requests\StoreStaffRequest;
use App\Http\Requests\UpdateStaffRequest;
use App\Models\Business;
use App\Models\User;
use App\Support\Tenancy\CurrentBusiness;
use App\Support\Tenancy\ShopRoles;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class StaffController extends Controller
{
    public function __construct(private CurrentBusiness $current) {}

    public function index(): View
    {
        return view('staff.index', [
            'staff' => $this->business()->users()->orderBy('name')->get(),
            'removed' => $this->business()->removedUsers()->orderBy('name')->get(),
            'roles' => ShopRoles::forBusiness($this->business()),
        ]);
    }

    public function create(): View
    {
        return view('staff.create');
    }

    public function store(StoreStaffRequest $request, AddStaffMember $add): RedirectResponse
    {
        $user = $add->handle($this->business(), $request->validated());

        return redirect()->route('staff.index')->with('status', __(':name was added to your staff.', ['name' => $user->name]));
    }

    public function edit(int $staff): View
    {
        $member = $this->member($staff);

        return view('staff.edit', [
            'member' => $member,
            'role' => $member->roleIn($this->business()),
            'isActive' => (bool) $member->pivot->is_active,
        ]);
    }

    public function update(UpdateStaffRequest $request, int $staff, UpdateStaffMember $update): RedirectResponse
    {
        $member = $this->member($staff);
        $update->handle($this->business(), $member, $request->validated('role'), $request->boolean('is_active'));

        return redirect()->route('staff.index')->with('status', __(':name was updated.', ['name' => $member->name]));
    }

    public function destroy(int $staff, RemoveStaffMember $remove): RedirectResponse
    {
        $member = $this->member($staff);
        $remove->handle($this->business(), $member);

        return redirect()->route('staff.index')->with('status', __(':name was removed from this shop.', ['name' => $member->name]));
    }

    public function restore(int $staff, RemoveStaffMember $remove): RedirectResponse
    {
        $member = $this->business()->removedUsers()->findOrFail($staff);
        $remove->restore($this->business(), $member);

        return redirect()->route('staff.index')->with('status', __(':name is back on your staff.', ['name' => $member->name]));
    }

    private function business(): Business
    {
        return $this->current->require();
    }

    /** Only people in the current shop resolve; anyone else is a 404. */
    private function member(int $id): User
    {
        return $this->business()->users()->findOrFail($id);
    }
}
