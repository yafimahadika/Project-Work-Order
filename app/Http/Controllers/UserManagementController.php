<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $users = User::with(['role', 'technicianProfile'])
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q->where('name', 'like', "%$search%")
                ->orWhere('email', 'like', "%$search%")
                ->orWhereHas('role', fn ($role) => $role->where('label', 'like', "%$search%"))))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('users.index', ['users' => $users, 'search' => $search, 'roles' => Role::orderBy('id')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role_id' => ['required', Rule::exists('roles', 'id')->whereIn('name', ['administrator', 'dispatcher', 'supervisor', 'technician'])],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'service_area' => [Rule::requiredIf(Role::whereKey($request->input('role_id'))->value('name') === 'technician'), 'nullable', 'string', 'max:120'],
        ]);

        DB::transaction(function () use ($data) {
            $user = User::create([
                'role_id' => $data['role_id'],
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'is_active' => true,
            ]);

            if ($user->role->name === 'technician') {
                $technician = Technician::create([
                    'user_id' => $user->id,
                    'employee_code' => 'TMP-'.Str::uuid(),
                    'service_area' => $data['service_area'],
                    'availability' => 'available',
                ]);
                $technician->update(['employee_code' => 'TKN-'.str_pad((string) $technician->id, 5, '0', STR_PAD_LEFT)]);
            }
        });

        return back()->with('success', 'Akun berhasil dibuat.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user) && ! $request->boolean('is_active'), 422, 'Akun yang sedang digunakan tidak dapat dinonaktifkan.');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($user->role->name === 'administrator' && ! $data['is_active']) {
            abort_if(User::whereHas('role', fn ($q) => $q->where('name', 'administrator'))->where('is_active', true)->count() <= 1, 422, 'Sistem harus memiliki setidaknya satu Administrator aktif.');
        }

        $user->update(array_filter([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'is_active' => $data['is_active'],
            'password' => $data['password'] ?: null,
        ], fn ($value) => $value !== null));

        return back()->with('success', 'Data akun diperbarui.');
    }

    public function deactivate(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->role->name === 'administrator', 403);
        abort_if($request->user()->is($user), 422, 'Akun Administrator yang sedang digunakan tidak dapat dinonaktifkan.');

        if ($user->role->name === 'administrator') {
            abort_if(
                User::whereHas('role', fn ($query) => $query->where('name', 'administrator'))->where('is_active', true)->count() <= 1,
                422,
                'Sistem harus memiliki setidaknya satu Administrator aktif.'
            );
        }

        $hasActiveAssignment = $user->technicianProfile?->assignments()
            ->whereNull('finished_at')
            ->whereIn('status', ['assigned', 'accepted', 'in_progress'])
            ->exists() ?? false;
        abort_if($hasActiveAssignment, 422, 'Teknisi masih memiliki Work Order aktif. Alihkan penugasan terlebih dahulu.');

        $user->update(['is_active' => false]);
        $user->technicianProfile?->update(['availability' => 'leave']);

        return back()->with('success', 'Akun dinonaktifkan. Riwayat aktivitas dan penugasannya tetap tersimpan.');
    }
}
