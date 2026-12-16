<?php

namespace App\Services;

use App\Models\Room;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TimetableConflictService
{
    /**
     * Validate and create a schedule safely inside a database transaction with pessimistic row locking.
     *
     * @param array $data
     * @param int|null $ignoreScheduleId
     * @return Schedule
     * @throws ValidationException
     */
    public function createScheduleSafely(array $data, ?int $ignoreScheduleId = null): Schedule
    {
        try {
            return DB::transaction(function () use ($data, $ignoreScheduleId) {
                $this->validateTimeRange($data);
                $this->acquireConcurrencyLocks($data);

                $this->detectConflicts($data, $ignoreScheduleId);

                return Schedule::create($data);
            });
        } catch (QueryException $e) {
            $this->rethrowExclusionViolation($e);
            throw $e;
        }
    }

    /**
     * Validate and update an existing schedule safely with conflict detection.
     *
     * @param Schedule $schedule
     * @param array $data
     * @return Schedule
     * @throws ValidationException
     */
    public function updateScheduleSafely(Schedule $schedule, array $data): Schedule
    {
        try {
            return DB::transaction(function () use ($schedule, $data) {
                $this->validateTimeRange($data);

                if (!array_key_exists('academic_term_id', $data)) {
                    $data['academic_term_id'] = $schedule->academic_term_id;
                }

                $this->acquireConcurrencyLocks($data);

                $this->detectConflicts($data, $schedule->id);

                $schedule->update($data);
                return $schedule;
            });
        } catch (QueryException $e) {
            $this->rethrowExclusionViolation($e);
            throw $e;
        }
    }

    /**
     * Acquire deterministic pessimistic locks on parent entities (teacher, class, room),
     * PostgreSQL transaction-scoped advisory locks, and existing schedule rows so even
     * concurrent first-time inserts on an empty day/term serialize cleanly without races.
     */
    protected function acquireConcurrencyLocks(array $data): void
    {
        $teacherId = isset($data['teacher_id']) ? (int) $data['teacher_id'] : null;
        $classId = isset($data['class_id']) ? (int) $data['class_id'] : null;
        $roomId = !empty($data['room_id']) ? (int) $data['room_id'] : null;
        $termKey = (int) ($data['academic_term_id'] ?? 0);
        $dayOfWeek = (string) ($data['day_of_week'] ?? '');

        if (DB::getDriverName() === 'pgsql') {
            $lockKeys = [];
            if ($teacherId) {
                $lockKeys[] = "sched:t:{$termKey}:{$dayOfWeek}:{$teacherId}";
            }
            if ($classId) {
                $lockKeys[] = "sched:c:{$termKey}:{$dayOfWeek}:{$classId}";
            }
            if ($roomId) {
                $lockKeys[] = "sched:r:{$termKey}:{$dayOfWeek}:{$roomId}";
            }
            sort($lockKeys);
            foreach ($lockKeys as $key) {
                DB::statement('SELECT pg_advisory_xact_lock(hashtext(?))', [$key]);
            }
        }

        // Lock always-existing parent rows in deterministic order (User -> SchoolClass -> Room)
        // so concurrent inserts on an empty schedule table cannot slip past empty row locks.
        if ($teacherId) {
            User::where('id', $teacherId)->lockForUpdate()->first();
        }
        if ($classId) {
            SchoolClass::where('id', $classId)->lockForUpdate()->first();
        }
        if ($roomId) {
            Room::where('id', $roomId)->lockForUpdate()->first();
        }

        $lockQuery = Schedule::where('day_of_week', $dayOfWeek);
        $this->applyTermScope($lockQuery, $data['academic_term_id'] ?? null);
        $lockQuery->lockForUpdate()->get();
    }

    /**
     * Convert PostgreSQL exclusion constraint violations (SQLSTATE 23P01) into user-friendly ValidationExceptions.
     *
     * @throws ValidationException
     */
    protected function rethrowExclusionViolation(QueryException $e): void
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        if ($sqlState !== '23P01') {
            return;
        }

        $msg = $e->getMessage();
        if (str_contains($msg, 'no_class_overlap')) {
            throw ValidationException::withMessages([
                'class_id' => [__('messages.schedule_conflict_class')],
            ]);
        }
        if (str_contains($msg, 'no_room_overlap')) {
            throw ValidationException::withMessages([
                'room' => [__('messages.schedule_conflict_room')],
            ]);
        }

        throw ValidationException::withMessages([
            'teacher_id' => [__('messages.schedule_conflict_teacher')],
        ]);
    }

    /**
     * Scope a schedule conflict query to the matching academic term (or legacy null term).
     */
    protected function applyTermScope($query, mixed $termId): void
    {
        if ($termId !== null && $termId !== '') {
            $query->where('academic_term_id', (int) $termId);
        } else {
            $query->whereNull('academic_term_id');
        }
    }

    /**
     * Validate start_time and end_time range sanity.
     */
    protected function validateTimeRange(array $data): void
    {
        $start = isset($data['start_time']) && trim((string) $data['start_time']) !== '' ? trim((string) $data['start_time']) : null;
        $end = isset($data['end_time']) && trim((string) $data['end_time']) !== '' ? trim((string) $data['end_time']) : null;

        if (($start !== null) xor ($end !== null)) {
            $missingField = $start === null ? 'start_time' : 'end_time';
            throw ValidationException::withMessages([
                $missingField => [__('messages.time_range_incomplete')],
            ]);
        }

        if ($start !== null && $end !== null && $start >= $end) {
            throw ValidationException::withMessages([
                'end_time' => [__('messages.time_end_before_start') ?? 'ម៉ោងបញ្ចប់ត្រូវតែធំជាងម៉ោងចាប់ផ្ដើម! (End time must be after start time)'],
            ]);
        }
    }

    /**
     * Detect conflicts across Teacher, Class, and Room dimensions.
     *
     * Mathematical Overlap Formula:
     * (existing_start < new_end) AND (existing_end > new_start)
     * Adjacent slots (e.g. 08:00-10:00 and 10:00-12:00) are explicitly permitted.
     *
     * @param array $data
     * @param int|null $ignoreScheduleId
     * @throws ValidationException
     */
    public function detectConflicts(array $data, ?int $ignoreScheduleId = null): void
    {
        $teacherId = $data['teacher_id'];
        $classId = $data['class_id'];
        $dayOfWeek = $data['day_of_week'];
        $shift = $data['shift'];
        $termId = $data['academic_term_id'] ?? null;
        $roomId = $data['room_id'] ?? null;
        $roomName = $data['room'] ?? null;
        $newStart = $data['start_time'] ?? null;
        $newEnd = $data['end_time'] ?? null;

        $timeOverlapQuery = function ($query) use ($newStart, $newEnd, $shift) {
            if ($newStart && $newEnd) {
                $query->where(function ($q) use ($newStart, $newEnd) {
                    $q->whereNotNull('start_time')
                      ->whereNotNull('end_time')
                      ->where('start_time', '<', $newEnd)
                      ->where('end_time', '>', $newStart);
                })->orWhere(function ($q) use ($shift) {
                    $q->where(function ($sq) {
                        $sq->whereNull('start_time')->orWhereNull('end_time');
                    })->where('shift', $shift);
                });
            } else {
                $query->where('shift', $shift);
            }
        };

        // 1. TEACHER CONFLICT CHECK
        $teacherQuery = Schedule::where('teacher_id', $teacherId)
            ->where('day_of_week', $dayOfWeek)
            ->when($ignoreScheduleId, fn($q) => $q->where('id', '!=', $ignoreScheduleId));
        $this->applyTermScope($teacherQuery, $termId);
        $teacherConflict = $teacherQuery->where($timeOverlapQuery)
            ->with(['schoolClass', 'teacher'])
            ->first();

        if ($teacherConflict) {
            $slotInfo = $teacherConflict->formatted_time_range !== ''
                ? " ({$teacherConflict->formatted_time_range})"
                : " (វេន " . ucfirst($teacherConflict->shift) . ")";
            $className = $teacherConflict->schoolClass?->name ?? 'ថ្នាក់ផ្សេង';

            throw ValidationException::withMessages([
                'teacher_id' => [__('messages.schedule_conflict_teacher') . " [{$className}{$slotInfo}]"],
            ]);
        }

        // 2. CLASS CONFLICT CHECK
        $classQuery = Schedule::where('class_id', $classId)
            ->where('day_of_week', $dayOfWeek)
            ->when($ignoreScheduleId, fn($q) => $q->where('id', '!=', $ignoreScheduleId));
        $this->applyTermScope($classQuery, $termId);
        $classConflict = $classQuery->where($timeOverlapQuery)
            ->with(['schoolClass', 'teacher'])
            ->first();

        if ($classConflict) {
            $slotInfo = $classConflict->formatted_time_range !== ''
                ? " ({$classConflict->formatted_time_range})"
                : " (វេន " . ucfirst($classConflict->shift) . ")";

            throw ValidationException::withMessages([
                'class_id' => [__('messages.schedule_conflict_class') . " [{$classConflict->subject}{$slotInfo}]"],
            ]);
        }

        // 3. ROOM CONFLICT CHECK
        if ($roomId || $roomName) {
            $roomQuery = Schedule::where('day_of_week', $dayOfWeek)
                ->when($ignoreScheduleId, fn($q) => $q->where('id', '!=', $ignoreScheduleId));
            $this->applyTermScope($roomQuery, $termId);
            $roomConflict = $roomQuery->where(function ($q) use ($roomId, $roomName) {
                    if ($roomId) {
                        $q->where('room_id', $roomId);
                    }
                    if ($roomName) {
                        $q->orWhere('room', $roomName);
                    }
                })
                ->where($timeOverlapQuery)
                ->with(['schoolClass', 'teacher'])
                ->first();

            if ($roomConflict) {
                $slotInfo = $roomConflict->formatted_time_range !== ''
                    ? " ({$roomConflict->formatted_time_range})"
                    : " (វេន " . ucfirst($roomConflict->shift) . ")";
                $conflictClass = $roomConflict->schoolClass?->name ?? 'ថ្នាក់ផ្សេង';

                throw ValidationException::withMessages([
                    'room' => [__('messages.schedule_conflict_room') . " [{$conflictClass}{$slotInfo}]"],
                ]);
            }
        }
    }
}
