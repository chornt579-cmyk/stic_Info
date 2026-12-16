<?php

namespace App\Http\Controllers;

use App\Jobs\SendTelegramNotificationJob;
use App\Models\AcademicTerm;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\TelegramService;
use App\Services\TimetableConflictService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    /**
     * Redirect back to the Admin Dashboard while preserving the active tab.
     */
    private function backToTab(string $tab): \Illuminate\Http\RedirectResponse
    {
        return back()->with('active_tab', $tab);
    }

    /**
     * Redirect back to the Admin Dashboard with item name, Phnom Penh timestamp, and row highlight metadata.
     */
    private function redirectWithRecordFeedback(
        string $tab,
        string $type,
        int $id,
        string $action,
        string $label,
        string $baseMessage
    ): \Illuminate\Http\RedirectResponse {
        $at = now()->timezone('Asia/Phnom_Penh')->format('d/m/Y g:i A');

        return $this->backToTab($tab)
            ->with('success', "{$baseMessage} — «{$label}» ({$at})")
            ->with('highlighted_record', [
                'type' => $type,
                'id' => $id,
                'action' => $action,
                'label' => $label,
                'at' => $at,
            ]);
    }

    /**
     * Display the Admin Dashboard with System Stats & Management Tabs.
     */
    public function dashboard(Request $request)
    {
        // 0. Academic Terms (Years & Semesters)
        $academicTerms = AcademicTerm::withCount('schedules')
            ->orderByDesc('is_active')
            ->orderByDesc('academic_year')
            ->orderByDesc('semester')
            ->get();
        $activeTerm = $academicTerms->firstWhere('is_active', true);

        // 1. High-Level System Statistics
        $stats = [
            'total_departments' => Department::count(),
            'total_classes' => SchoolClass::count(),
            'total_teachers' => User::where('role', 'teacher')->where('status', 'active')->count(),
            'pending_teachers' => User::where('role', 'teacher')->where('status', 'pending')->count(),
            'total_students' => User::where('role', 'student')->count(),
            'total_rooms' => Room::count(),
            'total_schedules' => $activeTerm ? Schedule::where('academic_term_id', $activeTerm->id)->count() : Schedule::count(),
            'total_announcements' => Announcement::count(),
            'total_logs' => AuditLog::count(),
        ];

        // 2. Pending Teacher Approvals (Always prioritized)
        $pendingTeachers = User::where('role', 'teacher')
            ->where('status', 'pending')
            ->with('department')
            ->latest()
            ->get();

        // 3. Departments with counts (Eager loaded)
        $departments = Department::withCount(['classes', 'users'])->orderBy('name')->get();

        // 4. Classes with department and student counts
        $classes = SchoolClass::with('department')
            ->withCount('students')
            ->orderBy('department_id')
            ->orderBy('year')
            ->orderBy('semester')
            ->orderByRaw("CASE shift WHEN 'morning' THEN 1 WHEN 'afternoon' THEN 2 WHEN 'evening' THEN 3 ELSE 4 END")
            ->get();

        // 5. Teachers Directory & All Active Teachers for Schedule Dropdown
        $allTeachers = User::where('role', 'teacher')
            ->where('status', 'active')
            ->with('department:id,code,name,name_kh')
            ->orderBy('name')
            ->get();

        $teachers = User::where('role', 'teacher')
            ->with(['department', 'teachingClasses'])
            ->withCount(['schedules as active_term_schedules_count' => function ($q) use ($activeTerm) {
                if ($activeTerm) {
                    $q->where('academic_term_id', $activeTerm->id);
                }
            }])
            ->latest()
            ->paginate(15, ['*'], 'teachers_page');

        // Single eager-loaded query powering live Teacher Availability Assistant
        $allTermSchedules = Schedule::with(['schoolClass:id,name,name_kh,department_id', 'roomRelation:id,name,name_kh'])
            ->get(['id', 'academic_term_id', 'teacher_id', 'class_id', 'room_id', 'room', 'subject', 'day_of_week', 'shift', 'start_time', 'end_time']);

        $teacherAvailabilityData = [
            'teachers' => $allTeachers->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'department_id' => $t->department_id,
                'dept_code' => $t->department?->code ?? '',
                'dept_name' => $t->department?->name_kh ?? $t->department?->name ?? '',
                'created_at' => $t->created_at?->timezone('Asia/Phnom_Penh')->format('d/m/Y') ?? '',
            ])->values()->all(),
            'schedules' => $allTermSchedules->map(fn ($s) => [
                'id' => $s->id,
                'academic_term_id' => $s->academic_term_id,
                'teacher_id' => $s->teacher_id,
                'day_of_week' => $s->day_of_week,
                'shift' => $s->shift,
                'start_time' => $s->start_time ? substr($s->start_time, 0, 5) : '',
                'end_time' => $s->end_time ? substr($s->end_time, 0, 5) : '',
                'subject' => $s->subject,
                'class_name' => $s->schoolClass?->name_kh ?? $s->schoolClass?->name ?? '',
                'room' => $s->roomRelation?->name ?? $s->room ?? '',
            ])->values()->all(),
        ];

        // 6. Rooms for Timetable Booking
        $rooms = Room::withCount('schedules')->orderBy('name')->get();

        // 7. Days of week standard (Monday to Sunday)
        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

        // 8. Students Directory with Search & Department Filter
        $studentQuery = User::where('role', 'student')->with(['department', 'schoolClass']);

        if ($request->filled('student_search')) {
            $search = $request->input('student_search');
            $studentQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('student_dept_id')) {
            $studentQuery->where('department_id', $request->input('student_dept_id'));
        }

        if ($request->filled('student_class_id')) {
            $studentQuery->where('class_id', $request->integer('student_class_id'));
        }

        $students = $studentQuery->latest()->paginate(15, ['*'], 'students_page');

        // 9. Audit Logs Trail (Paginated)
        $auditLogs = AuditLog::with('user')
            ->latest('created_at')
            ->paginate(15, ['*'], 'logs_page');

        // 10. Schedules with eager loaded relationships, term scope, and custom 7-day sort
        if ($request->filled('schedule_term_id')) {
            if ($request->input('schedule_term_id') === 'all') {
                $selectedScheduleTermId = null;
                $selectedScheduleTermParam = 'all';
            } else {
                $selectedScheduleTermId = $request->integer('schedule_term_id');
                $selectedScheduleTermParam = (string) $selectedScheduleTermId;
            }
        } else {
            $selectedScheduleTermId = $activeTerm?->id;
            $selectedScheduleTermParam = $activeTerm ? (string) $activeTerm->id : 'all';
        }

        $scheduleQuery = Schedule::with(['schoolClass.department', 'teacher', 'roomRelation', 'academicTerm']);

        if ($selectedScheduleTermId !== null) {
            $scheduleQuery->where('academic_term_id', $selectedScheduleTermId);
        }
        if ($request->filled('schedule_class_id')) {
            $scheduleQuery->where('class_id', $request->input('schedule_class_id'));
        }
        if ($request->filled('schedule_day')) {
            $scheduleQuery->where('day_of_week', $request->input('schedule_day'));
        }

        $schedules = $scheduleQuery->orderByRaw("CASE day_of_week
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
            ->paginate(20, ['*'], 'schedules_page');

        $allAnnouncements = Announcement::with('author')->latest()->paginate(15, ['*'], 'announcements_page');
        $announcements = Announcement::with('author')->latest()->take(15)->get();

        return view('admin.dashboard', compact(
            'stats',
            'academicTerms',
            'activeTerm',
            'selectedScheduleTermId',
            'selectedScheduleTermParam',
            'pendingTeachers',
            'departments',
            'classes',
            'allTeachers',
            'teachers',
            'rooms',
            'days',
            'students',
            'auditLogs',
            'schedules',
            'announcements',
            'allAnnouncements',
            'teacherAvailabilityData'
        ));
    }

    // ==========================================
    // DEPARTMENTS CRUD
    // ==========================================

    public function storeDepartment(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:10',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $normalized = mb_strtolower(trim((string) $value));
                    if (Department::whereRaw('LOWER(code) = ?', [$normalized])->exists()) {
                        $fail(__('validation.unique', ['attribute' => $attribute]));
                    }
                },
            ],
            'description' => ['nullable', 'string'],
        ]);

        $dept = Department::create($validated);

        AuditLog::record('department.created', $dept, [
            'name' => $dept->name,
            'code' => $dept->code,
        ]);

        return $this->redirectWithRecordFeedback(
            'departments',
            'department',
            $dept->id,
            'created',
            $dept->name_kh ?: $dept->name,
            'បានបង្កើតដេប៉ាតឺម៉ង់ថ្មីដោយជោគជ័យ!'
        );
    }

    public function updateDepartment(Request $request, Department $department)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:10',
                function (string $attribute, mixed $value, \Closure $fail) use ($department) {
                    $normalized = mb_strtolower(trim((string) $value));
                    if (Department::where('id', '!=', $department->id)->whereRaw('LOWER(code) = ?', [$normalized])->exists()) {
                        $fail(__('validation.unique', ['attribute' => $attribute]));
                    }
                },
            ],
            'description' => ['nullable', 'string'],
        ]);

        $department->update($validated);

        AuditLog::record('department.updated', $department, [
            'code' => $department->code,
        ]);

        return $this->redirectWithRecordFeedback(
            'departments',
            'department',
            $department->id,
            'updated',
            $department->name_kh ?: $department->name,
            'បានកែប្រែដេប៉ាតឺម៉ង់ដោយជោគជ័យ!'
        );
    }

    public function deleteDepartment(Department $department)
    {
        // Safety Cascading Check: Cannot delete department if classes or users exist
        if ($department->classes()->count() > 0 || $department->users()->count() > 0) {
            return $this->backToTab('departments')->with('error', __('messages.cannot_delete_dept_has_classes'));
        }

        $code = $department->code;
        $department->delete();

        AuditLog::record('department.deleted', null, ['code' => $code]);

        return $this->backToTab('departments')->with('success', 'បានលុបដេប៉ាតឺម៉ង់ដោយជោគជ័យ!');
    }

    // ==========================================
    // CLASSES CRUD
    // ==========================================

    public function storeClass(Request $request)
    {
        $validated = $request->validate([
            'department_id' => ['required', Rule::exists('departments', 'id')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:255'],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'year' => ['required', 'integer', 'min:1', 'max:5'],
            'semester' => ['nullable', 'integer', 'in:1,2'],
            'shift' => ['required', 'in:morning,afternoon,evening'],
            'room' => ['nullable', 'string', 'max:50'],
            'floor' => ['nullable', 'string', 'max:20'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $validated['name'] = trim($validated['name']);
        $validated['semester'] = (int) ($validated['semester'] ?? 1);

        $duplicateExists = SchoolClass::where('department_id', $validated['department_id'])
            ->where('year', $validated['year'])
            ->where('semester', $validated['semester'])
            ->where('shift', $validated['shift'])
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($validated['name'])])
            ->exists();

        if ($duplicateExists) {
            return $this->backToTab('classes')
                ->withErrors(['name' => __('messages.class_duplicate_exists')])
                ->withInput();
        }

        $class = SchoolClass::create($validated);

        AuditLog::record('class.created', $class, [
            'name' => $class->name,
            'department_id' => $class->department_id,
        ]);

        return $this->redirectWithRecordFeedback(
            'classes',
            'class',
            $class->id,
            'created',
            $class->name_kh ?: $class->name,
            'បានបង្កើតថ្នាក់រៀនថ្មីដោយជោគជ័យ!'
        );
    }

    public function updateClass(Request $request, SchoolClass $class)
    {
        $validated = $request->validate([
            'department_id' => ['required', Rule::exists('departments', 'id')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:255'],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'year' => ['required', 'integer', 'min:1', 'max:5'],
            'semester' => ['nullable', 'integer', 'in:1,2'],
            'shift' => ['required', 'in:morning,afternoon,evening'],
            'room' => ['nullable', 'string', 'max:50'],
            'floor' => ['nullable', 'string', 'max:20'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $validated['name'] = trim($validated['name']);
        $validated['semester'] = (int) ($validated['semester'] ?? $class->semester ?? 1);

        $duplicateExists = SchoolClass::where('id', '!=', $class->id)
            ->where('department_id', $validated['department_id'])
            ->where('year', $validated['year'])
            ->where('semester', $validated['semester'])
            ->where('shift', $validated['shift'])
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($validated['name'])])
            ->exists();

        if ($duplicateExists) {
            return $this->backToTab('classes')
                ->withErrors(['name' => __('messages.class_duplicate_exists')])
                ->withInput();
        }

        $class->update($validated);

        AuditLog::record('class.updated', $class, [
            'name' => $class->name,
        ]);

        return $this->redirectWithRecordFeedback(
            'classes',
            'class',
            $class->id,
            'updated',
            $class->name_kh ?: $class->name,
            'បានកែប្រែថ្នាក់រៀនដោយជោគជ័យ!'
        );
    }

    public function deleteClass(SchoolClass $class)
    {
        // Safety Guard: Cannot delete class if students or schedules are linked
        if ($class->students()->count() > 0 || $class->schedules()->count() > 0) {
            return $this->backToTab('classes')->with('error', __('messages.cannot_delete_class_has_students'));
        }

        $name = $class->name;
        $class->delete();

        AuditLog::record('class.deleted', null, ['name' => $name]);

        return $this->backToTab('classes')->with('success', 'បានលុបថ្នាក់រៀនដោយជោគជ័យ!');
    }

    // ==========================================
    // TEACHER APPROVAL & STATUS MANAGEMENT
    // ==========================================

    public function approveTeacher(User $user)
    {
        return DB::transaction(function () use ($user) {
            /** @var User $lockedUser */
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();

            if (!$lockedUser->isTeacher()) {
                return $this->backToTab('approvals')->with('error', 'អ្នកប្រើប្រាស់នេះមិនមែនជាគ្រូបង្រៀនឡើយ!');
            }

            $lockedUser->approve();

            AuditLog::record('teacher.approved', $lockedUser, [
                'teacher_name' => $lockedUser->name,
                'teacher_email' => $lockedUser->email,
            ]);

            return $this->backToTab('approvals')->with('success', 'បានអនុម័តគ្រូបង្រៀនដោយជោគជ័យ!');
        });
    }

    public function rejectTeacher(User $user)
    {
        return DB::transaction(function () use ($user) {
            /** @var User $lockedUser */
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();

            if (!$lockedUser->isTeacher()) {
                return $this->backToTab('approvals')->with('error', 'អ្នកប្រើប្រាស់នេះមិនមែនជាគ្រូបង្រៀនឡើយ!');
            }

            $lockedUser->reject();

            AuditLog::record('teacher.rejected', $lockedUser, [
                'teacher_name' => $lockedUser->name,
                'teacher_email' => $lockedUser->email,
            ]);

            return $this->backToTab('approvals')->with('success', 'បានបដិសេធសំណើសុំរបស់គ្រូបង្រៀនដោយជោគជ័យ!');
        });
    }

    public function toggleUserStatus(Request $request, User $user)
    {
        $request->validate([
            'status' => ['required', 'in:active,suspended'],
        ]);

        return DB::transaction(function () use ($request, $user) {
            /** @var User $lockedUser */
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();

            $tab = $lockedUser->role === 'student' ? 'students' : 'teachers';

            if ($lockedUser->id === Auth::id()) {
                return $this->backToTab($tab)->with('error', 'អ្នកមិនអាចផ្អាកគណនីផ្ទាល់ខ្លួនរបស់អ្នកបានឡើយ!');
            }

            $oldStatus = $lockedUser->status;
            $lockedUser->status = $request->status;
            $lockedUser->save();

            AuditLog::record('user.status_changed', $lockedUser, [
                'old_status' => $oldStatus,
                'new_status' => $request->status,
            ]);

            return $this->backToTab($tab)->with('success', 'បានកែប្រែស្ថានភាពអ្នកប្រើប្រាស់ដោយជោគជ័យ!');
        });
    }

    public function assignTeacherClasses(Request $request, User $user)
    {
        $request->validate([
            'class_ids' => ['nullable', 'array'],
            'class_ids.*' => ['exists:classes,id'],
            'subject' => ['nullable', 'string', 'max:255'],
        ]);

        $syncData = [];
        $subject = $request->input('subject', 'General');
        foreach ($request->input('class_ids', []) as $classId) {
            $syncData[$classId] = ['subject' => $subject];
        }

        $user->teachingClasses()->sync($syncData);

        AuditLog::record('teacher.assigned_classes', $user, [
            'class_count' => count($syncData),
        ]);

        return $this->backToTab('teachers')->with('success', 'បានចាត់តាំងថ្នាក់បង្រៀនជូនគ្រូដោយជោគជ័យ!');
    }

    public function deleteUser(User $user)
    {
        $tab = $user->role === 'student' ? 'students' : 'teachers';

        if ($user->id === Auth::id()) {
            return $this->backToTab($tab)->with('error', 'អ្នកមិនអាចលុបគណនីរបស់ខ្លួនឯងបានឡើយ!');
        }

        $name = $user->name;
        $role = $user->role;
        $user->delete(); // Soft delete

        AuditLog::record('user.deleted', null, [
            'name' => $name,
            'role' => $role,
        ]);

        return $this->backToTab($tab)->with('success', 'បានលុបគណនីអ្នកប្រើប្រាស់ដោយជោគជ័យ!');
    }

    /**
     * Bulk promote, deactivate, reactivate, or archive (SoftDelete) all students in a selected class.
     * Wrapped in DB::transaction with lockForUpdate() and mandatory AuditLog entry.
     */
    public function bulkStudentClassAction(Request $request)
    {
        $rules = [
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->whereNull('deleted_at')],
            'action' => ['required', 'in:suspend,activate,archive,promote'],
            'target_class_id' => ['nullable', 'integer', Rule::exists('classes', 'id')->whereNull('deleted_at')],
        ];

        if ($request->input('action') === 'promote') {
            $rules['target_class_id'] = ['required', 'integer', Rule::exists('classes', 'id')->whereNull('deleted_at'), 'different:class_id'];
        }

        $validated = $request->validate($rules);

        $class = SchoolClass::with('department')->findOrFail($validated['class_id']);
        $action = $validated['action'];
        $targetClass = $action === 'promote'
            ? SchoolClass::with('department')->findOrFail($validated['target_class_id'])
            : null;

        $result = DB::transaction(function () use ($class, $action, $targetClass) {
            if ($action === 'promote' && $targetClass) {
                $targetClass = SchoolClass::with('department')->where('id', $targetClass->id)->lockForUpdate()->firstOrFail();
            }

            $students = User::where('role', 'student')
                ->where('class_id', $class->id)
                ->lockForUpdate()
                ->get();

            if ($students->isEmpty()) {
                return ['count' => 0, 'ids' => [], 'error' => null];
            }

            if ($action === 'promote' && $targetClass && $targetClass->capacity > 0) {
                $currentTargetCount = User::where('role', 'student')
                    ->where('class_id', $targetClass->id)
                    ->count();
                $available = max(0, (int) $targetClass->capacity - $currentTargetCount);

                if ($currentTargetCount + $students->count() > (int) $targetClass->capacity) {
                    return [
                        'count' => 0,
                        'ids' => [],
                        'error' => __('messages.class_capacity_exceeded_promote', [
                            'count' => $students->count(),
                            'class' => $targetClass->name_kh ?? $targetClass->name,
                            'available' => $available,
                            'capacity' => $targetClass->capacity,
                        ]),
                    ];
                }
            }

            $studentIds = $students->pluck('id')->all();
            $shouldRevokeSessions = in_array($action, ['suspend', 'archive'], true);

            foreach ($students as $student) {
                if ($action === 'promote' && $targetClass) {
                    $student->class_id = $targetClass->id;
                    $student->department_id = $targetClass->department_id;
                    $student->save();
                } elseif ($action === 'suspend') {
                    $student->status = 'suspended';
                    $student->save();
                } elseif ($action === 'activate') {
                    $student->status = 'active';
                    $student->save();
                } elseif ($action === 'archive') {
                    $student->status = 'suspended';
                    $student->save();
                    $student->delete(); // SoftDelete — preserves audit/history integrity
                }

                if ($shouldRevokeSessions && method_exists($student, 'tokens')) {
                    $student->tokens()->delete();
                }
            }

            // Immediately invalidate active web sessions for suspended/archived students only
            if ($shouldRevokeSessions && Schema::hasTable('sessions')) {
                DB::table('sessions')->whereIn('user_id', $studentIds)->delete();
            }

            if ($action === 'promote' && $targetClass) {
                AuditLog::record('students.bulk_promote', $class, [
                    'source_class_id' => $class->id,
                    'source_class_name' => $class->name_kh ?? $class->name,
                    'target_class_id' => $targetClass->id,
                    'target_class_name' => $targetClass->name_kh ?? $targetClass->name,
                    'source_department_code' => $class->department?->code,
                    'target_department_code' => $targetClass->department?->code,
                    'affected_count' => count($studentIds),
                    'student_ids' => $studentIds,
                ]);
            } else {
                AuditLog::record('students.bulk_' . $action, $class, [
                    'class_id' => $class->id,
                    'class_name' => $class->name_kh ?? $class->name,
                    'department_code' => $class->department?->code,
                    'affected_count' => count($studentIds),
                    'student_ids' => $studentIds,
                ]);
            }

            return ['count' => count($studentIds), 'ids' => $studentIds, 'error' => null];
        });

        if (!empty($result['error'])) {
            return $this->backToTab('students')->with('error', $result['error']);
        }

        if ($result['count'] === 0) {
            return $this->backToTab('students')->with('error', __('messages.bulk_students_empty'));
        }

        if ($action === 'promote' && $targetClass) {
            return $this->backToTab('students')->with('success', __('messages.bulk_students_promoted_success', [
                'count' => $result['count'],
                'from_class' => $class->name_kh ?? $class->name,
                'to_class' => $targetClass->name_kh ?? $targetClass->name,
            ]));
        }

        $messageKey = match ($action) {
            'suspend' => 'bulk_students_suspended_success',
            'activate' => 'bulk_students_activated_success',
            'archive' => 'bulk_students_archived_success',
        };

        return $this->backToTab('students')->with('success', __("messages.{$messageKey}", [
            'count' => $result['count'],
            'class' => $class->name_kh ?? $class->name,
        ]));
    }

    /**
     * Transfer an individual student to another class (and sync their department_id).
     */
    public function transferStudentClass(Request $request, User $user)
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->whereNull('deleted_at')],
        ]);

        return DB::transaction(function () use ($validated, $user) {
            /** @var User $lockedStudent */
            $lockedStudent = User::with('schoolClass')->where('id', $user->id)->lockForUpdate()->firstOrFail();

            if (!$lockedStudent->isStudent()) {
                return $this->backToTab('students')->with('error', __('messages.user_not_student'));
            }

            $targetClass = SchoolClass::with('department')->where('id', $validated['class_id'])->lockForUpdate()->firstOrFail();

            if ((int) $lockedStudent->class_id === (int) $targetClass->id) {
                return $this->backToTab('students')->with('error', __('messages.student_already_in_class'));
            }

            if ($targetClass->capacity > 0) {
                $currentCount = User::where('role', 'student')
                    ->where('class_id', $targetClass->id)
                    ->count();

                if ($currentCount >= (int) $targetClass->capacity) {
                    return $this->backToTab('students')->with('error', __('messages.class_capacity_full', [
                        'class' => $targetClass->name_kh ?? $targetClass->name,
                        'capacity' => $targetClass->capacity,
                    ]));
                }
            }

            $oldClassId = $lockedStudent->class_id;
            $oldClassName = $lockedStudent->schoolClass
                ? ($lockedStudent->schoolClass->name_kh ?? $lockedStudent->schoolClass->name)
                : null;
            $oldDeptId = $lockedStudent->department_id;

            $lockedStudent->class_id = $targetClass->id;
            $lockedStudent->department_id = $targetClass->department_id;
            $lockedStudent->save();

            AuditLog::record('student.class_transferred', $lockedStudent, [
                'student_name' => $lockedStudent->name,
                'from_class_id' => $oldClassId,
                'from_class_name' => $oldClassName,
                'to_class_id' => $targetClass->id,
                'to_class_name' => $targetClass->name_kh ?? $targetClass->name,
                'from_department_id' => $oldDeptId,
                'to_department_id' => $targetClass->department_id,
            ]);

            return $this->backToTab('students')->with('success', __('messages.student_class_transferred_success', [
                'name' => $lockedStudent->name,
                'class' => $targetClass->name_kh ?? $targetClass->name,
            ]));
        });
    }

    /**
     * Build filtered student roster query (optional class filter & archived toggle).
     */
    protected function buildStudentRosterQuery(Request $request): array
    {
        $query = User::where('role', 'student')
            ->with(['department', 'schoolClass']);

        if ($request->boolean('include_archived')) {
            $query->withTrashed();
        }

        $selectedClass = null;
        if ($request->filled('class_id')) {
            $classId = $request->integer('class_id');
            $query->where('class_id', $classId);
            $selectedClass = SchoolClass::with('department')->find($classId);
        }

        return [$query->orderBy('name')->get(), $selectedClass];
    }

    /**
     * Printable student roster view (by class or all students).
     */
    public function printStudents(Request $request)
    {
        [$students, $selectedClass] = $this->buildStudentRosterQuery($request);

        AuditLog::record('students.printed', $selectedClass, [
            'class_id' => $selectedClass?->id,
            'count' => $students->count(),
        ]);

        return view('admin.students-print', [
            'students' => $students,
            'selectedClass' => $selectedClass,
        ]);
    }

    /**
     * Export student roster to UTF-8 CSV (with BOM for Khmer Excel compatibility).
     */
    public function exportStudentsCsv(Request $request): StreamedResponse
    {
        [$students, $selectedClass] = $this->buildStudentRosterQuery($request);

        AuditLog::record('students.exported', $selectedClass, [
            'format' => 'csv',
            'class_id' => $selectedClass?->id,
            'count' => $students->count(),
        ]);

        $filename = 'stic-students-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($students) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                '#',
                __('messages.full_name'),
                __('messages.email'),
                __('messages.phone'),
                __('messages.departments'),
                __('messages.classes'),
                __('messages.status'),
                __('messages.registered_at'),
            ]);

            foreach ($students as $index => $st) {
                fputcsv($handle, [
                    $index + 1,
                    $st->name,
                    $st->email,
                    $st->phone ?? '-',
                    $st->department?->code ?? '-',
                    $st->schoolClass ? ($st->schoolClass->name_kh ?? $st->schoolClass->name) : '-',
                    $st->trashed() ? 'archived' : $st->status,
                    $st->created_at?->timezone('Asia/Phnom_Penh')->format('d/m/Y g:i A') ?? '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    // ==========================================
    // ACADEMIC TERMS (YEARS & SEMESTERS)
    // ==========================================

    public function storeAcademicTerm(Request $request)
    {
        $validated = $request->validate([
            'academic_year' => ['required', 'string', 'max:20', 'regex:/^[0-9]{4}(-[0-9]{4})?$/'],
            'semester' => [
                'required',
                'integer',
                'in:1,2,3',
                Rule::unique('academic_terms', 'semester')
                    ->where(fn ($q) => $q->where('academic_year', $request->input('academic_year'))->whereNull('deleted_at')),
            ],
            'name' => ['nullable', 'string', 'max:100'],
            'name_kh' => ['nullable', 'string', 'max:100'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'set_active' => ['nullable', 'boolean'],
        ]);

        $name = trim((string) ($validated['name'] ?? '')) !== ''
            ? trim((string) $validated['name'])
            : "{$validated['academic_year']} — Semester {$validated['semester']}";

        $nameKh = trim((string) ($validated['name_kh'] ?? '')) !== ''
            ? trim((string) $validated['name_kh'])
            : "ឆ្នាំសិក្សា {$validated['academic_year']} — ឆមាសទី {$validated['semester']}";

        $term = DB::transaction(function () use ($request, $validated, $name, $nameKh) {
            $created = AcademicTerm::create([
                'academic_year' => $validated['academic_year'],
                'semester' => (int) $validated['semester'],
                'name' => $name,
                'name_kh' => $nameKh,
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
            ]);

            if ($request->boolean('set_active') || !AcademicTerm::where('is_active', true)->exists()) {
                $created = AcademicTerm::activateTerm($created);
            }

            AuditLog::record('academic_term.created', $created, [
                'academic_year' => $created->academic_year,
                'semester' => $created->semester,
                'is_active' => (bool) $created->is_active,
            ]);

            return $created;
        });

        return $this->redirectWithRecordFeedback(
            'schedules',
            'academic_term',
            $term->id,
            'created',
            $term->display_name,
            __('messages.academic_term_created_success')
        );
    }

    public function activateAcademicTerm(AcademicTerm $academicTerm)
    {
        $activated = AcademicTerm::activateTerm($academicTerm);

        AuditLog::record('academic_term.activated', $activated, [
            'academic_year' => $activated->academic_year,
            'semester' => $activated->semester,
        ]);

        return $this->backToTab('schedules')->with('success', __('messages.academic_term_activated_success', [
            'term' => $activated->display_name,
        ]));
    }

    public function deleteAcademicTerm(AcademicTerm $academicTerm)
    {
        if ($academicTerm->is_active) {
            return $this->backToTab('schedules')->with('error', __('messages.cannot_delete_active_term'));
        }

        if ($academicTerm->schedules()->count() > 0) {
            return $this->backToTab('schedules')->with('error', __('messages.cannot_delete_term_has_schedules'));
        }

        $details = [
            'academic_year' => $academicTerm->academic_year,
            'semester' => $academicTerm->semester,
        ];
        $academicTerm->delete();

        AuditLog::record('academic_term.deleted', null, $details);

        return $this->backToTab('schedules')->with('success', __('messages.academic_term_deleted_success'));
    }

    // ==========================================
    // SCHEDULES & TIMETABLE CONFLICT ENGINE
    // ==========================================

    public function storeSchedule(Request $request, TimetableConflictService $conflictService)
    {
        $validated = $request->validate([
            'academic_term_id' => ['nullable', 'integer', Rule::exists('academic_terms', 'id')->whereNull('deleted_at')],
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->whereNull('deleted_at')],
            'teacher_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', 'teacher')
                    ->where('status', 'active')
                    ->whereNull('deleted_at'),
            ],
            'subject' => 'required|string|max:255',
            'day_of_week' => 'required|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'shift' => 'required|in:morning,afternoon,evening',
            'room_id' => ['nullable', 'integer', Rule::exists('rooms', 'id')->whereNull('deleted_at')],
            'room' => 'nullable|string|max:100',
            'start_time' => ['nullable', 'date_format:H:i', 'required_with:end_time'],
            'end_time' => ['nullable', 'date_format:H:i', 'required_with:start_time', 'after:start_time'],
        ]);

        if (empty($validated['academic_term_id'])) {
            $validated['academic_term_id'] = AcademicTerm::active()?->id;
        }

        if (!empty($validated['room_id']) && empty($validated['room'])) {
            $room = Room::find($validated['room_id']);
            $validated['room'] = $room?->name;
        }

        $schedule = $conflictService->createScheduleSafely($validated);

        $schedule->loadMissing('schoolClass');

        AuditLog::record('schedule.created', $schedule, [
            'academic_term_id' => $schedule->academic_term_id,
            'class_id' => $schedule->class_id,
            'teacher_id' => $schedule->teacher_id,
            'subject' => $schedule->subject,
            'day_of_week' => $schedule->day_of_week,
            'start_time' => $schedule->start_time,
            'end_time' => $schedule->end_time,
            'room' => $schedule->display_room,
        ]);

        return $this->redirectWithRecordFeedback(
            'schedules',
            'schedule',
            $schedule->id,
            'created',
            trim($schedule->subject . ' · ' . ($schedule->schoolClass?->name_kh ?? $schedule->schoolClass?->name ?? '')),
            __('messages.schedule_created_success')
        );
    }

    public function updateSchedule(
        Request $request,
        Schedule $schedule,
        TimetableConflictService $conflictService,
        TelegramService $telegramService
    ) {
        $validated = $request->validate([
            'academic_term_id' => ['nullable', 'integer', Rule::exists('academic_terms', 'id')->whereNull('deleted_at')],
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->whereNull('deleted_at')],
            'teacher_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', 'teacher')
                    ->where('status', 'active')
                    ->whereNull('deleted_at'),
            ],
            'subject' => 'required|string|max:255',
            'day_of_week' => 'required|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'shift' => 'required|in:morning,afternoon,evening',
            'room_id' => ['nullable', 'integer', Rule::exists('rooms', 'id')->whereNull('deleted_at')],
            'room' => 'nullable|string|max:100',
            'start_time' => ['nullable', 'date_format:H:i', 'required_with:end_time'],
            'end_time' => ['nullable', 'date_format:H:i', 'required_with:start_time', 'after:start_time'],
            'notify_telegram' => 'nullable|boolean',
        ]);

        if (!$request->has('academic_term_id')) {
            $validated['academic_term_id'] = $schedule->academic_term_id;
        }

        if (!empty($validated['room_id']) && empty($validated['room'])) {
            $room = Room::find($validated['room_id']);
            $validated['room'] = $room?->name;
        }

        $before = [
            'academic_term_id' => $schedule->academic_term_id,
            'class_id' => $schedule->class_id,
            'teacher_id' => $schedule->teacher_id,
            'subject' => $schedule->subject,
            'day_of_week' => $schedule->day_of_week,
            'shift' => $schedule->shift,
            'start_time' => $schedule->start_time,
            'end_time' => $schedule->end_time,
            'room' => $schedule->display_room,
        ];

        $updatePayload = collect($validated)->except('notify_telegram')->all();
        $updated = $conflictService->updateScheduleSafely($schedule, $updatePayload);
        $updated->load(['schoolClass', 'teacher', 'roomRelation']);

        $after = [
            'academic_term_id' => $updated->academic_term_id,
            'class_id' => $updated->class_id,
            'teacher_id' => $updated->teacher_id,
            'subject' => $updated->subject,
            'day_of_week' => $updated->day_of_week,
            'shift' => $updated->shift,
            'start_time' => $updated->start_time,
            'end_time' => $updated->end_time,
            'room' => $updated->display_room,
        ];

        AuditLog::record('schedule.updated', $updated, [
            'before' => $before,
            'after' => $after,
        ]);

        if ($request->boolean('notify_telegram')) {
            $timeRange = $updated->formatted_time_range !== ''
                ? $updated->formatted_time_range
                : ucfirst($updated->shift);

            $details = sprintf(
                "ថ្នាក់៖ %s\nមុខវិជ្ជា៖ %s\nគ្រូបង្រៀន៖ %s\nថ្ងៃ៖ %s (%s)\nបន្ទប់៖ %s",
                $updated->schoolClass?->name_kh ?? $updated->schoolClass?->name ?? '-',
                $updated->subject,
                $updated->teacher?->name ?? '-',
                __('messages.' . $updated->day_of_week),
                $timeRange,
                $updated->display_room
            );

            $message = $telegramService->formatScheduleAlert(
                __('messages.schedule_change_alert_title'),
                $details
            );

            SendTelegramNotificationJob::dispatch(null, $message);
            AuditLog::record('telegram.schedule_alert_dispatched', $updated, [
                'schedule_id' => $updated->id,
            ]);
        }

        return $this->redirectWithRecordFeedback(
            'schedules',
            'schedule',
            $updated->id,
            'updated',
            trim($updated->subject . ' · ' . ($updated->schoolClass?->name_kh ?? $updated->schoolClass?->name ?? '')),
            __('messages.schedule_updated_success')
        );
    }

    public function deleteSchedule(Schedule $schedule)
    {
        $details = [
            'class_id' => $schedule->class_id,
            'subject' => $schedule->subject,
            'teacher_id' => $schedule->teacher_id,
            'day_of_week' => $schedule->day_of_week,
            'start_time' => $schedule->start_time,
            'end_time' => $schedule->end_time,
        ];

        $schedule->delete();

        AuditLog::record('schedule.deleted', null, $details);

        return $this->backToTab('schedules')->with('success', __('messages.schedule_deleted_success'));
    }

    // ==========================================
    // ROOMS CRUD
    // ==========================================

    public function storeRoom(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:50',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $normalized = mb_strtolower(trim((string) $value));
                    if (Room::whereRaw('LOWER(name) = ?', [$normalized])->exists()) {
                        $fail(__('validation.unique', ['attribute' => $attribute]));
                    }
                },
            ],
            'name_kh' => 'nullable|string|max:100',
            'building' => 'nullable|string|max:50',
            'floor' => 'nullable|string|max:20',
            'capacity' => 'nullable|integer|min:1|max:500',
            'room_type' => 'required|string|max:100',
        ]);

        $validated['name'] = trim($validated['name']);

        $room = Room::create($validated);

        AuditLog::record('room.created', $room, [
            'name' => $room->name,
            'building' => $room->building,
            'capacity' => $room->capacity,
        ]);

        return $this->redirectWithRecordFeedback(
            'rooms',
            'room',
            $room->id,
            'created',
            $room->display_name,
            __('messages.room_created_success')
        );
    }

    public function updateRoom(Request $request, Room $room)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:50',
                function (string $attribute, mixed $value, \Closure $fail) use ($room) {
                    $normalized = mb_strtolower(trim((string) $value));
                    if (Room::where('id', '!=', $room->id)->whereRaw('LOWER(name) = ?', [$normalized])->exists()) {
                        $fail(__('validation.unique', ['attribute' => $attribute]));
                    }
                },
            ],
            'name_kh' => 'nullable|string|max:100',
            'building' => 'nullable|string|max:50',
            'floor' => 'nullable|string|max:20',
            'capacity' => 'nullable|integer|min:1|max:500',
            'room_type' => 'required|string|max:100',
        ]);

        $validated['name'] = trim($validated['name']);

        DB::transaction(function () use ($room, $validated) {
            $before = [
                'name' => $room->name,
                'name_kh' => $room->name_kh,
                'building' => $room->building,
                'floor' => $room->floor,
                'capacity' => $room->capacity,
                'room_type' => $room->room_type,
            ];

            $room->update($validated);

            if ($room->name !== $before['name']) {
                Schedule::where('room_id', $room->id)->update(['room' => $room->name]);
            }

            AuditLog::record('room.updated', $room, [
                'before' => $before,
                'after' => [
                    'name' => $room->name,
                    'name_kh' => $room->name_kh,
                    'building' => $room->building,
                    'floor' => $room->floor,
                    'capacity' => $room->capacity,
                    'room_type' => $room->room_type,
                ],
            ]);
        });

        return $this->redirectWithRecordFeedback(
            'rooms',
            'room',
            $room->id,
            'updated',
            $room->display_name,
            __('messages.room_updated_success')
        );
    }

    public function deleteRoom(Room $room)
    {
        if ($room->schedules()->count() > 0) {
            return $this->backToTab('rooms')->with('error', __('messages.cannot_delete_room_has_schedules'));
        }

        $name = $room->name;
        $room->delete();

        AuditLog::record('room.deleted', null, ['name' => $name]);

        return $this->backToTab('rooms')->with('success', __('messages.room_deleted_success'));
    }

    // ==========================================
    // ANNOUNCEMENTS
    // ==========================================

    private function resolveAnnouncementAudienceLabel(Announcement $announcement): string
    {
        return match ($announcement->target_type) {
            'class' => (function () use ($announcement) {
                $cls = $announcement->target_id ? SchoolClass::find($announcement->target_id) : null;
                return $cls ? ($cls->name_kh ?? $cls->name) : 'តាមថ្នាក់រៀន';
            })(),
            'dept_students' => (function () use ($announcement) {
                $dept = $announcement->target_id ? Department::find($announcement->target_id) : null;
                return $dept ? (($dept->name_kh ?? $dept->name) . ' (សិស្ស)') : 'តាមដេប៉ាតឺម៉ង់ (សិស្ស)';
            })(),
            'dept_teachers' => (function () use ($announcement) {
                $dept = $announcement->target_id ? Department::find($announcement->target_id) : null;
                return $dept ? (($dept->name_kh ?? $dept->name) . ' (គ្រូ)') : 'តាមដេប៉ាតឺម៉ង់ (គ្រូ)';
            })(),
            'all_students' => 'សិស្ស/និស្សិតទាំងអស់',
            'all_teachers' => 'គ្រូបង្រៀនទាំងអស់',
            default => 'សាធារណៈ (ទាំងអស់គ្នា)',
        };
    }

    private function buildAnnouncementShareText(Announcement $announcement): string
    {
        $announcement->loadMissing('author:id,name');
        $audience = $this->resolveAnnouncementAudienceLabel($announcement);
        $authorName = $announcement->author?->name ?? 'Admin STIC';
        $timestamp = ($announcement->updated_at ?? $announcement->created_at ?? now())
            ->timezone('Asia/Phnom_Penh')
            ->format('d/m/Y g:i A');

        return "សេចក្ដីជូនដំណឹង — STIC Info\n"
            . "--------------------\n"
            . "ចំណងជើង៖ {$announcement->title}\n"
            . "គោលដៅ៖ {$audience}\n\n"
            . "{$announcement->content}\n\n"
            . "--------------------\n"
            . "ផ្សាយដោយ៖ {$authorName} · {$timestamp}";
    }

    /**
     * Validate announcement payload including strict target_id existence for class/department audiences.
     */
    private function validateAnnouncementPayload(Request $request): array
    {
        $targetType = (string) $request->input('target_type');

        $targetIdRules = ['nullable', 'integer'];
        if ($targetType === 'class') {
            $targetIdRules = ['required', 'integer', Rule::exists('classes', 'id')->whereNull('deleted_at')];
        } elseif (in_array($targetType, ['dept_students', 'dept_teachers'], true)) {
            $targetIdRules = ['required', 'integer', Rule::exists('departments', 'id')->whereNull('deleted_at')];
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'target_type' => 'required|in:public,all_students,class,dept_students,all_teachers,dept_teachers',
            'target_id' => $targetIdRules,
            'send_telegram' => 'nullable|boolean',
        ]);

        $validated['target_id'] = in_array($validated['target_type'], ['public', 'all_students', 'all_teachers'], true)
            ? null
            : (int) $validated['target_id'];

        return $validated;
    }

    public function storeAnnouncement(Request $request)
    {
        $validated = $this->validateAnnouncementPayload($request);

        $announcement = Announcement::create([
            'author_id' => Auth::id(),
            'title' => strip_tags($validated['title']),
            'content' => strip_tags($validated['content']),
            'target_type' => $validated['target_type'],
            'target_id' => $validated['target_id'],
            'is_telegram_sent' => false,
        ]);

        AuditLog::record('announcement.created', $announcement, [
            'title' => $announcement->title,
            'target_type' => $announcement->target_type,
        ]);

        // Dispatch background queue job for Telegram notification if requested or public
        if ($request->boolean('send_telegram') || in_array($announcement->target_type, ['public', 'all_students'])) {
            SendTelegramNotificationJob::dispatch($announcement);
            AuditLog::record('telegram.broadcast_dispatched', $announcement, [
                'title' => $announcement->title,
            ]);
        }

        $announcement->loadMissing('author:id,name');

        return $this->redirectWithRecordFeedback(
            'announcements',
            'announcement',
            $announcement->id,
            'created',
            $announcement->title,
            'បានប្រកាសដំណឹងដោយជោគជ័យ!'
        )->with('quick_share_announcement', [
            'id' => $announcement->id,
            'title' => $announcement->title,
            'audience' => $this->resolveAnnouncementAudienceLabel($announcement),
            'text' => $this->buildAnnouncementShareText($announcement),
        ]);
    }

    public function updateAnnouncement(Request $request, Announcement $announcement)
    {
        $validated = $this->validateAnnouncementPayload($request);

        $before = [
            'title' => $announcement->title,
            'target_type' => $announcement->target_type,
            'target_id' => $announcement->target_id,
        ];

        $announcement->update([
            'title' => strip_tags($validated['title']),
            'content' => strip_tags($validated['content']),
            'target_type' => $validated['target_type'],
            'target_id' => $validated['target_id'],
        ]);

        AuditLog::record('announcement.updated', $announcement, [
            'before' => $before,
            'after' => [
                'title' => $announcement->title,
                'target_type' => $announcement->target_type,
                'target_id' => $announcement->target_id,
            ],
        ]);

        if ($request->boolean('send_telegram')) {
            SendTelegramNotificationJob::dispatch($announcement);
            AuditLog::record('telegram.broadcast_dispatched', $announcement, [
                'title' => $announcement->title,
                'reason' => 'announcement_updated',
            ]);
        }

        $announcement->loadMissing('author:id,name');

        return $this->redirectWithRecordFeedback(
            'announcements',
            'announcement',
            $announcement->id,
            'updated',
            $announcement->title,
            __('messages.announcement_updated_success')
        )->with('quick_share_announcement', [
            'id' => $announcement->id,
            'title' => $announcement->title,
            'audience' => $this->resolveAnnouncementAudienceLabel($announcement),
            'text' => $this->buildAnnouncementShareText($announcement),
        ]);
    }

    public function deleteAnnouncement(Announcement $announcement)
    {
        $announcement->delete();
        return $this->backToTab('announcements')->with('success', 'បានលុបដំណឹងដោយជោគជ័យ!');
    }
}
