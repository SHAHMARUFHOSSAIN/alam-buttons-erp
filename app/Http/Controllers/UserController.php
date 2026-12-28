<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public const AVAILABLE_ROLES = [
        'Marketing' => 'Marketing & Merchandising (Client, Sample & Order Management)',
        'Production' => 'Production (Material Prep & Casting - 3 processes)',
        'Designer' => 'Designer (Design & Machining - 4 processes: Turning, Drilling, Laser, Polishing)',
        'QC Inspector' => 'QC Inspector (Quality & Packing - 2 processes)',
        'Store Keeper' => 'Warehouse & Store Keeper (Raw Materials Stock In/Out & Factory Store)',
        'Accounts Officer' => 'Accounts Officer (Invoices, Clearances, Payments & Journals)',
        'Chief Accountant' => 'Chief Accountant (Full Accounting & Financial Reports)',
        'Admin' => 'System Administrator (Full Access)',
    ];

    private const ALLOWED_ROLE_NAMES = [
        'Marketing',
        'Merchandiser',
        'Production',
        'Production Manager',
        'Designer',
        'QC Inspector',
        'QC',
        'Store Keeper',
        'Warehouse Manager',
        'Accounts Officer',
        'Chief Accountant',
        'Admin',
        'Managing Director',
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
        Department::firstOrCreate(
            ['code' => 'MKT'],
            ['name' => 'Marketing', 'description' => 'Marketing & Buyer Acquisition', 'is_active' => true]
        );

        return Inertia::render('Admin/Users/Form', [
            'user' => null,
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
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
            'role' => ['required', 'string', Rule::in(self::ALLOWED_ROLE_NAMES)],
            'password' => ['required', 'string', 'min:6'],
            'is_active' => ['boolean'],
        ]);

        $roleName = $data['role'];
        unset($data['role']);

        $data['password'] = Hash::make($data['password']);
        $data['is_active'] = $data['is_active'] ?? true;
        $data['email_verified_at'] = now();

        $user = User::create($data);

        $this->assignRoleWithDefaults($user, $roleName);

        return redirect()->route('users.index')->with('success', "User {$user->name} created successfully with {$roleName} role.");
    }

    public function edit(User $user): Response
    {
        Department::firstOrCreate(
            ['code' => 'MKT'],
            ['name' => 'Marketing', 'description' => 'Marketing & Buyer Acquisition', 'is_active' => true]
        );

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
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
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
            'role' => ['required', 'string', Rule::in(self::ALLOWED_ROLE_NAMES)],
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

        $this->assignRoleWithDefaults($user, $roleName);

        return redirect()->route('users.index')->with('success', "User {$user->name} updated successfully.");
    }

    private function assignRoleWithDefaults(User $user, string $roleName): void
    {
        $role = Role::findOrCreate($roleName, 'web');

        if ($roleName === 'Marketing' && $role->permissions()->count() === 0) {
            $perms = Permission::query()->whereIn('name', [
                'customers.view', 'customers.create', 'customers.update',
                'products.view', 'products.create', 'products.update',
                'sales_orders.view', 'sales_orders.create', 'sales_orders.update',
                'samples.view', 'samples.create', 'samples.update', 'production.view',
            ])->pluck('name')->all();
            if (! empty($perms)) {
                $role->givePermissionTo($perms);
            }
        }

        $user->syncRoles([$roleName]);
    }

    public function storeDepartment(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:20', 'unique:departments,code'],
        ]);

        $baseCode = strtoupper(Str::slug(substr($validated['name'], 0, 12), ''));
        $baseCode = substr($baseCode ?: 'DEPT', 0, 12);
        $code = ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : $baseCode;

        $suffix = 1;
        while (Department::where('code', $code)->exists()) {
            $code = substr($baseCode, 0, 9) . $suffix++;
        }

        $department = Department::create([
            'code' => $code,
            'name' => trim($validated['name']),
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', "Department '{$department->name}' ({$department->code}) added.");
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
