<?php

namespace App\Http\Controllers;

use App\Jobs\SendTelegramNotificationJob;
use App\Models\AcademicTerm;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TeacherController extends Controller
{
    /**
     * Display the comprehensive Teacher Dashboard.
     */
    public function dashboard(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $academicTerms = AcademicTerm::orderByDesc('is_active')
            ->orderByDesc('academic_year')
            ->orderByDesc('semester')
            ->get();
        $activeTerm = $academicTerms->firstWhere('is_active', true);
        $selectedTerm = $request->filled('term_id')
            ? ($academicTerms->firstWhere('id', $request->integer('term_id')) ?? $activeTerm)
            : $activeTerm;

        // 7 days in standardized order
        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

        // Teaching schedules with eager-loaded class and department (N+1 safe)
        $schedules = Schedule::with(['schoolClass.department', 'roomRelation', 'academicTerm'])
            ->where('teacher_id', $user->id)
            ->forTerm($selectedTerm?->id)
            ->orderByRaw("CASE day_of_week
                WHEN 'monday' THEN 1
                WHEN 'tuesday' THEN 2
                WHEN 'wednesday' THEN 3
                WHEN 'thursday' THEN 4
                WHEN 'friday' THEN 5
                WHEN 'saturday' THEN 6
                WHEN 'sunday' THEN 7
                ELSE 8 END")
            ->orderBy('start_time')
            ->orderBy('shift')
            ->get();

        // Current day in Asia/Phnom_Penh timezone
        $today = strtolower(now()->timezone(config('app.timezone', 'Asia/Phnom_Penh'))->format('l'));
        $todaySchedules = $schedules->where('day_of_week', $today);
        $schedulesByDay = $schedules->groupBy('day_of_week');

        // Combine manually assigned classes with classes taught in the selected/active term schedules
        // so switching semesters automatically surfaces new classes and subjects (e.g. Programming 1 -> Programming 2).
        $scheduleSubjectsByClass = $schedules
            ->groupBy('class_id')
            ->map(fn ($items) => $items->pluck('subject')->filter()->unique()->values()->all());

        $manualClasses = $user->teachingClasses()
            ->with(['department'])
            ->withCount('students')
            ->get()
            ->keyBy('id');

        $extraClassIds = $scheduleSubjectsByClass->keys()
            ->diff($manualClasses->keys())
            ->values()
            ->all();

        $extraClasses = empty($extraClassIds)
            ? collect()
            : SchoolClass::whereIn('id', $extraClassIds)
                ->with(['department'])
                ->withCount('students')
                ->get();

        $classes = $manualClasses->values()
            ->concat($extraClasses)
            ->map(function (SchoolClass $schoolClass) use ($scheduleSubjectsByClass) {
                $termSubjects = $scheduleSubjectsByClass->get($schoolClass->id, []);
                if (! empty($termSubjects)) {
                    $schoolClass->setAttribute('active_subjects', $termSubjects);
                } elseif (! empty($schoolClass->pivot?->subject)) {
                    $schoolClass->setAttribute('active_subjects', [$schoolClass->pivot->subject]);
                } else {
                    $schoolClass->setAttribute('active_subjects', []);
                }

                return $schoolClass;
            })
            ->sortBy('name')
            ->values();

        $totalStudentsTaught = $classes->sum('students_count');

        // Sent announcements authored by this teacher
        $sentAnnouncements = Announcement::with('author')
            ->where('author_id', $user->id)
            ->latest()
            ->take(20)
            ->get();

        // Internal announcements for teachers
        $internalAnnouncements = Announcement::with('author')
            ->where(function ($query) use ($user) {
                $query->where('target_type', 'public')
                    ->orWhere('target_type', 'all_teachers')
                    ->orWhere(function ($q) use ($user) {
                        $q->where('target_type', 'dept_teachers')
                          ->where('target_id', $user->department_id);
                    });
            })
            ->where('author_id', '!=', $user->id)
            ->latest()
            ->take(15)
            ->get();

        return view('teacher.dashboard', compact(
            'user',
            'days',
            'today',
            'academicTerms',
            'activeTerm',
            'selectedTerm',
            'schedules',
            'todaySchedules',
            'schedulesByDay',
            'classes',
            'totalStudentsTaught',
            'sentAnnouncements',
            'internalAnnouncements'
        ));
    }

    /**
     * Post an announcement strictly to a class taught by this teacher.
     */
    public function storeAnnouncement(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'class_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('classes', 'id')->whereNull('deleted_at')],
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:5000'],
        ]);

        // Authorization check: Verify teacher is assigned to this class OR actively teaches it in the current term
        $targetClass = $user->teachingClasses()->where('classes.id', $validated['class_id'])->first();
        if (! $targetClass) {
            $activeTerm = AcademicTerm::active();
            $teachesInActiveTerm = Schedule::where('teacher_id', $user->id)
                ->where('class_id', $validated['class_id'])
                ->forTerm($activeTerm?->id)
                ->exists();

            if ($teachesInActiveTerm) {
                $targetClass = SchoolClass::find($validated['class_id']);
            }
        }

        if (! $targetClass) {
            return back()->with('error', __('messages.only_teaching_classes_allowed'));
        }

        $announcement = Announcement::create([
            'author_id' => $user->id,
            'title' => strip_tags($validated['title']),
            'content' => strip_tags($validated['content']),
            'target_type' => 'class',
            'target_id' => $validated['class_id'],
        ]);

        AuditLog::record(
            'teacher_create_announcement',
            $announcement,
            [
                'title' => $announcement->title,
                'target_class_id' => $announcement->target_id,
            ],
            $user->id
        );

        if ($request->boolean('send_telegram')) {
            SendTelegramNotificationJob::dispatch($announcement);
        }

        $className = $targetClass->name_kh ?? $targetClass->name;
        $timestamp = ($announcement->created_at ?? now())
            ->timezone('Asia/Phnom_Penh')
            ->format('d/m/Y g:i A');
        $shareText = "សេចក្ដីជូនដំណឹង — STIC Info\n"
            . "--------------------\n"
            . "ចំណងជើង៖ {$announcement->title}\n"
            . "គោលដៅ៖ {$className}\n\n"
            . "{$announcement->content}\n\n"
            . "--------------------\n"
            . "ផ្សាយដោយ៖ {$user->name} · {$timestamp}";

        return back()
            ->with('success', __('messages.announcement_sent_success'))
            ->with('quick_share_announcement', [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'audience' => $className,
                'text' => $shareText,
            ]);
    }

    /**
     * Delete an announcement authored by this teacher.
     */
    public function destroyAnnouncement(Announcement $announcement)
    {
        if ($announcement->author_id !== Auth::id()) {
            abort(403, __('messages.access_denied'));
        }

        $details = [
            'title' => $announcement->title,
            'target_type' => $announcement->target_type,
            'target_id' => $announcement->target_id,
        ];

        $announcement->delete();

        AuditLog::record(
            'teacher_delete_announcement',
            $announcement,
            $details,
            Auth::id()
        );

        return back()->with('success', __('messages.announcement_deleted_success'));
    }

    /**
     * Update teacher profile contact info and optional profile photo.
     */
    public function updateProfile(Request $request)
    {
        $validated = $request->validate(User::profileUpdateRules());

        /** @var User $user */
        $user = Auth::user();
        $oldPhone = $user->phone;
        $user->phone = $validated['phone'] ?? $user->phone;
        $avatarChange = $user->applyAvatarUpdate(
            $request->file('avatar'),
            $validated['avatar_data'] ?? null,
            $request->boolean('remove_avatar')
        );
        $user->save();

        AuditLog::record(
            'teacher_update_profile',
            $user,
            array_filter([
                'old_phone' => $oldPhone,
                'new_phone' => $user->phone,
                'avatar_change' => $avatarChange,
            ], static fn ($value) => $value !== null),
            $user->id
        );

        return back()->with('success', __('messages.profile_updated_success'));
    }
}
