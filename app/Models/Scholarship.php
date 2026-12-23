<?php

namespace App\Models;

use App\Domain\Shared\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Scholarship extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'student_id', 'fee_concept_id',
        'name', 'discount_percent', 'fixed_discount',
        'start_date', 'end_date', 'active', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'discount_percent' => 'decimal:2',
            'fixed_discount' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
            'active' => 'boolean',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function feeConcept(): BelongsTo
    {
        return $this->belongsTo(FeeConcept::class);
    }

    /**
     * Descuento que le toca a un cargo según la beca vigente del alumno.
     * Nunca es mayor que el propio cargo.
     */
    public static function discountFor(int $studentId, int $feeConceptId, float $subtotal): float
    {
        $scholarship = self::withoutGlobalScopes()
            ->where('student_id', $studentId)
            ->where('active', true)
            ->where(fn ($q) => $q
                ->where('fee_concept_id', $feeConceptId)
                ->orWhereNull('fee_concept_id'))
            ->whereDate('start_date', '<=', today())
            ->where(fn ($q) => $q
                ->whereNull('end_date')
                ->orWhereDate('end_date', '>=', today()))
            // La beca de un concepto específico gana a la general.
            ->orderByRaw('fee_concept_id IS NULL')
            ->first();

        if (! $scholarship) {
            return 0.0;
        }

        $discount = $subtotal * (float) $scholarship->discount_percent / 100
            + (float) $scholarship->fixed_discount;

        return round(min($subtotal, $discount), 2);
    }

    public function isActiveOn(string $date): bool
    {
        return $this->active
            && $this->start_date->lte($date)
            && (is_null($this->end_date) || $this->end_date->gte($date));
    }
}
