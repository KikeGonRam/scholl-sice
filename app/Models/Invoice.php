<?php

namespace App\Models;

use App\Domain\Shared\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use BelongsToSchool, HasFactory, SoftDeletes;

    protected $fillable = [
        'school_id', 'student_id', 'fee_concept_id',
        'school_year_id', 'period_id', 'folio',
        'subtotal', 'discount_amount', 'surcharge_amount',
        'total', 'paid_amount', 'due_date', 'issue_date',
        'status', 'reference_month', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'surcharge_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'due_date' => 'date',
            'issue_date' => 'date',
        ];
    }

    public function getBalanceAttribute(): float
    {
        return (float) $this->total - (float) $this->paid_amount;
    }

    public function getIsOverdueAttribute(): bool
    {
        // Un cargo que vence hoy todavía está a tiempo.
        return ! in_array($this->status, ['paid', 'cancelled'], true)
            && $this->due_date->lt(today());
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Borrador',
            'pending' => 'Pendiente',
            'partial' => 'Pago parcial',
            'paid' => 'Pagado',
            'overdue' => 'Vencido',
            'cancelled' => 'Cancelado',
            default => $this->status,
        };
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function feeConcept(): BelongsTo
    {
        return $this->belongsTo(FeeConcept::class);
    }

    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Cargado, pagado y pendiente de un alumno. Lo cancelado no se debe.
     *
     * @return array{total_charged: float, total_paid: float, total_balance: float}
     */
    public static function totalsFor(int $studentId): array
    {
        $sums = self::withoutGlobalScopes()
            ->where('student_id', $studentId)
            ->where('status', '!=', 'cancelled')
            ->whereNull('deleted_at')
            ->selectRaw('SUM(total) AS charged, SUM(paid_amount) AS paid')
            ->toBase()
            ->first();

        return [
            'total_charged' => (float) $sums->charged,
            'total_paid' => (float) $sums->paid,
            'total_balance' => round($sums->charged - $sums->paid, 2),
        ];
    }

    public function scopePending($query)
    {
        return $query->whereIn('status', ['pending', 'partial', 'overdue']);
    }

    public function scopeOverdue($query)
    {
        return $query->whereNotIn('status', ['paid', 'cancelled'])
            ->where('due_date', '<', today());
    }
}
