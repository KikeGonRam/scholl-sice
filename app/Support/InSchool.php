<?php

namespace App\Support;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

final class InSchool
{
    /**
     * Como la regla "exists", pero solo acepta registros de la escuela activa.
     * Evita que un formulario mezcle datos de dos escuelas.
     */
    public static function exists(string $table, string $column = 'id'): Exists
    {
        return Rule::exists($table, $column)->where('school_id', app('current.school')->id);
    }
}
