<?php

namespace App\Domain\Academic\Actions;

use App\Domain\Academic\Services\PeriodGeneratorService;
use App\Http\Requests\UpdateSchoolYearRequest;
use App\Models\SchoolYear;

class UpdateSchoolYearAction
{
    public function __construct(
        private PeriodGeneratorService $generator
    ) {}

    public function execute(
        UpdateSchoolYearRequest $request,
        SchoolYear $schoolYear
    ): SchoolYear {
        $data = $request->validated();

        $schoolYear->update($data);

        // Regenerar períodos si cambia tipo, fechas o período
        $regenerate = array_intersect_key($data, array_flip([
            'start_date', 'end_date', 'period_type',
        ]));

        if (! empty($regenerate) && $schoolYear->isEditable()) {
            $this->generator->generate($schoolYear->fresh());
        }

        return $schoolYear->fresh()->load('periods');
    }
}
