<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnnouncementResource;
use App\Http\Resources\InvoiceResource;
use App\Jobs\GenerateBoletaJob;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\Attendance;
use App\Models\Grade;
use App\Models\GradeFinal;
use App\Models\GradeRubric;
use App\Models\GradingConfig;
use App\Models\Invoice;
use App\Models\MessageThread;
use App\Models\Period;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentPortalController extends Controller
{
    // ── Helper: obtener alumno del usuario ───────────

    private function student(Request $request): Student
    {
        return Student::withoutGlobalScopes()
            ->where('user_id', $request->user()->id)
            ->firstOrFail();
    }

    private function resolveSchoolYear(
        Student $student,
        Request $request
    ): ?SchoolYear {
        $yearId = $request->school_year_id;

        if ($yearId) {
            return SchoolYear::withoutGlobalScopes()->find($yearId);
        }

        return SchoolYear::withoutGlobalScopes()
            ->where('school_id', $student->school_id)
            ->current()
            ->first()
            ?? SchoolYear::withoutGlobalScopes()
                ->where('school_id', $student->school_id)
                ->latest('start_date')
                ->first();
    }

    // ── Dashboard ────────────────────────────────────

    public function dashboard(Request $request): Response
    {
        $student    = $this->student($request);
        $schoolYear = $this->resolveSchoolYear($student, $request);

        // Resumen de calificaciones
        $finals = GradeFinal::withoutGlobalScopes()
            ->where('student_id', $student->id)
            ->where('school_year_id', $schoolYear?->id)
            ->with('groupSubject.subject')
            ->get();

        $avgScore = $finals->whereNotNull('average_score')
            ->avg('average_score');

        // Asistencia del mes
        $attendanceStats = Attendance::withoutGlobalScopes()
            ->where('student_id', $student->id)
            ->where('date', '>=', now()->startOfMonth())
            ->whereNull('group_subject_id')
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        // Adeudo
        $totalDebt = Invoice::withoutGlobalScopes()
            ->where('student_id', $student->id)
            ->pending()
            ->sum(\DB::raw('total - paid_amount'));

        // Comunicados sin leer
        $unread = Announcement::withoutGlobalScopes()
            ->where('school_id', $student->school_id)
            ->published()
            ->whereDoesntHave('reads', fn ($q) =>
                $q->where('user_id', $request->user()->id)
            )
            ->count();

        // Próximas materias hoy
        $todaySchedule = $student->groups()
            ->withoutGlobalScopes()
            ->wherePivotNull('withdrawn_at')
            ->with(['groupSubjects.schedules', 'groupSubjects.subject'])
            ->latest('school_year_id')
            ->first()
            ?->groupSubjects
            ->flatMap(fn ($gs) => $gs->schedules
                ->where('day_of_week', now()->dayOfWeekIso)
                ->map(fn ($s) => [
                    'subject'    => $gs->subject?->name,
                    'color'      => $gs->subject?->color,
                    'start_time' => $s->start_time,
                    'end_time'   => $s->end_time,
                    'classroom'  => $s->classroom,
                ])
            )
            ->sortBy('start_time')
            ->values() ?? collect();

        return Inertia::render('Student/Dashboard', [
            'student'         => $student->only(
                'id', 'full_name', 'enrollment_number',
                'education_level', 'grade', 'group', 'photo_url'
            ),
            'schoolYear'      => $schoolYear?->only('id', 'name'),
            'avgScore'        => $avgScore ? round($avgScore, 1) : null,
            'finalsCount'     => $finals->count(),
            'approvedCount'   => $finals->where('is_approved', true)->count(),
            'attendanceStats' => $attendanceStats,
            'totalDebt'       => $totalDebt,
            'unreadCount'     => $unread,
            'todaySchedule'   => $todaySchedule,
        ]);
    }

    // ── Calificaciones ───────────────────────────────

    public function grades(Request $request): Response
    {
        $student    = $this->student($request);
        $schoolYear = $this->resolveSchoolYear($student, $request);

        $finals = GradeFinal::withoutGlobalScopes()
            ->with(['groupSubject.subject', 'groupSubject.teacher'])
            ->where('student_id', $student->id)
            ->where('school_year_id', $schoolYear?->id)
            ->get();

        $periods = Period::withoutGlobalScopes()
            ->where('school_year_id', $schoolYear?->id)
            ->orderBy('number')
            ->get();

        $grades = Grade::withoutGlobalScopes()
            ->with('groupSubject.subject')
            ->where('student_id', $student->id)
            ->whereIn('period_id', $periods->pluck('id'))
            ->get()
            ->groupBy('period_id');

        return Inertia::render('Student/Grades', [
            'student'     => $student->only(
                'id', 'full_name', 'photo_url', 'enrollment_number'
            ),
            'finals'      => $finals,
            'periods'     => $periods,
            'grades'      => $grades,
            'schoolYear'  => $schoolYear?->only('id', 'name'),
            'schoolYears' => SchoolYear::withoutGlobalScopes()
                ->where('school_id', $student->school_id)
                ->orderByDesc('start_date')
                ->get(['id', 'name']),
            'config'      => GradingConfig::withoutGlobalScopes()
                ->where('school_id', $student->school_id)
                ->first(),
            'rubrics'     => GradeRubric::withoutGlobalScopes()
                ->where('school_id', $student->school_id)
                ->active()
                ->get(),
        ]);
    }

    // ── Asistencia ───────────────────────────────────

    public function attendance(Request $request): Response
    {
        $student  = $this->student($request);
        $periodId = $request->period_id;

        $records = Attendance::withoutGlobalScopes()
            ->with('groupSubject.subject')
            ->where('student_id', $student->id)
            ->when($periodId, fn ($q) => $q->where('period_id', $periodId))
            ->orderByDesc('date')
            ->paginate(30)
            ->withQueryString();

        $stats = Attendance::withoutGlobalScopes()
            ->where('student_id', $student->id)
            ->when($periodId, fn ($q) => $q->where('period_id', $periodId))
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $periods = Period::withoutGlobalScopes()
            ->where('school_id', $student->school_id)
            ->orderByDesc('id')
            ->get(['id', 'name']);

        return Inertia::render('Student/Attendance', [
            'student' => $student->only('id', 'full_name', 'photo_url'),
            'records' => $records,
            'stats'   => $stats,
            'periods' => $periods,
            'filters' => $request->only(['period_id']),
        ]);
    }

    // ── Horario ──────────────────────────────────────

    public function schedule(Request $request): Response
    {
        $student = $this->student($request);

        $group = $student->groups()
            ->withoutGlobalScopes()
            ->wherePivotNull('withdrawn_at')
            ->with([
                'groupSubjects.subject',
                'groupSubjects.teacher',
                'groupSubjects.schedules',
            ])
            ->latest('school_year_id')
            ->first();

        return Inertia::render('Student/Schedule', [
            'student' => $student->only('id', 'full_name', 'photo_url'),
            'group'   => $group,
        ]);
    }

    // ── Estado de cuenta ─────────────────────────────

    public function finance(Request $request): Response
    {
        $student = $this->student($request);

        $invoices = Invoice::withoutGlobalScopes()
            ->with(['feeConcept', 'payments'])
            ->where('student_id', $student->id)
            ->orderByDesc('due_date')
            ->paginate(15)
            ->withQueryString();

        $totals = Invoice::withoutGlobalScopes()
            ->where('student_id', $student->id)
            ->selectRaw('
                SUM(total)       AS total_charged,
                SUM(paid_amount) AS total_paid,
                SUM(total - paid_amount) AS total_balance
            ')
            ->first();

        return Inertia::render('Student/Finance', [
            'student'  => $student->only(
                'id', 'full_name', 'photo_url', 'enrollment_number'
            ),
            'invoices' => InvoiceResource::collection($invoices),
            'totals'   => $totals,
        ]);
    }

    // ── Comunicados ──────────────────────────────────

    public function announcements(Request $request): Response
    {
        $student = $this->student($request);
        $userId  = $request->user()->id;

        $announcements = Announcement::withoutGlobalScopes()
            ->with(['author', 'attachments'])
            ->where('school_id', $student->school_id)
            ->published()
            ->forUser($request->user())
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->paginate(15);

        $announcements->each(function ($ann) use ($userId) {
            AnnouncementRead::firstOrCreate(
                ['announcement_id' => $ann->id, 'user_id' => $userId],
                ['read_at' => now()]
            );
        });

        return Inertia::render('Student/Announcements', [
            'student'       => $student->only('id', 'full_name', 'photo_url'),
            'announcements' => AnnouncementResource::collection($announcements),
        ]);
    }

    // ── Boleta PDF ───────────────────────────────────

    public function downloadBoleta(Request $request): RedirectResponse
    {
        $student    = $this->student($request);
        $schoolYear = $this->resolveSchoolYear($student, $request);

        GenerateBoletaJob::dispatch(
            $student->id,
            $schoolYear->id,
            $student->school_id
        );

        return back()->with('info',
            'Tu boleta se está generando. En unos momentos estará disponible.'
        );
    }

    // ── Mensajería con docentes ───────────────────────

    public function messages(Request $request): Response
    {
        $student = $this->student($request);
        $userId  = $request->user()->id;

        $threads = MessageThread::withoutGlobalScopes()
            ->with(['latestMessage'])
            ->whereJsonContains('participant_ids', $userId)
            ->orderByDesc('last_message_at')
            ->cursorPaginate(20)
            ->withQueryString();

        // Docentes disponibles para contactar
        $teachers = Teacher::withoutGlobalScopes()
            ->where('school_id', $student->school_id)
            ->where('status', 'active')
            ->whereNotNull('user_id')
            ->with('user:id,name,profile_photo_url')
            ->get(['id', 'first_name', 'last_name', 'user_id', 'specialty']);

        return Inertia::render('Student/Messages/Index', [
            'student'  => $student->only('id', 'full_name', 'photo_url'),
            'threads'  => $threads,
            'teachers' => $teachers,
        ]);
    }

    public function showThread(
        Request $request,
        MessageThread $thread
    ): Response {
        $userId = $request->user()->id;
        abort_unless($thread->hasParticipant($userId), 403);

        $messages = $thread->messages()
            ->with('sender:id,name,profile_photo_url')
            ->orderByDesc('id')
            ->cursorPaginate(40)
            ->withQueryString();

        collect($messages->items())
            ->each(fn ($msg) => $msg->markReadBy($userId));

        $participants = User::whereIn('id', $thread->participant_ids)
            ->get(['id', 'name', 'profile_photo_url']);

        return Inertia::render('Student/Messages/Show', [
            'thread'       => $thread,
            'messages'     => $messages,
            'participants' => $participants,
        ]);
    }

    public function sendMessage(Request $request): RedirectResponse
    {
        $student = $this->student($request);
        $userId  = $request->user()->id;

        $data = $request->validate([
            'recipient_user_id' => ['required', 'integer', 'exists:users,id'],
            'subject'           => ['required', 'string', 'max:200'],
            'body'              => ['required', 'string', 'max:5000'],
        ]);

        $thread = MessageThread::create([
            'school_id'       => $student->school_id,
            'subject'         => $data['subject'],
            'participant_ids' => [$userId, $data['recipient_user_id']],
            'last_message_at' => now(),
        ]);

        \App\Models\Message::create([
            'thread_id' => $thread->id,
            'sender_id' => $userId,
            'body'      => $data['body'],
        ]);

        return redirect()
            ->route('student.messages.show', $thread->id)
            ->with('success', "Mensaje enviado correctamente.");
    }

    public function replyMessage(
        Request $request,
        MessageThread $thread
    ): RedirectResponse {
        $userId = $request->user()->id;
        abort_unless($thread->hasParticipant($userId), 403);

        $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        \App\Models\Message::create([
            'thread_id' => $thread->id,
            'sender_id' => $userId,
            'body'      => $request->body,
        ]);

        $thread->update(['last_message_at' => now()]);

        return back()->with('success', "Respuesta enviada.");
    }

    // ── Perfil del alumno ────────────────────────────

    public function profile(Request $request): Response
    {
        $student = $this->student($request);

        return Inertia::render('Student/Profile', [
            'student' => $student,
            'user'    => $request->user()->only(
                'id', 'name', 'email', 'profile_photo_url'
            ),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $student = $this->student($request);

        $data = $request->validate([
            'phone'   => ['nullable', 'string', 'max:20'],
            'email'   => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $student->update($data);

        // Actualizar también el User si cambia el email
        if (isset($data['email'])) {
            $request->user()->update(['email' => $data['email']]);
        }

        return back()->with('success', "Perfil actualizado correctamente.");
    }
}
