<?php

namespace Tests\Unit;

use App\Domain\Finance\Services\CachedIncomeReportService;
use App\Models\FeeConcept;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\School;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CachedIncomeReportServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_aggregates_summary_and_stores_cache(): void
    {
        $school = School::factory()->create();
        $student = Student::factory()->create(['school_id' => $school->id]);
        $concept = FeeConcept::factory()->create(['school_id' => $school->id]);

        $invoice = Invoice::factory()->create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'fee_concept_id' => $concept->id,
            'total' => 2000,
            'paid_amount' => 2000,
            'status' => 'paid',
        ]);

        Payment::factory()->create([
            'school_id' => $school->id,
            'invoice_id' => $invoice->id,
            'amount' => 1500,
            'payment_method' => 'cash',
            'paid_at' => '2025-01-10',
        ]);

        Payment::factory()->create([
            'school_id' => $school->id,
            'invoice_id' => $invoice->id,
            'amount' => 500,
            'payment_method' => 'card',
            'paid_at' => '2025-01-15',
        ]);

        $service = app(CachedIncomeReportService::class);

        $summary = $service->summary($school->id, '2025-01-01', '2025-01-31');

        $this->assertEquals(2000.0, (float) $summary->total);
        $this->assertEquals(1500.0, (float) $summary->cash);
        $this->assertEquals(500.0, (float) $summary->card);

        $cacheKey = 'finance:summary:' . $school->id . ':2025-01-01:2025-01-31';
        $this->assertTrue(Cache::has($cacheKey));
    }

    public function test_it_returns_overdue_count(): void
    {
        $school = School::factory()->create();
        $student = Student::factory()->create(['school_id' => $school->id]);
        $concept = FeeConcept::factory()->create(['school_id' => $school->id]);

        Invoice::factory()->create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'fee_concept_id' => $concept->id,
            'status' => 'pending',
            'due_date' => now()->subDays(5)->toDateString(),
        ]);

        Invoice::factory()->create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'fee_concept_id' => $concept->id,
            'status' => 'paid',
            'due_date' => now()->subDays(10)->toDateString(),
        ]);

        $service = app(CachedIncomeReportService::class);
        $count = $service->overdueCount($school->id);

        $this->assertSame(1, $count);
        $this->assertTrue(Cache::has('finance:overdue:' . $school->id));
    }
}
