<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $role = (string) $request->query('role', 'all');

        $validRoles = array_map(fn (UserRole $r) => $r->value, UserRole::cases());
        if ($role !== 'all' && ! in_array($role, $validRoles, true)) {
            $role = 'all';
        }

        $totalUsers = User::query()->where('is_super_admin', false)->count();
        $ownersCount = User::query()->where('is_super_admin', false)->where('role', UserRole::Owner->value)->count();
        $teamStaffCount = $totalUsers - $ownersCount;

        $users = User::query()
            ->with('tenant')
            ->where('is_super_admin', false)
            ->when($role !== 'all', fn ($query) => $query->where('role', $role))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('tenant', fn ($t) => $t->where('shop_name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'search' => $search,
            'activeRole' => $role,
            'totalUsers' => $totalUsers,
            'ownersCount' => $ownersCount,
            'teamStaffCount' => $teamStaffCount,
        ]);
    }
}
