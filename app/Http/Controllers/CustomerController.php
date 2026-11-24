<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $customers = Customer::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('company_name', 'like', "%{$search}%")
                        ->orWhere('buyer_code', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->withCount('salesOrders')
            ->orderBy('company_name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Masters/Customers/Index', [
            'customers' => $customers,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Masters/Customers/Form', [
            'customer' => null,
            'marketingUsers' => User::query()->select('id', 'name')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        Customer::create($data);

        return redirect()->route('customers.index')->with('success', 'Customer created successfully.');
    }

    public function show(Customer $customer): Response
    {
        $customer->load([
            'contacts',
            'marketingUser:id,name',
            'salesOrders' => fn ($q) => $q->latest()->limit(10),
        ]);

        return Inertia::render('Masters/Customers/Show', [
            'customer' => $customer,
            'summary' => [
                'total_due' => $customer->totalDue(),
                'oldest_overdue_days' => $customer->oldestOverdueDays(),
                'open_orders' => $customer->salesOrders()->whereIn('status', ['confirmed', 'in_production', 'partially_delivered'])->count(),
                'lifetime_value' => (float) $customer->invoices()->where('status', '!=', 'cancelled')->sum('total_amount'),
            ],
        ]);
    }

    public function edit(Customer $customer): Response
    {
        return Inertia::render('Masters/Customers/Form', [
            'customer' => $customer->load('contacts'),
            'marketingUsers' => User::query()->select('id', 'name')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $this->validated($request, $customer);
        $customer->update($data);

        return redirect()->route('customers.index')->with('success', 'Customer updated successfully.');
    }

    public function destroy(Customer $customer)
    {
        if ($customer->salesOrders()->exists()) {
            return back()->with('error', 'Cannot delete a customer with sales orders.');
        }

        $customer->delete();

        return redirect()->route('customers.index')->with('success', 'Customer deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Customer $customer = null): array
    {
        return $request->validate([
            'buyer_code' => ['required', 'string', 'max:50', Rule::unique('customers', 'buyer_code')->ignore($customer?->id)],
            'company_name' => ['required', 'string', 'max:191'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:100'],
            'billing_address' => ['nullable', 'string'],
            'delivery_address' => ['nullable', 'string'],
            'credit_limit' => ['required', 'numeric', 'min:0'],
            'credit_days' => ['required', 'integer', 'min:0', 'max:365'],
            'grace_period_days' => ['required', 'integer', 'min:0', 'max:365'],
            'currency' => ['required', 'string', 'max:10'],
            'marketing_user_id' => ['nullable', 'exists:users,id'],
            'is_active' => ['boolean'],
        ]);
    }
}
