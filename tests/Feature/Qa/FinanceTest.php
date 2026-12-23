<?php

namespace Tests\Feature\Qa;

use App\Jobs\GenerateReceiptJob;
use App\Models\FeeConcept;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Scholarship;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\SchoolWorld;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    private SchoolWorld $w;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        $this->travelTo('2026-10-15 12:00:00');
        $this->w = SchoolWorld::make('cobranza');
        $this->actingAs($this->w->user('cashier'));
    }

    private function pay(float|string $amount, array $data = []): TestResponse
    {
        return $this->from('/')->post("/s/cobranza/finance/invoices/{$this->w->invoice->id}/payment", $data + [
            'amount' => $amount, 'payment_method' => 'cash', 'paid_at' => now()->toDateString(),
        ]);
    }

    public function test_partial_payment_keeps_the_balance(): void
    {
        $this->pay(300)->assertSessionHasNoErrors();

        $invoice = $this->w->invoice->fresh();
        $this->assertSame('partial', $invoice->status);
        $this->assertEqualsWithDelta(700, $invoice->balance, 0.001);
    }

    public function test_paying_the_balance_settles_the_invoice(): void
    {
        $this->pay(1000)->assertSessionHasNoErrors();

        $this->assertSame('paid', $this->w->invoice->fresh()->status);
        $this->assertEqualsWithDelta(0, $this->w->invoice->fresh()->balance, 0.001);
    }

    /** @return array<string, array{0: float|string}> */
    public static function invalidAmounts(): array
    {
        return ['mayor al saldo' => [1000.01], 'cero' => [0], 'negativo' => [-50], 'texto' => ['mil']];
    }

    #[DataProvider('invalidAmounts')]
    public function test_invalid_amounts_are_rejected(float|string $amount): void
    {
        $this->pay($amount)->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('payments', 1);
        $this->assertEqualsWithDelta(500, (float) $this->w->invoice->fresh()->paid_amount, 0.001);
    }

    public function test_a_cancelled_invoice_cannot_be_paid(): void
    {
        $this->patch("/s/cobranza/finance/invoices/{$this->w->invoice->id}/cancel")->assertSessionHas('success');

        $this->pay(100)->assertForbidden();
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_a_paid_invoice_cannot_be_cancelled(): void
    {
        $this->pay(1000);

        $this->patch("/s/cobranza/finance/invoices/{$this->w->invoice->id}/cancel")->assertForbidden();
        $this->assertSame('paid', $this->w->invoice->fresh()->status);
    }

    public function test_receipts_are_consecutive_private_and_downloadable(): void
    {
        $this->pay(100);
        $this->pay(100);

        $numbers = Payment::withoutGlobalScopes()->latest('id')->take(2)->pluck('receipt_number');
        $this->assertSame(['R2026-00002', 'R2026-00001'], $numbers->all());

        $payment = Payment::withoutGlobalScopes()->latest('id')->first();
        Storage::disk('local')->assertExists($payment->receiptPath());
        Storage::disk('public')->assertMissing($payment->receiptPath());

        $this->get("/s/cobranza/finance/payments/{$payment->id}/receipt")
            ->assertOk()->assertDownload('R2026-00002.pdf');
    }

    public function test_the_receipt_is_created_on_demand_when_the_queue_is_behind(): void
    {
        Queue::fake([GenerateReceiptJob::class]);
        $this->pay(100);
        $payment = Payment::withoutGlobalScopes()->latest('id')->first();
        Storage::disk('local')->assertMissing($payment->receiptPath());
        Queue::assertPushed(GenerateReceiptJob::class, 1);

        Queue::swap(app('queue'));
        $payment->refresh();
        (new GenerateReceiptJob($payment->id, $payment->school_id))->handle();

        Storage::disk('local')->assertExists($payment->receiptPath());
    }

    private function newInvoice(array $data = []): Invoice
    {
        $this->post('/s/cobranza/finance/invoices', $data + [
            'student_id' => $this->w->student->id,
            'fee_concept_id' => $this->w->concept->id,
            'subtotal' => 1000,
            'due_date' => now()->addMonth()->toDateString(),
        ])->assertSessionHasNoErrors();

        return Invoice::withoutGlobalScopes()->latest('id')->first();
    }

    private function scholarship(array $data): Scholarship
    {
        return Scholarship::create($data + [
            'school_id' => $this->w->school->id,
            'student_id' => $this->w->student->id,
            'name' => 'Beca', 'discount_percent' => 0, 'fixed_discount' => 0,
            'start_date' => now()->subMonth()->toDateString(), 'active' => true,
        ]);
    }

    public function test_a_scholarship_discounts_the_charge(): void
    {
        $this->scholarship(['discount_percent' => 25, 'fixed_discount' => 50]);

        $invoice = $this->newInvoice();

        $this->assertEquals(300, $invoice->discount_amount);
        $this->assertEquals(700, $invoice->total);
    }

    public function test_a_full_scholarship_never_leaves_a_negative_or_pending_charge(): void
    {
        $this->scholarship(['discount_percent' => 100, 'fixed_discount' => 200]);

        $invoice = $this->newInvoice();

        $this->assertEquals(1000, $invoice->discount_amount);
        $this->assertEquals(0, $invoice->total);
        $this->assertSame('paid', $invoice->status);
    }

    public function test_expired_inactive_or_other_concept_scholarships_do_not_apply(): void
    {
        $other = FeeConcept::factory()->create(['school_id' => $this->w->school->id]);
        $this->scholarship(['discount_percent' => 50, 'end_date' => now()->subDay()->toDateString()]);
        $this->scholarship(['discount_percent' => 50, 'active' => false]);
        $this->scholarship(['discount_percent' => 50, 'fee_concept_id' => $other->id]);

        $this->assertEquals(1000, $this->newInvoice()->total);
    }

    private function generate(array $data = []): void
    {
        $this->post('/s/cobranza/finance/generate-charges', $data + [
            'fee_concept_id' => $this->w->concept->id,
            'school_year_id' => $this->w->year->id,
            'reference_month' => '2026-11',
        ])->assertSessionHasNoErrors();
    }

    public function test_monthly_charges_are_generated_once_per_active_student(): void
    {
        $id = ['school_id' => $this->w->school->id];
        $this->w->concept->update(['education_levels' => null, 'due_day' => 10]);
        Student::factory()->create($id + ['status' => 'active']);
        Student::factory()->create($id + ['status' => 'withdrawn']);

        $this->generate();
        $this->generate();

        $charges = Invoice::withoutGlobalScopes()->where('reference_month', '2026-11')->get();
        $this->assertCount(2, $charges);
        $this->assertSame(['2026-11-10'], $charges->map(fn ($i) => $i->due_date->toDateString())->unique()->values()->all());
    }

    public function test_a_cancelled_charge_can_be_generated_again(): void
    {
        $this->w->concept->update(['education_levels' => null]);
        $this->generate();
        Invoice::withoutGlobalScopes()->where('reference_month', '2026-11')->update(['status' => 'cancelled']);

        $this->generate();

        $this->assertSame(1, Invoice::withoutGlobalScopes()
            ->where('reference_month', '2026-11')->where('status', 'pending')->count());
    }

    public function test_a_charge_is_never_born_overdue(): void
    {
        $this->w->concept->update(['education_levels' => null, 'due_day' => 15]);
        $this->generate(['reference_month' => '2026-10']);
        $this->assertSame('2026-10-15', Invoice::withoutGlobalScopes()->where('reference_month', '2026-10')->first()->due_date->toDateString());

        $this->w->concept->update(['due_day' => 14]);
        $this->generate(['reference_month' => '2026-09']);
        $this->assertSame('2026-11-14', Invoice::withoutGlobalScopes()->where('reference_month', '2026-09')->first()->due_date->toDateString());
    }

    public function test_the_nightly_command_marks_only_what_is_really_overdue(): void
    {
        $make = fn (string $due, string $status) => Invoice::factory()->create([
            'school_id' => $this->w->school->id, 'student_id' => $this->w->student->id,
            'fee_concept_id' => $this->w->concept->id, 'due_date' => $due, 'status' => $status,
        ])->id;
        $late = $make('2026-10-14', 'pending');
        $today = $make('2026-10-15', 'pending');
        $paid = $make('2026-10-01', 'paid');
        $cancelled = $make('2026-10-01', 'cancelled');

        $this->artisan('finance:mark-overdue')->assertSuccessful();

        $status = Invoice::withoutGlobalScopes()->pluck('status', 'id');
        $this->assertSame(
            ['overdue', 'pending', 'paid', 'cancelled'],
            [$status[$late], $status[$today], $status[$paid], $status[$cancelled]]
        );
    }

    public function test_cancelled_charges_do_not_count_in_any_balance(): void
    {
        Invoice::factory()->create([
            'school_id' => $this->w->school->id, 'student_id' => $this->w->student->id,
            'fee_concept_id' => $this->w->concept->id, 'total' => 9000, 'paid_amount' => 0, 'status' => 'cancelled',
        ]);
        $id = $this->w->student->id;

        foreach ([
            'cashier' => "/s/cobranza/finance/students/{$id}",
            'student' => '/student/finance',
            'guardian' => "/parent/students/{$id}/finance",
        ] as $role => $url) {
            $this->flushSession();
            $this->actingAs($this->w->user($role))->get($url)
                ->assertInertia(fn ($page) => $page->where('totals.total_balance', fn ($v) => (float) $v === 1000.0));
        }
    }

    /** @return array<string, array{0: string}> */
    public static function pdfs(): array
    {
        return [
            'ingresos' => ['/s/cobranza/reports/income/pdf?from=2026-10-01&to=2026-10-31'],
            'estado de cuenta' => ['/s/cobranza/reports/account-statement/{student}/pdf'],
        ];
    }

    #[DataProvider('pdfs')]
    public function test_finance_reports_are_real_pdfs(string $url): void
    {
        $response = $this->get(str_replace('{student}', (string) $this->w->student->id, $url));

        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_the_income_report_rejects_an_inverted_range(): void
    {
        $this->from('/')->get('/s/cobranza/reports/income/pdf?from=2026-10-31&to=2026-10-01')
            ->assertSessionHasErrors('to');
    }
}
