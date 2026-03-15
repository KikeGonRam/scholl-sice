<?php

namespace App\Console\Commands;

use App\Domain\Finance\Services\ChargeGeneratorService;
use App\Models\School;
use Illuminate\Console\Command;

class MarkOverdueInvoicesCommand extends Command
{
    protected $signature   = 'finance:mark-overdue';
    protected $description = 'Marca como vencidos los cargos no pagados con fecha pasada';

    public function handle(ChargeGeneratorService $service): void
    {
        $total = 0;

        School::where('active', true)->each(function (School $school) use ($service, &$total) {
            // Inyectar school en el singleton para que los scopes funcionen
            app()->instance('current.school', $school);
            $count  = $service->markOverdue($school);
            $total += $count;
            $this->line("  {$school->name}: {$count} cargos marcados");
        });

        $this->info("✅ Total: {$total} cargos marcados como vencidos.");
    }
}
