<?php

namespace App\Http\Controllers\Billing;

use App\Enums\Currency;
use App\Enums\DocumentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\DocumentIndexRequest;
use App\Http\Requests\Billing\InvoiceRequest;
use App\Models\BillingDocument;
use App\Models\Client;
use App\Models\FinancialObligation;
use App\Models\Payment;
use App\Services\AttachmentStorage;
use App\Services\Billing\DocumentService;
use App\Support\BillingPresenter;
use App\Support\DocumentPdf;
use App\Support\DocumentPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Proformas, recibos y facturas registradas.
 */
class DocumentController extends Controller
{
    public const PER_PAGE = 20;

    public function __construct(private DocumentService $documents) {}

    public function index(DocumentIndexRequest $request): Response
    {
        Gate::authorize('viewAny', BillingDocument::class);

        $filters = $request->filters();
        $counts = BillingDocument::query()->selectRaw('type, COUNT(*) as total')->groupBy('type')->toBase()->pluck('total', 'type');

        return Inertia::render('billing/documents/index', [
            'documents' => BillingDocument::query()
                ->forList()
                ->search($filters['q'])
                ->when($filters['cliente'], fn ($query, $id) => $query->where('client_id', $id))
                ->when($filters['tipo'], fn ($query, $type) => $query->where('type', $type))
                ->when($filters['estado'], fn ($query, $status) => $query->voided($status === 'anulados'))
                ->latest('issued_on')
                ->latest('id')
                ->paginate(self::PER_PAGE)
                ->withQueryString()
                ->through(fn (BillingDocument $document) => DocumentPresenter::item($document)),
            'filters' => $filters,
            'typeCounts' => collect(DocumentType::cases())
                ->mapWithKeys(fn (DocumentType $type) => [$type->value => (int) ($counts[$type->value] ?? 0)]),
            'options' => [
                'types' => DocumentType::options(),
                'clients' => Client::query()
                    ->whereIn('id', BillingDocument::query()->select('client_id'))
                    ->orderBy('trade_name')->get(['id', 'trade_name'])
                    ->map(fn (Client $client) => ['value' => (string) $client->id, 'label' => $client->trade_name]),
            ],
            'issuer' => DocumentPresenter::issuer(),
            'can' => [
                'create' => $request->user()->can('create', BillingDocument::class),
                'updateIssuer' => $request->user()->can('updateIssuer', BillingDocument::class),
            ],
        ]);
    }

    public function show(Request $request, BillingDocument $document): Response
    {
        Gate::authorize('view', $document);

        $document = BillingDocument::query()->forList()->with('creator:id,name')->findOrFail($document->id);
        $document->load('payment');
        $user = $request->user();
        $active = ! $document->isVoid();

        return Inertia::render('billing/documents/show', [
            'document' => DocumentPresenter::detail($document),
            'history' => DocumentPresenter::history(
                $document->auditLogs()->with('user:id,name')->latest('created_at')->latest('id')->limit(100)->get(),
            ),
            'can' => [
                'void' => $active && $user->can('void', $document),
                'attach' => $active && $document->type === DocumentType::Invoice && $document->file === null && $user->can('update', $document),
            ],
        ]);
    }

    /**
     * PDF generado o archivo de la factura. ?descargar=1 lo descarga.
     */
    public function file(Request $request, BillingDocument $document, AttachmentStorage $storage): HttpResponse
    {
        Gate::authorize('view', $document);

        if (! $document->type->isGenerated()) {
            return $storage->response($document->file ?? abort(404));
        }

        return response(DocumentPdf::render($document), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($request->boolean('descargar') ? 'attachment' : 'inline')."; filename=\"{$document->code}.pdf\"",
            ...AttachmentStorage::HEADERS,
        ]);
    }

    public function storeProforma(Request $request, FinancialObligation $obligation): RedirectResponse
    {
        Gate::authorize('create', BillingDocument::class);

        $data = $request->validate([
            'due_on' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], ['due_on.after_or_equal' => 'La validez no puede terminar antes de hoy.'], ['notes' => 'observaciones']);

        return $this->created($this->documents->proforma($obligation, $data['due_on'] ?? null, $data['notes'] ?? null, $request->user()));
    }

    public function storeReceipt(Request $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('create', BillingDocument::class);

        return $this->created($this->documents->receipt($payment, $request->user()));
    }

    /**
     * ?cuenta= o ?pago= traen sus datos; ?cliente= solo lo elige.
     */
    public function createInvoice(Request $request): Response
    {
        Gate::authorize('create', BillingDocument::class);

        $obligation = FinancialObligation::query()->find($request->integer('cuenta'));
        $payment = $obligation === null ? Payment::query()->find($request->integer('pago')) : null;
        $source = $obligation ?? $payment;
        $clients = BillingPresenter::clientOptions();
        $client = (string) ($source !== null ? $source->client_id : $request->integer('cliente'));

        return Inertia::render('billing/documents/create-invoice', [
            'clients' => $clients,
            'selectedClient' => in_array($client, array_column($clients, 'value'), true) ? $client : null,
            'source' => $source === null ? null : [
                'field' => $obligation !== null ? 'obligation_id' : 'payment_id',
                'id' => $source->id,
                'code' => $source->code,
                'concept' => $source->concept,
                'currency' => $source->currency->value,
                'amount' => $source->amount,
            ],
            'options' => ['currencies' => Currency::options()],
        ]);
    }

    public function storeInvoice(InvoiceRequest $request): RedirectResponse
    {
        return $this->created($this->documents->invoice($request->safe()->except('file'), $request->file('file'), $request->user()), 'registrada');
    }

    public function attach(Request $request, BillingDocument $document): RedirectResponse
    {
        Gate::authorize('update', $document);

        $request->validate(['file' => ['required', ...AttachmentStorage::rules('pdf')]], AttachmentStorage::messages('file', 'PDF'), ['file' => 'archivo']);
        $this->documents->attachFile($document, $request->file('file'), $request->user());

        return $this->done('Archivo adjuntado.');
    }

    public function void(Request $request, BillingDocument $document): RedirectResponse
    {
        Gate::authorize('void', $document);

        $data = $request->validate(['reason' => ['required', 'string', 'max:230']], attributes: ['reason' => 'motivo']);
        $this->documents->void($document, $data['reason']);

        return $this->done("{$document->code} anulado.");
    }

    public function updateIssuer(Request $request): RedirectResponse
    {
        Gate::authorize('updateIssuer', BillingDocument::class);

        $this->documents->updateIssuer($request->validate([
            'name' => ['required', 'string', 'max:120'],
            'legal_name' => ['nullable', 'string', 'max:150'],
            'tax_id' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:200'],
            'city' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
        ], attributes: [
            'name' => 'nombre', 'legal_name' => 'razón social', 'tax_id' => 'NIT', 'address' => 'dirección', 'city' => 'ciudad', 'phone' => 'teléfono', 'email' => 'correo',
        ]));

        return $this->done('Datos de tu empresa actualizados.');
    }

    private function created(BillingDocument $document, string $verb = 'listo'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => "{$document->type->label()} {$document->code}: {$verb}."]);

        return to_route('billing.documents.show', $document);
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
