<?php

namespace App\Http\Controllers\Clients;

use App\Http\Controllers\Controller;
use App\Http\Requests\Clients\ClientAddressRequest;
use App\Models\Client;
use App\Models\ClientAddress;
use App\Services\ClientService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Direcciones de un cliente (scoped bindings, igual que los contactos).
 */
class ClientAddressController extends Controller
{
    public function __construct(private ClientService $clients) {}

    public function store(ClientAddressRequest $request, Client $client): RedirectResponse
    {
        $data = $request->validated();
        $this->clients->addAddress($client, Arr::except($data, 'is_primary'), (bool) ($data['is_primary'] ?? false));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Dirección agregada.']);

        return back();
    }

    public function update(ClientAddressRequest $request, Client $client, ClientAddress $address): RedirectResponse
    {
        $this->clients->updateAddress($address, Arr::except($request->validated(), 'is_primary'));

        if ($request->boolean('is_primary') && ! $address->is_primary) {
            $this->clients->setPrimaryAddress($address);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Dirección actualizada.']);

        return back();
    }

    public function makePrimary(Client $client, ClientAddress $address): RedirectResponse
    {
        Gate::authorize('manageDetails', $client);

        $this->clients->setPrimaryAddress($address);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Dirección principal actualizada.']);

        return back();
    }

    public function destroy(Client $client, ClientAddress $address): RedirectResponse
    {
        Gate::authorize('manageDetails', $client);

        $this->clients->removeAddress($address);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Dirección eliminada.']);

        return back();
    }
}
