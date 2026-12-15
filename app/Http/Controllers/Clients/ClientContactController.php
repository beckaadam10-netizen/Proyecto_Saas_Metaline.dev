<?php

namespace App\Http\Controllers\Clients;

use App\Http\Controllers\Controller;
use App\Http\Requests\Clients\ClientContactRequest;
use App\Models\Client;
use App\Models\ClientContact;
use App\Services\ClientService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Contactos de un cliente. Las rutas usan scoped bindings: un contacto
 * solo se resuelve dentro de su propio cliente.
 */
class ClientContactController extends Controller
{
    public function __construct(private ClientService $clients) {}

    public function store(ClientContactRequest $request, Client $client): RedirectResponse
    {
        $data = $request->validated();
        $this->clients->addContact($client, Arr::except($data, 'is_primary'), (bool) ($data['is_primary'] ?? false));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Contacto agregado.']);

        return back();
    }

    public function update(ClientContactRequest $request, Client $client, ClientContact $contact): RedirectResponse
    {
        $this->clients->updateContact($contact, Arr::except($request->validated(), 'is_primary'));

        if ($request->boolean('is_primary') && ! $contact->is_primary) {
            $this->clients->setPrimaryContact($contact);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Contacto actualizado.']);

        return back();
    }

    public function makePrimary(Client $client, ClientContact $contact): RedirectResponse
    {
        Gate::authorize('manageDetails', $client);

        $this->clients->setPrimaryContact($contact);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$contact->full_name} es ahora el contacto principal."]);

        return back();
    }

    public function destroy(Client $client, ClientContact $contact): RedirectResponse
    {
        Gate::authorize('manageDetails', $client);

        $this->clients->removeContact($contact);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Contacto eliminado.']);

        return back();
    }
}
