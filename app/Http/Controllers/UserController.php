<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public const AVAILABLE_ROLES = [
        'Marketing' => 'Marketing & Merchandising (Client, Sample & Order Management)',
        'Production' => 'Production (Material Prep & Casting - 3 processes)',
        'Designer' => 'Designer (Design & Machining - 4 processes: Turning, Drilling, Laser, Polishing)',
        'QC Inspector' => 'QC Inspector (Quality & Packing - 2 processes)',
        'Store Keeper' => 'Warehouse & Store Keeper (Raw Materials Stock In/Out & Factory Store)',
        'Admin' => 'System Administrator (Full Access)',
    ];

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $role = (string) $request->query('role', '');

        $users = User::query()
            ->with(['department:id,name,code', 'roles:id,name'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%")
                    ->orWhere('designation', 'like', "%{$search}%");
            })
            ->when($role !== '', function ($q) use ($role) {
                $q->whereHas('roles', fn ($r) => $r->where('name', $role));
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'filters' => ['search' => $search, 'role' => $role],
            'roles' => array_keys(self::AVAILABLE_ROLES),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Users/Form', [
            'user' => null,
            'departments' => Department::query()->orderBy('name')->get(['id', 'name', 'code']),
            'roles' => self::AVAILABLE_ROLES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'employee_code' => ['nullable', 'string', 'max:50', 'unique:users,employee_code'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'designation' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:50'],
            'role' => ['required', 'string', Rule::in(['Marketing', 'Merchandiser', 'Production', 'Production Manager', 'Designer', 'QC Inspector', 'QC', 'Store Keeper', 'Warehouse Manager', 'Admin', 'Managing Director'])],
            'password' => ['required', 'string', 'min:6'],
            'is_active' => ['boolean'],
        ]);

        $roleName = $data['role'];
        unset($data['role']);

        $data['password'] = Hash::make($data['password']);
        $data['is_active'] = $data['is_active'] ?? true;
        $data['email_verified_at'] = now();

        $user = User::create($data);

        // Make sure the role exists in Spatie
        Role::findOrCreate($roleName, 'web');
        $user->syncRoles([$roleName]);

        return redirect()->route('users.index')->with('success', "User {$user->name} created successfully with {$roleName} role.");
    }

    public function edit(User $user): Response
    {
        $user->load(['department', 'roles']);

        return Inertia::render('Admin/Users/Form', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'employee_code' => $user->employee_code,
                'department_id' => $user->department_id,
                'designation' => $user->designation,
                'phone' => $user->phone,
                'is_active' => (bool) $user->is_active,
                'role' => $user->roles->first()?->name ?? 'Marketing',
            ],
            'departments' => Department::query()->orderBy('name')->get(['id', 'name', 'code']),
            'roles' => self::AVAILABLE_ROLES,
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'employee_code' => ['nullable', 'string', 'max:50', Rule::unique('users', 'employee_code')->ignore($user->id)],
            'department_id' => ['nullable', 'exists:departments,id'],
            'designation' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:50'],
            'role' => ['required', 'string', Rule::in(['Marketing', 'Merchandiser', 'Production', 'Production Manager', 'Designer', 'QC Inspector', 'QC', 'Store Keeper', 'Warehouse Manager', 'Admin', 'Managing Director'])],
            'password' => ['nullable', 'string', 'min:6'],
            'is_active' => ['boolean'],
        ]);

        $roleName = $data['role'];
        unset($data['role']);

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        Role::findOrCreate($roleName, 'web');
        $user->syncRoles([$roleName]);

        return redirect()->route('users.index')->with('success', "User {$user->name} updated successfully.");
    }

    public function destroy(Request $request, User $user)
    {
        if ($request->user()->id === $user->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $user->update(['is_active' => false]);

        return back()->with('success', "User {$user->name} deactivated.");
    }
}
