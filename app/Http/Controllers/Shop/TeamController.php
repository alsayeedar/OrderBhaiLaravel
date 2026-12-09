<?php

namespace App\Http\Controllers\Shop;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\StoreTeamMemberRequest;
use App\Http\Requests\Shop\UpdateTeamMemberRequest;
use App\Models\User;
use App\Services\PlanLimiter;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class TeamController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly PlanLimiter $planLimiter) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $tenant = $request->user()->tenant;
        $members = $tenant->users()
            ->orderByRaw("CASE WHEN role = 'owner' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        return view('team.index', [
            'tenant' => $tenant,
            'plan' => $tenant->currentPlan(),
            'members' => $members,
            'userCount' => $this->planLimiter->userCount($tenant),
            'userLimit' => $this->planLimiter->userLimit($tenant),
            'canAddUser' => $this->planLimiter->canAddUser($tenant),
            'assignableRoles' => UserRole::assignable(),
        ]);
    }

    public function store(StoreTeamMemberRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $tenant = $request->user()->tenant;

        if (! $this->planLimiter->canAddUser($tenant)) {
            $limit = $this->planLimiter->userLimit($tenant);
            $planName = $tenant->currentPlan()?->name ?? 'Current';

            return back()
                ->withInput($request->except('password'))
                ->withErrors([
                    'limit' => __("Your {$planName} plan allows up to {$limit} team member(s). Upgrade your plan to add more."),
                ]);
        }

        $validated = $request->validated();

        User::query()->create([
            'tenant_id' => $tenant->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => UserRole::from($validated['role']),
            'password' => Hash::make($validated['password']),
            'is_super_admin' => false,
            'email_verified_at' => now(),
        ]);

        return redirect()
            ->route('team.index')
            ->with('toast', __("{$validated['name']} added to your team."));
    }

    public function update(UpdateTeamMemberRequest $request, User $member): RedirectResponse
    {
        abort_unless($member->tenant_id === $request->user()->tenant_id, 404);
        $this->authorize('update', $member);

        $role = UserRole::from($request->validated('role'));
        $member->update(['role' => $role]);

        return redirect()
            ->route('team.index')
            ->with('toast', __("{$member->name}'s role updated to {$role->label()}."));
    }

    public function destroy(Request $request, User $member): RedirectResponse
    {
        abort_unless($member->tenant_id === $request->user()->tenant_id, 404);
        $this->authorize('delete', $member);

        $name = $member->name;
        $member->delete();

        return redirect()
            ->route('team.index')
            ->with('toast', __("{$name} removed from your team."));
    }
}
