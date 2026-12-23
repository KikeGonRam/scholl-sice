@extends('pdf.layout')
@section('title', 'Reporte de ingresos')
@php($methods = ['cash' => 'Efectivo', 'transfer' => 'Transferencia', 'card' => 'Tarjeta', 'check' => 'Cheque', 'other' => 'Otro'])
@section('body')
    <p class="muted">Del {{ $from->format('d/m/Y') }} al {{ $to->format('d/m/Y') }}</p>
    <table>
        <thead><tr><th>Recibo</th><th>Fecha</th><th>Alumno</th><th>Concepto</th><th>Método</th><th class="num">Monto</th></tr></thead>
        <tbody>
            @forelse($payments as $payment)
                <tr>
                    <td>{{ $payment->receipt_number }}</td>
                    <td>{{ $payment->paid_at->format('d/m/Y') }}</td>
                    <td>{{ $payment->invoice?->student?->full_name ?? '—' }}</td>
                    <td>{{ $payment->invoice?->feeConcept?->name ?? '—' }}</td>
                    <td>{{ $methods[$payment->payment_method] ?? $payment->payment_method }}</td>
                    <td class="num">${{ number_format((float) $payment->amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">No hay pagos en este periodo.</td></tr>
            @endforelse
            @foreach($byMethod as $method => $amount)
                <tr><td colspan="5" class="num muted">{{ $methods[$method] ?? $method }}</td><td class="num">${{ number_format((float) $amount, 2) }}</td></tr>
            @endforeach
            <tr class="total"><td colspan="5">Total cobrado</td><td class="num">${{ number_format((float) $byMethod->sum(), 2) }}</td></tr>
        </tbody>
    </table>
@endsection
