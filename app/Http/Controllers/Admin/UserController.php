<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);
        $search = trim((string) $request->query('q', ''));

        $role = $request->query('role');
        $role = in_array($role, User::ROLES, true) ? $role : null;

        $users = User::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                          ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($role !== null, fn ($query) => $query->where('role', $role))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $grouped = User::query()
            ->select('role', DB::raw('COUNT(*) as total'))
            ->groupBy('role')
            ->pluck('total', 'role');

        $roleCounts = collect(User::ROLES)->mapWithKeys(
            fn (string $key) => [$key => (int) ($grouped[$key] ?? 0)]
        );

        $totalAll = $roleCounts->sum();

        $preOrderCounts = Schema::hasTable('pre_orders')
            ? DB::table('pre_orders')
                ->select('user_id', DB::raw('COUNT(*) as total'))
                ->whereIn('user_id', $users->pluck('id'))
                ->groupBy('user_id')
                ->pluck('total', 'user_id')
            : collect();

        return view('admin.users.index', compact(
            'users', 'search', 'role', 'roleCounts', 'totalAll', 'preOrderCounts'
        ));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);
        return view('admin.users.create');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = User::create($request->validated());

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Pengguna {$user->name} berhasil ditambahkan.");
    }

    public function show(User $user): View
    {
        $this->authorize('view', $user);
        $preOrderCount = null;

        if ($user->role === User::ROLE_CUSTOMER && Schema::hasTable('pre_orders')) {
            $preOrderCount = DB::table('pre_orders')
                ->where('user_id', $user->id)
                ->count();
        }

        return view('admin.users.show', compact('user', 'preOrderCount'));
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);
        return view('admin.users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $isSelf = $user->is($request->user());

        if ($isSelf) {
            $data['role'] = $user->role;
            $data['is_active'] = true; 
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $newActive = (bool) ($data['is_active'] ?? $user->is_active);

        if ($newActive !== (bool) $user->is_active) {
            $response = Gate::inspect('changeActive', [$user, $newActive]);

            if ($response->denied()) {
                return back()
                    ->withInput()
                    ->with('error', $response->message() ?? 'Aksi ini tidak diizinkan.');
            }
        }

        $data['is_active'] = $newActive;

        $wasActive = (bool) $user->is_active;

        DB::transaction(function () use ($user, $data, $wasActive, $newActive) {
            $user->update($data);

            if ($wasActive && ! $newActive && Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        });

        if ($isSelf && isset($data['password'])) {
            Auth::logoutOtherDevices($data['password']);
        }

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(User::ROLES)],
        ]);

        $response = Gate::inspect('changeRole', [$user, $data['role']]);

        if ($response->denied()) {
            return back()->with('error', $response->message() ?? 'Aksi ini tidak diizinkan.');
        }

        if ($user->role === $data['role']) {
            return back()->with('success', "Role {$user->name} tidak berubah.");
        }

        $user->update(['role' => $data['role']]);

        return back()->with(
            'success',
            "Role {$user->name} diubah menjadi {$user->roleLabel()}."
        );
    }


    public function destroy(Request $request, User $user): RedirectResponse
    {
        $response = Gate::inspect('delete', $user);

        if ($response->denied()) {
            return back()->with('error', $response->message() ?? 'Aksi ini tidak diizinkan.');
        }

        $name = $user->name;

        DB::transaction(function () use ($user) {
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            $user->delete();
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Pengguna {$name} berhasil dihapus.");
    }

}