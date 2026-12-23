@extends('pdf.layout')
@section('title', 'Estado de cuenta')
@section('body')
    <table class="info">
        <tr><td class="muted">Alumno</td><td>{{ $student->full_name }}</td><td class="muted">Matrícula</td><td>{{ $student->enrollment_number ?? '—' }}</td></tr>
    </table>
    <table>
        <thead><tr><th>Folio</th><th>Concepto</th><th>Vence</th><th>Estado</th><th class="num">Cargo</th><th class="num">Pagado</th><th class="num">Saldo</th></tr></thead>
        <tbody>
            @forelse($invoices as $invoice)
                <tr>
                    <td>{{ $invoice->folio }}</td>
                    <td>{{ $invoice->feeConcept?->name ?? '—' }}</td>
                    <td>{{ $invoice->due_date->format('d/m/Y') }}</td>
                    <td>{{ $invoice->status_label }}</td>
                    <td class="num">${{ number_format((float) $invoice->total, 2) }}</td>
                    <td class="num">${{ number_format((float) $invoice->paid_amount, 2) }}</td>
                    <td class="num">${{ number_format($invoice->balance, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">No hay cargos registrados.</td></tr>
            @endforelse
            <tr class="total">
                <td colspan="4">Total</td>
                <td class="num">${{ number_format((float) $charged, 2) }}</td>
                <td class="num">${{ number_format((float) $paid, 2) }}</td>
                <td class="num">${{ number_format((float) $charged - (float) $paid, 2) }}</td>
            </tr>
        </tbody>
    </table>
@endsection
