<?php

namespace App\Http\Controllers;

use App\Models\AcademicTerm;
use App\Models\AuditLog;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ScheduleExportController extends Controller
{
    /**
     * Ordered 7 days of the week (Monday to Sunday).
     */
    protected array $days = [
        'monday',
        'tuesday',
        'wednesday',
        'thursday',
        'friday',
        'saturday',
        'sunday',
    ];

    /**
     * Printable weekly timetable view (role-scoped for Student, Teacher, Admin).
     */
    public function print(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->status !== 'active') {
            abort(403, __('messages.account_not_active') ?? 'Account is not active.');
        }

        $query = Schedule::with(['schoolClass.department', 'teacher', 'roomRelation', 'academicTerm']);
        $subtitle = '';

        if ($user->isAdmin() && $request->query('term_id') === 'all') {
            $selectedTerm = null;
        } elseif ($request->filled('term_id')) {
            $selectedTerm = AcademicTerm::find($request->integer('term_id')) ?? AcademicTerm::active();
        } else {
            $selectedTerm = AcademicTerm::active();
        }

        $query->forTerm($selectedTerm?->id);

        if ($user->isStudent()) {
            $query->where('class_id', $user->class_id ?? 0);
            $user->load('schoolClass.department');
            $subtitle = $user->schoolClass
                ? ($user->schoolClass->name_kh ?? $user->schoolClass->name) . ' (' . ($user->schoolClass->department->code ?? '') . ')'
                : $user->name;
        } elseif ($user->isTeacher()) {
            $query->where('teacher_id', $user->id);
            $subtitle = $user->name;
        } elseif ($user->isAdmin()) {
            if ($request->filled('class_id')) {
                $query->where('class_id', $request->integer('class_id'));
                $class = SchoolClass::with('department')->find($request->integer('class_id'));
                if ($class) {
                    $subtitle = ($class->name_kh ?? $class->name) . ' (' . ($class->department->code ?? '') . ')';
                }
            }
            if ($request->filled('teacher_id')) {
                $query->where('teacher_id', $request->integer('teacher_id'));
            }
            if ($request->filled('day_of_week') && in_array($request->query('day_of_week'), $this->days, true)) {
                $query->where('day_of_week', $request->query('day_of_week'));
            }
            if ($subtitle === '') {
                $subtitle = __('messages.all_classes');
            }
        } else {
            abort(403);
        }

        $schedules = $query->orderBy('start_time')->get();
        $schedulesByDay = collect($this->days)->mapWithKeys(function (string $day) use ($schedules) {
            return [$day => $schedules->where('day_of_week', $day)->values()];
        });

        return view('schedules.print', [
            'user' => $user,
            'days' => $this->days,
            'schedulesByDay' => $schedulesByDay,
            'totalSchedules' => $schedules->count(),
            'subtitle' => $subtitle,
            'selectedTerm' => $selectedTerm,
        ]);
    }

    /**
     * Export schedules to UTF-8 CSV (with BOM for Khmer Excel compatibility).
     * Admin-only route; records mandatory AuditLog entry for bulk data export.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $query = Schedule::with(['schoolClass.department', 'teacher', 'roomRelation', 'academicTerm']);

        $filters = [];
        if ($request->input('schedule_term_id') === 'all') {
            $filters['academic_term_id'] = 'all';
        } elseif ($request->filled('schedule_term_id')) {
            $termId = $request->integer('schedule_term_id');
            $query->where('academic_term_id', $termId);
            $filters['academic_term_id'] = $termId;
        } else {
            $activeTerm = AcademicTerm::active();
            if ($activeTerm) {
                $query->where('academic_term_id', $activeTerm->id);
                $filters['academic_term_id'] = $activeTerm->id;
            }
        }

        if ($request->filled('schedule_class_id')) {
            $query->where('class_id', $request->integer('schedule_class_id'));
            $filters['class_id'] = $request->integer('schedule_class_id');
        }
        if ($request->filled('schedule_day') && in_array($request->query('schedule_day'), $this->days, true)) {
            $query->where('day_of_week', $request->query('schedule_day'));
            $filters['day_of_week'] = $request->query('schedule_day');
        }

        $schedules = $query->orderBy('day_of_week')->orderBy('start_time')->get();

        AuditLog::record('schedule.exported', null, [
            'format' => 'csv',
            'count' => $schedules->count(),
            'filters' => $filters,
        ]);

        $filename = 'stic-schedules-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($schedules) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM so Khmer script renders cleanly in Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                __('messages.academic_term'),
                __('messages.day'),
                __('messages.shift'),
                __('messages.start_time'),
                __('messages.end_time'),
                __('messages.classes'),
                __('messages.department'),
                __('messages.subject'),
                __('messages.teachers'),
                __('messages.rooms'),
            ]);

            foreach ($schedules as $sch) {
                fputcsv($handle, [
                    $sch->academicTerm?->display_name ?? '-',
                    __('messages.' . $sch->day_of_week),
                    ucfirst($sch->shift),
                    $sch->start_time ? substr($sch->start_time, 0, 5) : '',
                    $sch->end_time ? substr($sch->end_time, 0, 5) : '',
                    $sch->schoolClass->name_kh ?? $sch->schoolClass->name ?? '-',
                    $sch->schoolClass->department->code ?? '-',
                    $sch->subject,
                    $sch->teacher->name ?? '-',
                    $sch->display_room,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
