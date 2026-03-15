<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px;
               color: #1a1a1a; padding: 20px; }
        .header { text-align: center; border-bottom: 2px solid #059669;
                  padding-bottom: 10px; margin-bottom: 14px; }
        .school-name { font-size: 15px; font-weight: bold; color: #059669; }
        .receipt-title { font-size: 13px; font-weight: bold;
                         margin-top: 6px; text-transform: uppercase; }
        .receipt-num   { font-size: 11px; color: #6b7280; }
        .section       { margin-bottom: 12px; }
        .section-title { font-weight: bold; font-size: 10px;
                         text-transform: uppercase; color: #6b7280;
                         border-bottom: 1px solid #e5e7eb;
                         padding-bottom: 3px; margin-bottom: 6px; }
        .row           { display: flex; justify-content: space-between;
                         margin-bottom: 3px; font-size: 10px; }
        .label         { color: #6b7280; }
        .value         { font-weight: 500; }
        .total-box     { background: #f0fdf4; border: 1px solid #bbf7d0;
                         border-radius: 6px; padding: 10px;
                         text-align: center; margin: 14px 0; }
        .total-label   { font-size: 10px; color: #6b7280; }
        .total-amount  { font-size: 22px; font-weight: bold; color: #059669; }
        .footer        { text-align: center; font-size: 9px; color: #9ca3af;
                         border-top: 1px solid #e5e7eb; padding-top: 8px; }
        .stamp         { border: 2px solid #059669; color: #059669;
                         border-radius: 6px; display: inline-block;
                         padding: 4px 12px; font-weight: bold;
                         font-size: 13px; margin-top: 10px; }
    </style>
</head>
<body>
<div class="header">
    <div class="school-name">{{ $school->name }}</div>
    <div class="receipt-title">Recibo de Pago</div>
    <div class="receipt-num">N° {{ $payment->receipt_number }}</div>
</div>

<div class="section">
    <div class="section-title">Alumno</div>
    <div class="row">
        <span class="label">Nombre</span>
        <span class="value">{{ $payment->invoice->student->full_name }}</span>
    </div>
    <div class="row">
        <span class="label">Matrícula</span>
        <span class="value">{{ $payment->invoice->student->enrollment_number ?? '—' }}</span>
    </div>
</div>

<div class="section">
    <div class="section-title">Concepto</div>
    <div class="row">
        <span class="label">Concepto</span>
        <span class="value">{{ $payment->invoice->feeConcept->name }}</span>
    </div>
    <div class="row">
        <span class="label">Folio cargo</span>
        <span class="value">{{ $payment->invoice->folio }}</span>
    </div>
    <div class="row">
        <span class="label">Método de pago</span>
        <span class="value">{{ ucfirst($payment->payment_method) }}</span>
    </div>
    @if($payment->reference)
    <div class="row">
        <span class="label">Referencia</span>
        <span class="value">{{ $payment->reference }}</span>
    </div>
    @endif
</div>

<div class="total-box">
    <div class="total-label">Monto pagado</div>
    <div class="total-amount">${{ number_format($payment->amount, 2) }}</div>
    <div class="total-label">Fecha: {{ \Carbon\Carbon::parse($payment->paid_at)->format('d/m/Y') }}</div>
</div>

<div style="text-align:center">
    <div class="stamp">PAGADO</div>
</div>

<div class="footer" style="margin-top: 20px">
    Registrado por: {{ $payment->registeredBy->name ?? 'Sistema' }} ·
    {{ now()->format('d/m/Y H:i') }}<br>
    SICE — Sistema de Control Escolar
</div>
</body>
</html>
