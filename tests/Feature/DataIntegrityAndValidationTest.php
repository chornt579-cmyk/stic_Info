<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
use App\Models\Announcement;
use App\Models\Department;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\TimetableConflictService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DataIntegrityAndValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $activeTeacher;
    private User $pendingTeacher;
    private User $student;
    private Department $department;
    private SchoolClass $classA;
    private SchoolClass $classB;
    private Room $room;
    private AcademicTerm $term;

    protected function setUp(): void
    {
        parent::setUp();

        $this->department = Department::create([
            'name' => 'Information Technology',
            'name_kh' => 'បច្ចេកវិទ្យាព័ត៌មាន',
            'code' => 'IT',
        ]);

        $this->classA = SchoolClass::create([
            'department_id' => $this->department->id,
            'name' => 'IT Year 1 Morning',
            'name_kh' => 'IT ឆ្នាំទី១ ព្រឹក',
            'year' => 1,
            'semester' => 1,
            'shift' => 'morning',
            'capacity' => 2,
        ]);

        $this->classB = SchoolClass::create([
            'department_id' => $this->department->id,
            'name' => 'IT Year 2 Morning',
            'name_kh' => 'IT ឆ្នាំទី២ ព្រឹក',
            'year' => 2,
            'semester' => 1,
            'shift' => 'morning',
            'capacity' => 2,
        ]);

        $this->room = Room::create([
            'name' => 'Lab 101',
            'name_kh' => 'បន្ទប់កុំព្យូទ័រ ១០១',
            'building' => 'A',
            'floor' => '1',
            'capacity' => 35,
            'room_type' => 'lab',
        ]);

        $this->term = AcademicTerm::create([
            'academic_year' => '2026-2027',
            'semester' => 1,
            'name' => '2026-2027 — Semester 1',
            'name_kh' => 'ឆ្នាំសិក្សា 2026-2027 — ឆមាសទី ១',
        ]);
        AcademicTerm::activateTerm($this->term);

        $this->admin = User::forceCreate([
            'name' => 'Admin Integrity',
            'email' => 'admin.integrity@stic.edu.kh',
            'password' => bcrypt('Password123'),
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->activeTeacher = User::forceCreate([
            'name' => 'Active Teacher',
            'email' => 'teacher.active@stic.edu.kh',
            'password' => bcrypt('Password123'),
            'role' => 'teacher',
            'status' => 'active',
            'department_id' => $this->department->id,
        ]);

        $this->pendingTeacher = User::forceCreate([
            'name' => 'Pending Teacher',
            'email' => 'teacher.pending@stic.edu.kh',
            'password' => bcrypt('Password123'),
            'role' => 'teacher',
            'status' => 'pending',
            'department_id' => $this->department->id,
        ]);

        $this->student = User::forceCreate([
            'name' => 'Student One',
            'email' => 'student.one@stic.edu.kh',
            'password' => bcrypt('Password123'),
            'role' => 'student',
            'status' => 'active',
            'department_id' => $this->department->id,
            'class_id' => $this->classA->id,
        ]);
    }

    public function test_schedule_rejects_unpaired_start_or_end_time(): void
    {
        // Only start_time via HTTP
        $res1 = $this->actingAs($this->admin)->post('/admin/schedules', [
            'academic_term_id' => $this->term->id,
            'class_id' => $this->classA->id,
            'teacher_id' => $this->activeTeacher->id,
            'subject' => 'Web Dev',
            'day_of_week' => 'monday',
            'shift' => 'morning',
            'room_id' => $this->room->id,
            'start_time' => '08:00',
            'end_time' => null,
        ]);
        $res1->assertSessionHasErrors('end_time');

        // Only end_time via HTTP
        $res2 = $this->actingAs($this->admin)->post('/admin/schedules', [
            'academic_term_id' => $this->term->id,
            'class_id' => $this->classA->id,
            'teacher_id' => $this->activeTeacher->id,
            'subject' => 'Web Dev',
            'day_of_week' => 'monday',
            'shift' => 'morning',
            'room_id' => $this->room->id,
            'start_time' => null,
            'end_time' => '10:00',
        ]);
        $res2->assertSessionHasErrors('start_time');

        // Service-level guard also rejects unpaired times
        $service = app(TimetableConflictService::class);
        $this->expectException(ValidationException::class);
        $service->createScheduleSafely([
            'academic_term_id' => $this->term->id,
            'class_id' => $this->classA->id,
            'teacher_id' => $this->activeTeacher->id,
            'subject' => 'Direct Service Test',
            'day_of_week' => 'tuesday',
            'shift' => 'morning',
            'start_time' => '08:00',
            'end_time' => null,
        ]);
    }

    public function test_schedule_rejects_inactive_or_non_teacher_and_soft_deleted_entities(): void
    {
        // Pending teacher rejected
        $this->actingAs($this->admin)->post('/admin/schedules', [
            'academic_term_id' => $this->term->id,
            'class_id' => $this->classA->id,
            'teacher_id' => $this->pendingTeacher->id,
            'subject' => 'Networking',
            'day_of_week' => 'monday',
            'shift' => 'morning',
            'start_time' => '08:00',
            'end_time' => '10:00',
        ])->assertSessionHasErrors('teacher_id');

        // Student user as teacher_id rejected
        $this->actingAs($this->admin)->post('/admin/schedules', [
            'academic_term_id' => $this->term->id,
            'class_id' => $this->classA->id,
            'teacher_id' => $this->student->id,
            'subject' => 'Networking',
            'day_of_week' => 'monday',
            'shift' => 'morning',
            'start_time' => '08:00',
            'end_time' => '10:00',
        ])->assertSessionHasErrors('teacher_id');

        // Soft-deleted room and soft-deleted term rejected
        $deletedRoom = Room::create([
            'name' => 'Old Room 999',
            'room_type' => 'lecture',
        ]);
        $deletedRoom->delete();

        $deletedTerm = AcademicTerm::create([
            'academic_year' => '2025-2026',
            'semester' => 2,
            'name' => '2025-2026 — Semester 2',
        ]);
        $deletedTerm->delete();

        $this->actingAs($this->admin)->post('/admin/schedules', [
            'academic_term_id' => $deletedTerm->id,
            'class_id' => $this->classA->id,
            'teacher_id' => $this->activeTeacher->id,
            'room_id' => $deletedRoom->id,
            'subject' => 'Networking',
            'day_of_week' => 'monday',
            'shift' => 'morning',
            'start_time' => '08:00',
            'end_time' => '10:00',
        ])->assertSessionHasErrors(['academic_term_id', 'room_id']);
    }

    public function test_announcement_validates_target_id_matches_existing_class_or_department(): void
    {
        Queue::fake();

        // Class target with non-existent class ID rejected
        $this->actingAs($this->admin)->post('/admin/announcements', [
            'title' => 'Invalid Class Target',
            'content' => 'Should fail',
            'target_type' => 'class',
            'target_id' => 99999,
        ])->assertSessionHasErrors('target_id');

        // Dept target with missing target_id rejected
        $this->actingAs($this->admin)->post('/admin/announcements', [
            'title' => 'Missing Dept Target',
            'content' => 'Should fail',
            'target_type' => 'dept_students',
            'target_id' => null,
        ])->assertSessionHasErrors('target_id');

        // Public announcement clears stray target_id
        $this->actingAs($this->admin)->post('/admin/announcements', [
            'title' => 'Public Notice',
            'content' => 'Valid public notice',
            'target_type' => 'public',
            'target_id' => 12345,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('announcements', [
            'title' => 'Public Notice',
            'target_type' => 'public',
            'target_id' => null,
        ]);
    }

    public function test_duplicate_class_prevented_and_capacity_max_enforced(): void
    {
        // Duplicate class (case-insensitive) in same dept/year/semester/shift rejected
        $this->actingAs($this->admin)->post('/admin/classes', [
            'department_id' => $this->department->id,
            'name' => 'it year 1 morning',
            'year' => 1,
            'semester' => 1,
            'shift' => 'morning',
            'capacity' => 30,
        ])->assertSessionHasErrors('name');

        // Capacity above 500 rejected
        $this->actingAs($this->admin)->post('/admin/classes', [
            'department_id' => $this->department->id,
            'name' => 'IT Year 3 Morning',
            'year' => 3,
            'semester' => 1,
            'shift' => 'morning',
            'capacity' => 99999,
        ])->assertSessionHasErrors('capacity');

        // Soft-deleted class name CAN be recreated
        $tempClass = SchoolClass::create([
            'department_id' => $this->department->id,
            'name' => 'IT Temp Class',
            'year' => 4,
            'semester' => 1,
            'shift' => 'evening',
            'capacity' => 25,
        ]);
        $tempClass->delete();

        $this->actingAs($this->admin)->post('/admin/classes', [
            'department_id' => $this->department->id,
            'name' => 'IT Temp Class',
            'year' => 4,
            'semester' => 1,
            'shift' => 'evening',
            'capacity' => 25,
        ])->assertSessionHasNoErrors();
    }

    public function test_email_is_normalized_to_lowercase_preventing_case_duplicate_accounts(): void
    {
        // Register with mixed case and whitespace
        $res1 = $this->post('/register', [
            'name' => 'Mixed Case Student',
            'email' => '  NewUser@STIC.Edu.KH  ',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'student',
            'department_id' => $this->department->id,
            'class_id' => $this->classA->id,
        ]);
        $res1->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'newuser@stic.edu.kh',
        ]);

        // Logout and attempt second registration with different casing
        $this->post('/logout');

        $res2 = $this->post('/register', [
            'name' => 'Duplicate Case Student',
            'email' => 'NEWUSER@stic.edu.kh',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'student',
            'department_id' => $this->department->id,
            'class_id' => $this->classB->id,
        ]);
        $res2->assertSessionHasErrors('email');

        // Login with uppercase email succeeds
        $loginRes = $this->post('/login', [
            'email' => 'NEWUSER@STIC.EDU.KH',
            'password' => 'Password123',
        ]);
        $loginRes->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_room_name_uniqueness_is_consistent_across_create_and_update_with_soft_deletes(): void
    {
        $oldRoom = Room::create([
            'name' => 'Workshop B1',
            'room_type' => 'workshop',
        ]);
        $oldRoom->delete();

        // Creating a room with a soft-deleted room's name succeeds (matches updateRoom behavior)
        $this->actingAs($this->admin)->post('/admin/rooms', [
            'name' => 'Workshop B1',
            'room_type' => 'workshop',
            'capacity' => 30,
        ])->assertSessionHasNoErrors();

        // Creating a case-insensitive duplicate of an active room fails
        $this->actingAs($this->admin)->post('/admin/rooms', [
            'name' => 'workshop b1',
            'room_type' => 'workshop',
            'capacity' => 30,
        ])->assertSessionHasErrors('name');
    }

    public function test_academic_term_database_unique_constraints_enforced_on_sqlite(): void
    {
        // Duplicate (academic_year, semester) rejected at DB layer
        $threwDuplicate = false;
        try {
            DB::table('academic_terms')->insert([
                'academic_year' => '2026-2027',
                'semester' => 1,
                'name' => 'Duplicate Term',
                'is_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (QueryException) {
            $threwDuplicate = true;
        }
        $this->assertTrue($threwDuplicate, 'Expected DB unique index to block duplicate academic_year + semester.');

        // Second active term rejected at DB layer
        $threwDoubleActive = false;
        try {
            DB::table('academic_terms')->insert([
                'academic_year' => '2026-2027',
                'semester' => 2,
                'name' => 'Second Active Term',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (QueryException) {
            $threwDoubleActive = true;
        }
        $this->assertTrue($threwDoubleActive, 'Expected DB partial unique index to block two active academic terms.');
    }

    public function test_class_capacity_enforced_on_register_transfer_and_bulk_promote(): void
    {
        // classA has capacity 2 and already has 1 student ($this->student).
        // Add 2nd student -> classA is now full (2/2).
        $student2 = User::forceCreate([
            'name' => 'Student Two',
            'email' => 'student.two@stic.edu.kh',
            'password' => bcrypt('Password123'),
            'role' => 'student',
            'status' => 'active',
            'department_id' => $this->department->id,
            'class_id' => $this->classA->id,
        ]);

        // 1. Registering a 3rd student into full classA is blocked
        $regRes = $this->post('/register', [
            'name' => 'Student Three',
            'email' => 'student.three@stic.edu.kh',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'student',
            'department_id' => $this->department->id,
            'class_id' => $this->classA->id,
        ]);
        $regRes->assertSessionHasErrors('class_id');

        // 2. Transferring a student from classB into full classA is blocked
        $studentB = User::forceCreate([
            'name' => 'Student B1',
            'email' => 'student.b1@stic.edu.kh',
            'password' => bcrypt('Password123'),
            'role' => 'student',
            'status' => 'active',
            'department_id' => $this->department->id,
            'class_id' => $this->classB->id,
        ]);

        $transferRes = $this->actingAs($this->admin)->patch(route('admin.students.transfer-class', $studentB), [
            'class_id' => $this->classA->id,
        ]);
        $transferRes->assertSessionHas('error');
        $this->assertEquals($this->classB->id, $studentB->fresh()->class_id);

        // 3. Bulk promoting 2 students from classA into classB (capacity 2, already has 1 student -> only 1 seat left) is blocked
        $promoteRes = $this->actingAs($this->admin)->post(route('admin.students.bulk-class-action'), [
            'class_id' => $this->classA->id,
            'action' => 'promote',
            'target_class_id' => $this->classB->id,
        ]);
        $promoteRes->assertSessionHas('error');
        $this->assertEquals($this->classA->id, $this->student->fresh()->class_id);
        $this->assertEquals($this->classA->id, $student2->fresh()->class_id);
    }

    public function test_soft_deleted_schedule_preserves_history_and_frees_time_slot(): void
    {
        $schedule = Schedule::create([
            'academic_term_id' => $this->term->id,
            'class_id' => $this->classA->id,
            'teacher_id' => $this->activeTeacher->id,
            'room_id' => $this->room->id,
            'room' => $this->room->name,
            'subject' => 'Old Subject',
            'day_of_week' => 'wednesday',
            'shift' => 'morning',
            'start_time' => '08:00',
            'end_time' => '10:00',
        ]);

        $this->actingAs($this->admin)->delete("/admin/schedules/{$schedule->id}")
            ->assertSessionHas('success');

        $this->assertSoftDeleted('schedules', ['id' => $schedule->id]);

        // Re-booking the exact same slot now succeeds
        $this->actingAs($this->admin)->post('/admin/schedules', [
            'academic_term_id' => $this->term->id,
            'class_id' => $this->classA->id,
            'teacher_id' => $this->activeTeacher->id,
            'room_id' => $this->room->id,
            'subject' => 'New Subject',
            'day_of_week' => 'wednesday',
            'shift' => 'morning',
            'start_time' => '08:00',
            'end_time' => '10:00',
        ])->assertSessionHas('success');
    }
}
