<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\AppAccount;
use App\Services\AppCustomerProvisioner;
use Illuminate\Http\RedirectResponse;
use App\Services\CustomerSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request, CustomerSearch $search): View
    {
        $agent = Auth::guard('agent')->user();
        $f = $search->filters($request);
        $accounts = $search->query([...$f, 'agent' => ''], $agent->id)
            ->with(['licenses' => fn ($q) => $q->orderByDesc('id')])
            ->paginate(20)
            ->withQueryString();

        return view('agent.customers.index', compact('accounts', 'f'));
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('agent.customers.index', ['new' => 1]);
    }

    public function store(Request $request, AppCustomerProvisioner $provisioner): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
            'username' => ['required', 'string', 'min:3', 'max:64', 'unique:app_accounts,username'],
            'exchange_number' => ['required', 'string', 'regex:/^\d{3,20}$/', 'unique:app_accounts,exchange_number'],
            'password' => ['required', 'string', 'min:6', 'max:255'],
            'label' => ['nullable', 'string', 'max:255'],
            'max_activations' => ['required', 'integer', 'min:1', 'max:99'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $agent = Auth::guard('agent')->user();

        try {
            $result = $provisioner->create(
                $data['phone'],
                $data['password'],
                $data['label'] ?? null,
                (int) $data['max_activations'],
                isset($data['expires_at']) ? new \DateTimeImmutable($data['expires_at']) : null,
                $agent->id,
                $data['username'],
                $data['exchange_number'],
            );
        } catch (\Throwable $e) {
            return redirect()
                ->route('agent.customers.index', ['new' => 1])
                ->withInput()
                ->withErrors(['phone' => $e->getMessage()]);
        }

        return redirect()
            ->route('agent.customers.show', $result['account'])
            ->with('plain_license_key', $result['plain_license_key'])
            ->with('plain_password', $data['password']);
    }

    public function show(AppAccount $customer): View
    {
        $agent = Auth::guard('agent')->user();
        abort_unless((int) $customer->agent_id === (int) $agent->id, 404);

        $customer->load([
            'licenses' => fn ($q) => $q->withCount('activations')->with('activations')->orderByDesc('id'),
        ]);

        return view('agent.customers.show', compact('customer'));
    }
}
