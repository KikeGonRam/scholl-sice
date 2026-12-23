<?php

namespace App\Models;

use App\Domain\Shared\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradingConfig extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'scale_type',
        'min_score',
        'max_score',
        'round_scores',
        'max_absences_alert',
        'max_absences_percent',
        'block_report_on_debt',
    ];

    protected function casts(): array
    {
        return [
            'min_score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'round_scores' => 'boolean',
            'max_absences_alert' => 'integer',
            'max_absences_percent' => 'integer',
            'block_report_on_debt' => 'boolean',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /** Valores que usa una escuela que todavía no guarda su configuración. */
    public static function forSchool(School $school): self
    {
        return self::withoutGlobalScopes()->firstWhere('school_id', $school->id)
            ?? new self([
                'school_id' => $school->id,
                'scale_type' => 'numeric_10',
                'min_score' => 0,
                'max_score' => 10,
            ]);
    }

    /** Calificación mínima aprobatoria: 60 % de la escala (6 de 10, 60 de 100). */
    public function passingScore(): float
    {
        return round((float) $this->max_score * 0.6, 2);
    }

    public function isPassing(float|string|null $score): bool
    {
        return $score !== null && (float) $score >= $this->passingScore();
    }

    /** Letra equivalente, sin importar si la escala es de 10 o de 100. */
    public function literalFor(float $score): string
    {
        $percent = (float) $this->max_score > 0
            ? $score / (float) $this->max_score * 100
            : 0;

        return match (true) {
            $percent >= 90 => 'A',
            $percent >= 80 => 'B',
            $percent >= 70 => 'C',
            $percent >= 60 => 'D',
            default => 'F',
        };
    }

    public static function forCurrentSchool(): self
    {
        $school = app('current.school');

        return self::firstOrCreate(
            ['school_id' => $school->id],
            [
                'scale_type' => 'numeric_10',
                'min_score' => 0,
                'max_score' => 10,
                'round_scores' => true,
                'max_absences_alert' => 3,
                'max_absences_percent' => 20,
                'block_report_on_debt' => false,
            ]
        );
    }
}
