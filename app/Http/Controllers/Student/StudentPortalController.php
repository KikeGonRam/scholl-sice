<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnnouncementResource;
use App\Http\Resources\InvoiceResource;
use App\Jobs\GenerateReceiptJob;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\Grade;
use App\Models\GradeFinal;
use App\Models\GradeRubric;
use App\Models\GradingConfig;
use App\Models\Group;
use App\Models\Invoice;
use App\Models\Message;
use App\Models\MessageThread;
use App\Models\Payment;
use App\Models\Period;
use App\Models\Schedule;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Support\SchoolReports;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
            return SchoolYear::withoutGlobalScopes()
                ->where('school_id', $student->school_id)
                ->find($yearId);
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
        $student = $this->student($request);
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
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        // Adeudo
        $totalDebt = $this->debt($student);

        // Comunicados sin leer
        $unread = $this->visibleAnnouncements($request, $student)
            ->whereDoesntHave('reads', fn ($q) => $q->where('user_id', $request->user()->id)
            )
            ->count();

        // Próximas materias hoy
        $todaySchedule = $this->schedulesOf($this->currentGroup($student))
            ->where('day_of_week', now()->dayOfWeekIso)
            ->values();

        return Inertia::render('Student/Dashboard', [
            'student' => $student->only(
                'id', 'full_name', 'enrollment_number',
                'education_level', 'grade', 'group', 'photo_url'
            ),
            'schoolYear' => $schoolYear?->only('id', 'name'),
            'avgScore' => $avgScore ? round($avgScore, 1) : null,
            'finalsCount' => $finals->count(),
            'approvedCount' => $finals->where('is_approved', true)->count(),
            'attendanceStats' => $attendanceStats,
            'totalDebt' => $totalDebt,
            'unreadCount' => $unread,
            'todaySchedule' => $todaySchedule,
        ]);
    }

    // ── Calificaciones ───────────────────────────────

    public function grades(Request $request): Response
    {
        $student = $this->student($request);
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
            'student' => $student->only(
                'id', 'full_name', 'photo_url', 'enrollment_number'
            ),
            'finals' => $finals,
            'periods' => $periods,
            'grades' => $grades,
            'schoolYear' => $schoolYear?->only('id', 'name'),
            'schoolYears' => SchoolYear::withoutGlobalScopes()
                ->where('school_id', $student->school_id)
                ->orderByDesc('start_date')
                ->get(['id', 'name']),
            'config' => GradingConfig::withoutGlobalScopes()
                ->where('school_id', $student->school_id)
                ->first(),
            'rubrics' => GradeRubric::withoutGlobalScopes()
                ->where('school_id', $student->school_id)
                ->active()
                ->get(),
        ]);
    }

    // ── Asistencia ───────────────────────────────────

    public function attendance(Request $request): Response
    {
        $student = $this->student($request);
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
            'stats' => $stats,
            'periods' => $periods,
            'filters' => $request->only(['period_id']),
        ]);
    }

    // ── Horario ──────────────────────────────────────

    public function schedule(Request $request): Response
    {
        $student = $this->student($request);
        $group = $this->currentGroup($student);

        return Inertia::render('Student/Schedule', [
            'student' => $student->only('id', 'full_name', 'photo_url'),
            'group' => $group?->only('id', 'name', 'grade', 'shift', 'display_name'),
            'schedules' => $this->schedulesOf($group)->values(),
        ]);
    }

    private function currentGroup(Student $student): ?Group
    {
        return $student->groups()
            ->withoutGlobalScopes()
            ->wherePivotNull('withdrawn_at')
            ->latest('groups.school_year_id')
            ->first();
    }

    /** Clases de la semana, con el día en número ISO (1 = lunes). */
    private function schedulesOf(?Group $group): Collection
    {
        if (! $group) {
            return collect();
        }

        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

        return Schedule::withoutGlobalScopes()
            ->with(['subject:id,name', 'teacher:id,first_name,last_name'])
            ->where('group_id', $group->id)
            ->active()
            ->orderBy('start_time')
            ->get()
            ->toBase()
            ->map(fn (Schedule $s) => [
                'id' => $s->id,
                'day_of_week' => array_search($s->day_of_week, $days, true) + 1,
                'start_time' => substr($s->start_time, 0, 5),
                'end_time' => substr($s->end_time, 0, 5),
                'classroom' => $s->classroom,
                'subject' => $s->subject?->name,
                'teacher' => $s->teacher?->full_name,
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

        $totals = Invoice::totalsFor($student->id);

        return Inertia::render('Student/Finance', [
            'student' => $student->only(
                'id', 'full_name', 'photo_url', 'enrollment_number'
            ),
            'invoices' => $invoices->through(fn ($item) => InvoiceResource::make($item)->resolve()),
            'totals' => $totals,
        ]);
    }

    // ── Comunicados ──────────────────────────────────

    public function announcements(Request $request): Response
    {
        $student = $this->student($request);
        $userId = $request->user()->id;

        $announcements = $this->visibleAnnouncements($request, $student)
            ->with([
                'author:id,name',
                'reads' => fn ($q) => $q->where('user_id', $userId),
            ])
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->paginate(15);

        $ids = $announcements->pluck('id');

        // Se convierte antes de marcar como leído, para que lo nuevo se note.
        $announcements->through(fn ($item) => AnnouncementResource::make($item)->resolve());

        Announcement::markRead($ids, $userId);

        return Inertia::render('Student/Announcements', [
            'student' => $student->only('id', 'full_name', 'photo_url'),
            'announcements' => $announcements,
        ]);
    }

    /** Avisos vigentes de su escuela, dirigidos a su público, nivel y grupo. */
    private function visibleAnnouncements(Request $request, Student $student): Builder
    {
        $targets = [
            'education_levels' => [$student->education_level],
            'group_ids' => $student->groups()->withoutGlobalScopes()->pluck('groups.id')->all(),
        ];

        $query = Announcement::withoutGlobalScopes()
            ->where('school_id', $student->school_id)
            ->active()
            ->published()
            ->forUser($request->user());

        foreach ($targets as $column => $values) {
            $query->where(function (Builder $q) use ($column, $values): void {
                $q->whereNull($column)->orWhereJsonLength($column, 0);

                foreach ($values as $value) {
                    $q->orWhereJsonContains($column, $value);
                }
            });
        }

        return $query;
    }

    // ── Boleta PDF ───────────────────────────────────

    public function downloadBoleta(Request $request): HttpResponse
    {
        $student = $this->student($request);
        $school = $student->school;

        $blocksOnDebt = (bool) GradingConfig::forSchool($school)->block_report_on_debt;

        if ($blocksOnDebt && $this->debt($student) > 0) {
            return back()->with('error',
                'Tu boleta estará disponible cuando se regularice tu saldo pendiente.'
            );
        }

        return SchoolReports::reportCard(
            $school,
            $student,
            $this->resolveSchoolYear($student, $request)
        );
    }

    public function receipt(Request $request, Payment $payment): StreamedResponse
    {
        abort_unless(
            $payment->invoice?->student_id === $this->student($request)->id,
            404
        );

        return GenerateReceiptJob::download($payment);
    }

    private function debt(Student $student): float
    {
        return (float) Invoice::withoutGlobalScopes()
            ->where('student_id', $student->id)
            ->whereNull('deleted_at')
            ->pending()
            ->sum(DB::raw('total - paid_amount'));
    }

    // ── Mensajería con docentes ───────────────────────

    public function messages(Request $request): Response
    {
        $student = $this->student($request);
        $userId = $request->user()->id;

        $threads = MessageThread::withoutGlobalScopes()
            ->with('latestMessage')
            ->withCount(['messages as unread_count' => fn ($q) => $q->unreadBy($userId)])
            ->forParticipant($userId)
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $people = $this->people($threads->pluck('participant_ids')->flatten()->unique()->all());

        $threads->through(fn (MessageThread $thread) => [
            'id' => $thread->id,
            'subject' => $thread->subject,
            'latest_message' => $thread->latestMessage?->only('body', 'created_at'),
            'unread_count' => $thread->unread_count,
            'participants' => $people->only($thread->participant_ids)->values(),
        ]);

        return Inertia::render('Student/Messages/Index', [
            'student' => $student->only('id', 'full_name', 'photo_url'),
            'threads' => $threads,
            'teachers' => Teacher::withoutGlobalScopes()
                ->where('school_id', $student->school_id)
                ->where('status', 'active')
                ->whereNull('deleted_at')
                ->whereNotNull('user_id')
                ->orderBy('last_name')
                ->get(['id', 'first_name', 'last_name', 'user_id', 'specialty']),
        ]);
    }

    /** Datos públicos de las personas de un hilo, indexados por usuario. */
    private function people(array $ids): Collection
    {
        return User::whereIn('id', $ids)->get()
            ->map(fn (User $user) => $user->only('id', 'name', 'profile_photo_url'))
            ->keyBy('id');
    }

    public function showThread(
        Request $request,
        MessageThread $thread
    ): Response {
        $userId = $request->user()->id;
        abort_unless($thread->hasParticipant($userId), 403);

        $messages = $thread->messages()
            ->orderByDesc('id')
            ->cursorPaginate(40)
            ->withQueryString();

        collect($messages->items())
            ->each(fn ($msg) => $msg->markReadBy($userId));

        $participants = $this->people($thread->participant_ids)->values();

        return Inertia::render('Student/Messages/Show', [
            'thread' => $thread,
            'messages' => $messages,
            'participants' => $participants,
        ]);
    }

    public function sendMessage(Request $request): RedirectResponse
    {
        $student = $this->student($request);
        $userId = $request->user()->id;

        $data = $request->validate([
            // Un alumno solo puede escribir a docentes activos de su escuela.
            'recipient_user_id' => ['required', 'integer',
                Rule::exists('teachers', 'user_id')
                    ->where('school_id', $student->school_id)
                    ->where('status', 'active')
                    ->whereNull('deleted_at'),
            ],
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $thread = MessageThread::create([
            'school_id' => $student->school_id,
            'subject' => $data['subject'],
            'participant_ids' => [$userId, (int) $data['recipient_user_id']],
            'last_message_at' => now(),
        ]);

        Message::create([
            'thread_id' => $thread->id,
            'sender_id' => $userId,
            'body' => $data['body'],
        ]);

        return redirect()
            ->route('student.messages.show', $thread->id)
            ->with('success', 'Mensaje enviado correctamente.');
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

        Message::create([
            'thread_id' => $thread->id,
            'sender_id' => $userId,
            'body' => $request->body,
        ]);

        $thread->update(['last_message_at' => now()]);

        return back()->with('success', 'Respuesta enviada.');
    }

    // ── Perfil del alumno ────────────────────────────

    public function profile(Request $request): Response
    {
        $student = $this->student($request);

        return Inertia::render('Student/Profile', [
            'student' => $student,
            'user' => $request->user()->only(
                'id', 'name', 'email', 'profile_photo_url'
            ),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $student = $this->student($request);

        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150',
                Rule::unique('users', 'email')->ignore($request->user()->id)],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $student->update($data);

        // Actualizar también el User si cambia el email
        // El correo también es su acceso: si cambia, se vuelve a verificar.
        $user = $request->user();

        if (! empty($data['email']) && $data['email'] !== $user->email) {
            $user->forceFill([
                'email' => $data['email'],
                'email_verified_at' => null,
            ])->save();

            $user->sendEmailVerificationNotification();
        }

        return back()->with('success', 'Perfil actualizado correctamente.');
    }
}
