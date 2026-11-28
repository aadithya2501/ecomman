<?php

namespace App\Http\Controllers;

use App\Actions\Staff\AddStaffMember;
use App\Actions\Staff\RemoveStaffMember;
use App\Actions\Staff\UpdateStaffMember;
use App\Http\Requests\StoreStaffRequest;
use App\Http\Requests\UpdateStaffRequest;
use App\Http\Responses\FormResponse;
use App\Models\Business;
use App\Models\User;
use App\Support\DataTables\DataTable;
use App\Support\Tenancy\CurrentBusiness;
use App\Support\Tenancy\ShopRoles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class StaffController extends Controller
{
    public function __construct(private CurrentBusiness $current) {}

    public function index(Request $request): View|JsonResponse
    {
        $table = $this->table($request);

        return $request->has('draw') ? $table->respond($request) : view('staff.index', [
            'columns' => $table->columnsForBrowser(['person' => __('Person'), 'role' => __('Role'), 'status' => __('Status'), 'actions' => '']),
            'page' => $table->page($request),
        ]);
    }

    public function create(): View
    {
        return view('staff.create');
    }

    public function store(StoreStaffRequest $request, AddStaffMember $add): JsonResponse|RedirectResponse
    {
        $user = $add->handle($this->business(), $request->validated());

        return FormResponse::done($request, __(':name was added to your staff.', ['name' => $user->name]), route('staff.index'));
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

    public function update(UpdateStaffRequest $request, int $staff, UpdateStaffMember $update): JsonResponse|RedirectResponse
    {
        $member = $this->member($staff);
        $update->handle($this->business(), $member, $request->validated('role'), $request->boolean('is_active'));

        return FormResponse::done($request, __(':name was updated.', ['name' => $member->name]), route('staff.index'));
    }

    public function destroy(Request $request, int $staff, RemoveStaffMember $remove): JsonResponse|RedirectResponse
    {
        $member = $this->member($staff);
        $remove->handle($this->business(), $member);

        return FormResponse::done($request, __(':name was removed from this shop.', ['name' => $member->name]), route('staff.index'));
    }

    public function restore(Request $request, int $staff, RemoveStaffMember $remove): JsonResponse|RedirectResponse
    {
        $member = $this->business()->removedUsers()->findOrFail($staff);
        $remove->restore($this->business(), $member);

        return FormResponse::done($request, __(':name is back on your staff.', ['name' => $member->name]), route('staff.index'));
    }

    private function table(Request $request): DataTable
    {
        $business = $this->business();
        $removed = $request->input('status') === 'removed';
        $roles = ShopRoles::forBusiness($business);
        $me = $request->user()->id;

        $query = User::query()
            ->join('business_user', 'business_user.user_id', '=', 'users.id')
            ->where('business_user.business_id', $business->id)
            ->when($removed, fn ($q) => $q->whereNotNull('business_user.removed_at'), fn ($q) => $q->whereNull('business_user.removed_at'))
            ->select('users.*', 'business_user.is_active as member_active');

        return DataTable::of($query, [
            'person' => ['sort' => 'users.name', 'render' => fn (User $u) => '<p class="font-medium">'.e($u->name)
                .($u->id === $me ? ' <span class="ml-1 rounded-full bg-zinc-100 px-2 py-0.5 text-xs font-medium text-zinc-600 dark:bg-white/10 dark:text-zinc-300">'.e(__('You')).'</span>' : '')
                .'</p><p class="text-xs text-zinc-500 dark:text-zinc-400">'.e($u->email).'</p>'],
            'role' => ['render' => fn (User $u) => isset($roles[$u->id])
                ? '<span class="rounded-full bg-accent/10 px-2.5 py-1 text-xs font-medium text-accent">'.e(__(config('kada_permissions.labels.'.$roles[$u->id]))).'</span>'
                : '—'],
            'status' => ['sort' => 'business_user.is_active', 'render' => fn (User $u) => $removed
                ? '<span class="text-xs text-zinc-500">'.e(__('Removed')).'</span>'
                : ($u->member_active
                    ? '<span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">'.e(__('Active')).'</span>'
                    : '<span class="rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-medium text-zinc-500 dark:bg-white/10 dark:text-zinc-400">'.e(__('Off')).'</span>')],
            'actions' => ['class' => 'text-right', 'render' => fn (User $u) => view('partials.row-actions', $removed
                ? ['restore' => route('staff.restore', $u->id)]
                : array_filter([
                    'edit' => route('staff.edit', $u->id),
                    'delete' => $u->id === $me ? null : route('staff.destroy', $u->id),
                    'deleteLabel' => __('Remove'),
                    'deleteConfirm' => __('Remove :name from this shop?', ['name' => $u->name]),
                ]))->render()],
        ], ['users.name', 'users.email'])->defaultOrder('person');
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
