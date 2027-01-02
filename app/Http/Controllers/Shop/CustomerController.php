<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\StoreCustomerRequest;
use App\Http\Requests\Shop\UpdateCustomerRequest;
use App\Models\Customer;
use App\Support\Phone;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Customer::class);

        $search = trim((string) $request->query('search', ''));

        $customers = Customer::query()
            ->withCount(['orders', 'returnedOrders'])
            ->when($search !== '', function ($query) use ($search) {
                $normalized = Phone::normalize($search);
                $query->where(function ($sub) use ($search, $normalized) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                    if ($normalized !== '') {
                        $sub->orWhere('phone', 'like', "%{$normalized}%");
                    }
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('customers.index', [
            'customers' => $customers,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Customer::class);

        return view('customers.create');
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        $this->authorize('create', Customer::class);

        $customer = Customer::query()->create($request->validated());

        return redirect()
            ->route('customers.index')
            ->with('toast', __(':name added to customers.', ['name' => $customer->name]));
    }

    public function show(Customer $customer): View
    {
        $this->authorize('view', $customer);

        $customer->loadCount(['orders', 'returnedOrders']);
        $orders = $customer->orders()
            ->where('tenant_id', $customer->tenant_id)
            ->latest()
            ->orderByDesc('id')
            ->paginate(20);

        return view('customers.show', compact('customer', 'orders'));
    }

    public function edit(Customer $customer): View
    {
        $this->authorize('update', $customer);

        return view('customers.edit', ['customer' => $customer]);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $this->authorize('update', $customer);

        $customer->update($request->validated());

        return redirect()
            ->route('customers.index')
            ->with('toast', __(':name updated.', ['name' => $customer->name]));
    }

    public function lookup(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Customer::class);

        $phone = Phone::normalize((string) $request->query('phone', ''));

        if ($phone === '') {
            return response()->json(['found' => false]);
        }

        $customer = Customer::query()->withCount('returnedOrders')->where('phone', $phone)->first();

        if (! $customer) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found' => true,
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'address' => $customer->address,
                'returned_count' => $customer->returned_count,
                'is_high_risk' => $customer->isHighRisk(),
            ],
        ]);
    }
}
