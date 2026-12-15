<?php

namespace App\Http\Controllers\Clients;

use App\Http\Controllers\Controller;
use App\Http\Requests\Clients\ClientNoteRequest;
use App\Models\Client;
use App\Models\ClientNote;
use App\Services\ClientService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Observaciones comerciales (se agregan; solo el autor o un superadmin las elimina).
 */
class ClientNoteController extends Controller
{
    public function __construct(private ClientService $clients) {}

    public function store(ClientNoteRequest $request, Client $client): RedirectResponse
    {
        $this->clients->addNote($client, $request->validated('body'), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Observación agregada.']);

        return back();
    }

    public function destroy(Client $client, ClientNote $note): RedirectResponse
    {
        Gate::authorize('deleteNote', [$client, $note]);

        $this->clients->removeNote($note);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Observación eliminada.']);

        return back();
    }
}
