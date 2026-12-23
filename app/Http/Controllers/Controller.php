<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

abstract class Controller
{
    /**
     * Impide capturar datos de alumnos que no están inscritos en el grupo.
     *
     * @param  list<array{student_id: int|string}>  $rows
     */
    protected function abortUnlessEnrolled(int $groupId, array $rows): void
    {
        $ids = array_unique(array_column($rows, 'student_id'));

        $enrolled = DB::table('group_student')
            ->where('group_id', $groupId)
            ->whereIn('student_id', $ids)
            ->count();

        abort_unless($enrolled === count($ids), 422, 'Hay alumnos que no están inscritos en este grupo.');
    }
}
