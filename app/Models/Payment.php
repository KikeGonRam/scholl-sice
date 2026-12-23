<?php

namespace App\Models;

use App\Domain\Shared\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use BelongsToSchool, HasFactory;

    protected $fillable = [
        'school_id', 'invoice_id', 'registered_by',
        'receipt_number', 'amount', 'payment_method',
        'paid_at', 'reference', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'date',
        ];
    }

    /** Ruta del recibo en el disco privado (contiene datos personales). */
    public function receiptPath(): string
    {
        return "schools/{$this->school_id}/receipts/{$this->receipt_number}.pdf";
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }
}
