@extends('pdf.layout')
@section('title', 'Boleta de calificaciones')
@section('body')
    <table class="info">
        <tr><td class="muted">Alumno</td><td>{{ $student->full_name }}</td><td class="muted">Matrícula</td><td>{{ $student->enrollment_number ?? '—' }}</td></tr>
        <tr><td class="muted">Grado y grupo</td><td>{{ $student->grade }} {{ $student->group }}</td><td class="muted">Ciclo escolar</td><td>{{ $schoolYear?->name ?? '—' }}</td></tr>
    </table>
    <table>
        <thead><tr><th>Materia</th><th class="num">Promedio</th><th>Letra</th><th>Resultado</th></tr></thead>
        <tbody>
            @forelse($finals as $final)
                <tr>
                    <td>{{ $final->groupSubject?->subject?->name ?? '—' }}</td>
                    <td class="num">{{ $final->average_score !== null ? number_format((float) $final->average_score, 1) : '—' }}</td>
                    <td>{{ $final->literal_grade ?? '—' }}</td>
                    <td>{{ $final->is_approved ? 'Aprobada' : 'No aprobada' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">Todavía no hay calificaciones registradas en este ciclo.</td></tr>
            @endforelse
            @if($average !== null)
                <tr class="total"><td>Promedio general</td><td class="num">{{ number_format((float) $average, 1) }}</td><td></td><td class="muted">Mínimo aprobatorio: {{ $config->passingScore() }}</td></tr>
            @endif
        </tbody>
    </table>
    <table class="signs"><tr><td>Dirección</td><td class="gap"></td><td>Docente</td><td class="gap"></td><td>Madre, padre o tutor</td></tr></table>
@endsection
