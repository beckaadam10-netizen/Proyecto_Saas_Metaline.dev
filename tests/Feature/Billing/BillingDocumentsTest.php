<?php

namespace Tests\Feature\Billing;

use App\Enums\Currency;
use App\Enums\Role;
use App\Models\Attachment;
use App\Models\BillingDocument;
use App\Models\BillingIssuer;
use App\Models\Client;
use App\Models\FinancialObligation;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Support\DocumentPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use LogicException;
use Tests\TestCase;

/**
 * Proformas, recibos y facturas registradas (Paso 9, entrega 3).
 */
class BillingDocumentsTest extends TestCase
{
    use RefreshDatabase;

    private User $billing;

    private User $admin;

    private Client $client;

    private FinancialObligation $obligation;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->travelTo('2026-03-10 10:00:00');
        $this->billing = User::factory()->role(Role::Billing)->create();
        $this->admin = User::factory()->role(Role::Admin)->create();
        $this->client = Client::factory()->create(['trade_name' => 'Estudio Ñandú', 'legal_name' => 'Ñandú S.R.L.', 'tax_id' => '123456']);
        $this->actingAs($this->billing);
        $this->post(route('billing.obligations.store'), [
            'client_id' => $this->client->id, 'service_type' => 'otro', 'concept' => 'Página web', 'currency' => 'BOB',
            'amount' => '750.50', 'issued_on' => '2026-03-01', 'due_on' => '2026-03-31',
        ])->assertSessionHasNoErrors();
        $this->obligation = FinancialObligation::sole();
    }

    private function payment(string $amount, bool $confirmed = true): Payment
    {
        $cash = PaymentMethod::query()->firstOrCreate(['name' => 'Efectivo'], ['type' => 'efectivo', 'requires_reference' => false]);
        $this->actingAs($this->billing)->post(route('billing.payments.store'), [
            'client_id' => $this->client->id, 'submission_id' => (string) Str::uuid(), 'payment_method_id' => $cash->id, 'service_type' => 'otro',
            'concept' => 'Pago web', 'currency' => 'BOB', 'amount' => $amount, 'paid_on' => '2026-03-05',
            'allocations' => [$this->obligation->id => min((float) $amount, 750.50)],
        ])->assertSessionHasNoErrors();
        $payment = Payment::query()->latest('id')->firstOrFail();

        if ($confirmed) {
            $this->actingAs($this->admin)->post(route('billing.payments.confirm', $payment))->assertSessionHasNoErrors();
            $this->actingAs($this->billing);
        }

        return $payment->refresh();
    }

    private function invoice(array $overrides = [])
    {
        return $this->post(route('billing.documents.invoices.store'), [
            'client_id' => $this->client->id, 'obligation_id' => $this->obligation->id, 'fiscal_number' => '00125', 'concept' => 'Página web',
            'currency' => 'BOB', 'subtotal' => '750.50', 'issued_on' => '2026-03-09', ...$overrides,
        ]);
    }

    private function shownStatus(BillingDocument $document): string
    {
        return $this->get(route('billing.documents.show', $document))->viewData('page')['props']['document']['status'];
    }

    private function html(BillingDocument $document): string
    {
        return view('documents.pdf', [
            'document' => $document->refresh(), 'voided' => $document->isVoid(), 'words' => DocumentPdf::words($document->total, $document->currency),
            'money' => fn ($amount) => DocumentPdf::money($amount, $document->currency),
        ])->render();
    }

    // ── Proforma ─────────────────────────────────────────────────────

    public function test_a_proforma_asks_for_the_current_balance_and_replaces_the_previous_one()
    {
        $create = fn () => $this->post(route('billing.documents.proforma', $this->obligation), ['due_on' => '2026-03-20', 'notes' => "Línea 1\n<b>2</b>"]);
        $create()->assertSessionHasNoErrors();
        $first = BillingDocument::sole();
        $this->assertSame(['PRF-000001', '750.50', '2026-03-20'], [$first->code, $first->total, $first->due_on->toDateString()]);

        $this->payment('250.50');
        $this->assertSame('parcial', $this->shownStatus($first));
        $create()->assertSessionHasNoErrors();

        $second = BillingDocument::query()->latest('id')->first();
        $this->assertSame(['PRF-000002', '500.00', 'anulada', 'parcial'], [$second->code, $second->total, $this->shownStatus($first), $this->shownStatus($second)]);

        $html = $this->html($second);
        foreach (['Sin valor fiscal', 'Ñandú S.R.L.', 'NIT 123456', 'Bs 500,00', '- Bs 250,50', 'Quinientos 00/100 bolivianos', 'Línea 1<br />', '&lt;b&gt;2&lt;/b&gt;'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringContainsString('>ANULADO<', $this->html($first));

        // Pagada por completo, ya no hay nada que cobrar.
        $this->payment('500');
        $this->assertSame('pagada', $this->shownStatus($second));
        $create()->assertSessionHasErrors('record');
    }

    public function test_cancelling_the_account_invalidates_its_proforma()
    {
        $this->post(route('billing.documents.proforma', $this->obligation))->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('billing.obligations.cancel', $this->obligation), ['reason' => 'x'])->assertSessionHasNoErrors();

        $this->assertSame('anulada', $this->shownStatus(BillingDocument::sole()));
        $codes = fn (string $status) => array_column($this->get(route('billing.documents.index', ['estado' => $status]))->viewData('page')['props']['documents']['data'], 'code');
        $this->assertSame([['PRF-000001'], []], [$codes('anulados'), $codes('vigentes')]);
    }

    // ── Recibo ───────────────────────────────────────────────────────

    public function test_only_a_confirmed_payment_gets_one_receipt()
    {
        $pending = $this->payment('100', confirmed: false);
        $this->post(route('billing.documents.receipt', $pending))->assertSessionHasErrors('record');

        $payment = $this->payment('800');
        $this->post(route('billing.documents.receipt', $payment))->assertSessionHasNoErrors();
        $this->post(route('billing.documents.receipt', $payment))->assertSessionHasNoErrors();

        $receipt = BillingDocument::sole();
        $this->assertSame(['REC-000001', '800.00'], [$receipt->code, $receipt->total]);
        $html = $this->html($receipt);
        foreach (['Página web', 'Bs 750,50', 'Saldo a favor del cliente', 'Bs 49,50', 'Ochocientos 00/100 bolivianos', 'no es una factura'] as $text) {
            $this->assertStringContainsString($text, $html);
        }

        $this->get(route('billing.payments.show', $payment))->assertInertia(fn (Assert $page) => $page
            ->where('can.receipt', false)->where('documents.0.code', 'REC-000001'));

        // Anular el pago invalida el recibo.
        $this->actingAs($this->admin)->post(route('billing.payments.void', $payment), ['reason' => 'x', 'password' => 'password'])->assertSessionHasNoErrors();
        $this->assertSame('anulada', $this->shownStatus($receipt));
        $this->assertStringContainsString('>ANULADO<', $this->html($receipt));
    }

    public function test_the_pdf_is_private_and_downloadable()
    {
        $this->post(route('billing.documents.receipt', $this->payment('100')));
        $receipt = BillingDocument::sole();

        $inline = $this->get(route('billing.documents.file', $receipt))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $inline->getContent());
        $this->assertStringContainsString('no-store', $inline->headers->get('Cache-Control'));
        $this->get(route('billing.documents.file', ['document' => $receipt, 'descargar' => 1]))->assertHeader('Content-Disposition', 'attachment; filename="REC-000001.pdf"');

        $this->actingAs(User::factory()->role(Role::Support)->create());
        foreach (['index', 'invoices.create'] as $name) {
            $this->get(route("billing.documents.{$name}"))->assertForbidden();
        }
        $this->get(route('billing.documents.show', $receipt))->assertForbidden();
        $this->get(route('billing.documents.file', $receipt))->assertForbidden();

        auth()->logout();
        $this->get(route('billing.documents.file', $receipt))->assertRedirect(route('login'));
    }

    public function test_an_issued_document_keeps_the_original_data()
    {
        $this->post(route('billing.documents.proforma', $this->obligation));
        $document = BillingDocument::sole();

        $issuer = ['name' => 'Metaline', 'legal_name' => 'Metaline S.R.L.', 'tax_id' => '999', 'email' => 'hola@example.test'];
        $this->put(route('billing.documents.issuer'), $issuer)->assertForbidden();
        $this->actingAs($this->admin);
        $this->put(route('billing.documents.issuer'), [...$issuer, 'email' => 'mal'])->assertSessionHasErrors('email');
        $this->put(route('billing.documents.issuer'), $issuer)->assertSessionHasNoErrors();
        $this->client->forceFill(['legal_name' => 'Otra S.A.'])->save();

        $this->assertSame(['Metaline.dev', 'Ñandú S.R.L.'], [$document->refresh()->issuer['name'], $document->recipient['legal_name']]);
        $this->post(route('billing.documents.proforma', $this->obligation));
        $this->assertSame('999', BillingDocument::query()->latest('id')->first()->issuer['tax_id']);
        $this->assertSame(1, BillingIssuer::count());

        $this->expectException(LogicException::class);
        $document->update(['total' => '1.00']);
    }

    // ── Facturas registradas ─────────────────────────────────────────

    public function test_an_invoice_is_registered_once_with_its_totals_and_file()
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'fac');
        file_put_contents($path, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");
        $pdf = fn () => new UploadedFile($path, 'factura.pdf', null, null, true);

        $this->invoice(['fiscal_number' => '', 'issued_on' => '2026-03-11', 'due_on' => '2026-03-01', 'discount' => '-1'])->assertSessionHasErrors(['fiscal_number', 'issued_on', 'discount']);
        $this->invoice(['discount' => '750.50'])->assertSessionHasErrors('discount');

        $this->invoice(['discount' => '50.50', 'tax' => '10', 'file' => $pdf()])->assertSessionHasNoErrors();
        $invoice = BillingDocument::sole();
        $this->assertSame(['FAC-000001', '710.00', '00125'], [$invoice->code, $invoice->total, $invoice->fiscal_number]);
        $this->get(route('billing.documents.file', $invoice))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        // El mismo número no se repite, aunque cambien los ceros. Tampoco queda el archivo suelto.
        $this->invoice(['fiscal_number' => '125', 'file' => $pdf()])->assertSessionHasErrors('fiscal_number');
        $this->assertSame([1, 1], [BillingDocument::count(), count(Storage::disk('local')->allFiles())]);
        $this->invoice(['fiscal_number' => '125', 'fiscal_series' => 'B'])->assertSessionHasNoErrors();

        // Anulada por error de registro, se puede volver a anotar.
        $this->post(route('billing.documents.void', $invoice), ['reason' => 'x'])->assertForbidden();
        $this->actingAs($this->admin);
        $this->post(route('billing.documents.void', $invoice), [])->assertSessionHasErrors('reason');
        $this->post(route('billing.documents.void', $invoice), ['reason' => 'Mal registrada'])->assertSessionHasNoErrors();
        $this->post(route('billing.documents.void', $invoice), ['reason' => 'Otra'])->assertSessionHasErrors('record');
        $this->invoice()->assertSessionHasNoErrors();
    }

    public function test_an_invoice_without_file_accepts_it_once_later()
    {
        $this->invoice()->assertSessionHasNoErrors();
        $invoice = BillingDocument::sole();
        $this->get(route('billing.documents.file', $invoice))->assertNotFound();

        $path = (string) tempnam(sys_get_temp_dir(), 'fac');
        file_put_contents($path, "%PDF-1.4\n%%EOF");
        $attach = fn () => $this->post(route('billing.documents.attach', $invoice), ['file' => new UploadedFile($path, 'factura.pdf', null, null, true)]);

        $attach()->assertSessionHasNoErrors();
        $attach()->assertSessionHasErrors('file');
        $this->assertSame([1, 1], [Attachment::count(), count(Storage::disk('local')->allFiles())]);
    }

    public function test_an_invoice_must_match_the_linked_record()
    {
        $other = Client::factory()->create();
        $this->invoice(['client_id' => $other->id])->assertSessionHasErrors('obligation_id');
        $this->invoice(['currency' => 'USD'])->assertSessionHasErrors('currency');
        $this->invoice(['obligation_id' => null, 'currency' => 'USD', 'client_id' => $other->id])->assertSessionHasNoErrors();

        $this->get(route('billing.documents.invoices.create', ['cuenta' => $this->obligation->id]))->assertInertia(fn (Assert $page) => $page
            ->where('source.code', $this->obligation->code)->where('selectedClient', (string) $this->client->id));
    }

    // ── Listado ──────────────────────────────────────────────────────

    public function test_the_list_filters_without_repeated_queries()
    {
        $this->post(route('billing.documents.proforma', $this->obligation));
        $this->post(route('billing.documents.receipt', $this->payment('100')));
        $this->invoice();

        $codes = fn (array $query) => array_column($this->get(route('billing.documents.index', $query))->viewData('page')['props']['documents']['data'], 'code');
        $this->assertSame(['REC-000001'], $codes(['tipo' => 'recibo']));
        $this->assertSame(['FAC-000001'], $codes(['q' => '00125']));
        $this->assertCount(3, $codes(['cliente' => $this->client->id, 'estado' => 'vigentes']));
        $this->get(route('billing.documents.index', ['tipo' => 'x']))->assertRedirect(route('billing.documents.index'));

        $count = function (): int {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get(route('billing.documents.index'))->assertOk();

            return count(DB::getQueryLog());
        };
        $count();
        $before = $count();
        foreach (range(200, 205) as $number) {
            $this->invoice(['fiscal_number' => (string) $number])->assertSessionHasNoErrors();
        }
        $this->assertSame($before, $count());
    }

    public function test_amounts_in_words()
    {
        $this->assertSame('Mil doscientos treinta y cuatro 05/100 bolivianos', DocumentPdf::words('1234.05', Currency::Boliviano));
        $this->assertSame('Cero 50/100 dólares', DocumentPdf::words('0.50', Currency::Dollar));
    }
}
