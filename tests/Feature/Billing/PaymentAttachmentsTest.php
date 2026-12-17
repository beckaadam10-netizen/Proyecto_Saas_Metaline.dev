<?php

namespace Tests\Feature\Billing;

use App\Enums\Role;
use App\Models\Attachment;
use App\Models\Client;
use App\Models\FinancialObligation;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Comprobantes de los pagos y situación financiera del cliente (Paso 9,
 * entrega 2).
 */
class PaymentAttachmentsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Client $client;

    private PaymentMethod $cash;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->travelTo('2026-03-10 10:00:00');
        $this->admin = User::factory()->role(Role::Admin)->create();
        $this->client = Client::factory()->create();
        $this->cash = PaymentMethod::create(['name' => 'Efectivo', 'type' => 'efectivo', 'requires_reference' => false]);
        $this->actingAs(User::factory()->role(Role::Billing)->create());
    }

    private function payload(array $overrides = []): array
    {
        return [
            'client_id' => $this->client->id, 'submission_id' => (string) Str::uuid(), 'payment_method_id' => $this->cash->id,
            'service_type' => 'otro', 'concept' => 'Pago', 'currency' => 'BOB', 'amount' => '100', 'paid_on' => '2026-03-05', ...$overrides,
        ];
    }

    private function payment(array $overrides = []): Payment
    {
        $this->post(route('billing.payments.store'), $this->payload($overrides))->assertSessionHasNoErrors();

        return Payment::query()->latest('id')->firstOrFail();
    }

    private function pdf(string $name = 'recibo.pdf'): UploadedFile
    {
        return $this->file($name, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");
    }

    /**
     * Archivo real: los simulados de Laravel deducen el tipo por el nombre.
     */
    private function file(string $name, string $content): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'adj');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, null, null, true);
    }

    public function test_a_receipt_can_be_attached_when_registering_the_payment()
    {
        $data = $this->payload(['file' => $this->pdf('Recibo ñandú.pdf')]);
        $this->post(route('billing.payments.store'), $data)->assertSessionHasNoErrors();
        $this->post(route('billing.payments.store'), [...$data, 'file' => $this->pdf()])->assertSessionHasNoErrors(); // Doble envío.

        $file = Attachment::sole();
        $this->assertSame(['Recibo ñandú.pdf', 'application/pdf'], [$file->original_name, $file->mime_type]);
        $this->assertStringStartsWith('comprobantes/2026/', $file->path);
        Storage::disk('local')->assertExists($file->path);

        $payment = Payment::sole();
        $this->get(route('billing.payments.show', $payment))->assertInertia(fn (Assert $page) => $page->where('payment.attachments.0.name', 'Recibo ñandú.pdf'));
        $response = $this->get(route('billing.payments.attachments.show', [$payment, $file]))->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_only_safe_files_of_a_reasonable_size_are_accepted()
    {
        $payment = $this->payment();
        $send = fn (?UploadedFile $file) => $this->post(route('billing.payments.attachments.store', $payment), ['file' => $file]);

        $send(null)->assertSessionHasErrors('file');
        $send($this->file('virus.pdf', '<?php echo 1;'))->assertSessionHasErrors('file');
        $send($this->file('pagina.html', '<script>alert(1)</script>'))->assertSessionHasErrors('file');
        $send(UploadedFile::fake()->create('grande.pdf', 20481, 'application/pdf'))->assertSessionHasErrors('file');
        $this->post(route('billing.payments.store'), $this->payload(['file' => $this->file('x.pdf', 'texto')]))->assertSessionHasErrors('file');

        $this->assertSame([0, 1], [Attachment::count(), Payment::count()]);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_receipts_are_private_and_belong_to_their_payment()
    {
        $payment = $this->payment(['file' => $this->pdf()]);
        $other = $this->payment();
        $file = Attachment::sole();

        $this->get(route('billing.payments.attachments.show', [$other, $file]))->assertNotFound();
        $this->delete(route('billing.payments.attachments.destroy', [$other, $file]))->assertNotFound();

        $this->actingAs(User::factory()->role(Role::Support)->create());
        $this->get(route('billing.payments.attachments.show', [$payment, $file]))->assertForbidden();
        $this->post(route('billing.payments.attachments.store', $payment), ['file' => $this->pdf()])->assertForbidden();

        auth()->logout();
        $this->get(route('billing.payments.attachments.show', [$payment, $file]))->assertRedirect(route('login'));
    }

    public function test_a_receipt_is_only_removable_while_the_payment_is_pending()
    {
        $payment = $this->payment(['file' => $this->pdf('error.pdf')]);
        $wrong = Attachment::sole();

        $this->delete(route('billing.payments.attachments.destroy', [$payment, $wrong]))->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($wrong->path);
        $this->assertSame(['attachment_added', 'attachment_removed'], $payment->auditLogs()->where('event', 'like', 'attachment%')->orderBy('id')->pluck('event')->all());

        $this->post(route('billing.payments.attachments.store', $payment), ['file' => $this->pdf()])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('billing.payments.confirm', $payment));
        $kept = Attachment::sole();
        $this->delete(route('billing.payments.attachments.destroy', [$payment, $kept]))->assertSessionHasErrors('record');
        Storage::disk('local')->assertExists($kept->path);

        // Después de confirmar todavía se puede agregar; anulado, ya no.
        $this->post(route('billing.payments.attachments.store', $payment), ['file' => $this->pdf()])->assertSessionHasNoErrors();
        $this->post(route('billing.payments.void', $payment), ['reason' => 'Error', 'password' => 'password'])->assertSessionHasNoErrors();
        $this->post(route('billing.payments.attachments.store', $payment), ['file' => $this->pdf()])->assertSessionHasErrors('file');
        $this->assertCount(2, Storage::disk('local')->allFiles());
    }

    public function test_the_client_page_shows_debt_overdue_and_credit_per_currency()
    {
        $obligation = function (string $amount, string $due, string $currency = 'BOB') {
            $this->post(route('billing.obligations.store'), [
                'client_id' => $this->client->id, 'service_type' => 'otro', 'concept' => 'Servicio', 'currency' => $currency,
                'amount' => $amount, 'issued_on' => '2026-01-01', 'due_on' => $due,
            ])->assertSessionHasNoErrors();

            return FinancialObligation::query()->latest('id')->firstOrFail();
        };
        $overdue = $obligation('100.10', '2026-02-01');
        $obligation('50.20', '2026-04-01');
        $payment = $this->payment(['amount' => '70', 'allocations' => [$overdue->id => '30.05']]);
        $usd = $this->payment(['amount' => '20', 'currency' => 'USD']);

        $account = fn () => $this->get(route('clients.show', $this->client))->viewData('page')['props']['account'];

        // Sin confirmar no cambia nada.
        $this->assertEquals([['currency' => 'BOB', 'pending' => 150.3, 'overdue' => 100.1, 'credit' => 0]], $account()['totals']);

        $this->actingAs($this->admin);
        $this->post(route('billing.payments.confirm', $payment));
        $this->post(route('billing.payments.confirm', $usd));
        $this->post(route('billing.payments.refund', $usd), [
            'submission_id' => (string) Str::uuid(), 'allocation_id' => 'credito', 'payment_method_id' => $this->cash->id,
            'amount' => '5', 'refunded_on' => '2026-03-10', 'reason' => 'x', 'password' => 'password',
        ])->assertSessionHasNoErrors();

        $result = $account();
        $this->assertEquals([
            ['currency' => 'BOB', 'pending' => 120.25, 'overdue' => 70.05, 'credit' => 39.95],
            ['currency' => 'USD', 'pending' => 0, 'overdue' => 0, 'credit' => 15],
        ], $result['totals']);
        $this->assertCount(2, $result['obligations']);
        $this->assertEquals([15, 39.95], array_column($result['payments'], 'credit'));
    }
}
