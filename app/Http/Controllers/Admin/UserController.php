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

class UserController extends Controller
{
    public function index(Request $request): View
    {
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
        return view('admin.users.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'role' => ['required', Rule::in(User::ROLES)],
            'password' => 'required|string|min:8|confirmed',
        ], $this->messages());

        $user = User::create($data);

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Pengguna {$user->name} berhasil ditambahkan.");
    }

    public function show(User $user): View
    {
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
        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $isSelf = $user->is($request->user());

        $rules = [
            'name' => 'required|string|max:255',
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => 'nullable|string|min:8|confirmed',
        ];

        if (! $isSelf) {
            $rules['role'] = ['required', Rule::in(User::ROLES)];
        }

        $data = $request->validate($rules, $this->messages());

        if ($isSelf) {
            $data['role'] = $user->role;
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);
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
        ], $this->messages());

        if ($user->is($request->user())) {
            return back()->with('error', 'Kamu tidak dapat mengubah role akunmu sendiri.');
        }

        if ($data['role'] !== User::ROLE_ADMIN && $this->isLastAdmin($user)) {
            return back()->with('error', 'Admin terakhir tidak dapat diturunkan rolenya.');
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
        if ($user->is($request->user())) {
            return back()->with('error', 'Kamu tidak dapat menghapus akunmu sendiri.');
        }

        if ($this->isLastAdmin($user)) {
            return back()->with('error', 'Admin terakhir tidak dapat dihapus.');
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

    private function isLastAdmin(User $user): bool
    {
        return $user->role === User::ROLE_ADMIN
            && User::where('role', User::ROLE_ADMIN)->count() <= 1;
    }

    private function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama maksimal 255 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'email.unique' => 'Email sudah digunakan oleh pengguna lain.',
            'role.required' => 'Role wajib dipilih.',
            'role.in' => 'Role yang dipilih tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ];
    }
}