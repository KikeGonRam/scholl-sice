<?php

namespace App\Domain\Academic\Actions;

use App\Domain\Academic\Services\PeriodGeneratorService;
use App\Http\Requests\StoreSchoolYearRequest;
use App\Models\School;
use App\Models\SchoolYear;

class CreateSchoolYearAction
{
    public function __construct(
        private PeriodGeneratorService $generator
    ) {}

    public function execute(
        StoreSchoolYearRequest $request,
        School $school
    ): SchoolYear {
        $data = $request->validated();
        $data['school_id'] = $school->id;
        $data['status'] = 'draft';
        $data['is_current'] = false;
        $data['periods_count'] = PeriodGeneratorService::countFor($data['period_type']);

        $schoolYear = SchoolYear::create($data);

        $this->generator->generate($schoolYear);

        return $schoolYear->load('periods');
    }
}
