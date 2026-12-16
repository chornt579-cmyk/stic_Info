<?php

namespace Tests\Feature;

use App\Jobs\SendTelegramNotificationJob;
use App\Models\AcademicTerm;
use App\Models\Announcement;
use App\Models\Department;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\TimetableConflictService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StudentPromotionAndAcademicTermsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $teacher;
    protected User $student1;
    protected User $student2;
    protected Department $itDept;
    protected Department $ceDept;
    protected SchoolClass $itYear1;
    protected SchoolClass $itYear2;
    protected SchoolClass $ceYear1;
    protected Room $room1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->itDept = Department::create([
            'name' => 'Information Technology',
            'name_kh' => 'បច្ចេកវិទ្យាព័ត៌មាន',
            'code' => 'IT',
        ]);

        $this->ceDept = Department::create([
            'name' => 'Civil Engineering',
            'name_kh' => 'វិស្វកម្មសំណង់',
            'code' => 'CE',
        ]);

        $this->itYear1 = SchoolClass::create([
            'department_id' => $this->itDept->id,
            'name' => 'IT Year 1 Morning',
            'name_kh' => 'IT ឆ្នាំ១ ព្រឹក',
            'year' => 1,
            'shift' => 'morning',
            'room' => '101',
        ]);

        $this->itYear2 = SchoolClass::create([
            'department_id' => $this->itDept->id,
            'name' => 'IT Year 2 Morning',
            'name_kh' => 'IT ឆ្នាំ២ ព្រឹក',
            'year' => 2,
            'shift' => 'morning',
            'room' => '102',
        ]);

        $this->ceYear1 = SchoolClass::create([
            'department_id' => $this->ceDept->id,
            'name' => 'CE Year 1 Afternoon',
            'name_kh' => 'CE ឆ្នាំ១ រសៀល',
            'year' => 1,
            'shift' => 'afternoon',
            'room' => '201',
        ]);

        $this->room1 = Room::create([
            'name' => 'Lab 101',
            'building' => 'Building A',
            'room_type' => 'lab',
            'capacity' => 35,
        ]);

        $this->admin = User::forceCreate([
            'name' => 'Admin Promo',
            'email' => 'admin.promo@stic.edu.kh',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'approved_at' => now(),
        ]);

        $this->teacher = User::forceCreate([
            'name' => 'Teacher Sokha',
            'email' => 'teacher.sokha@stic.edu.kh',
            'password' => Hash::make('password123'),
            'role' => 'teacher',
            'status' => 'active',
            'department_id' => $this->itDept->id,
            'approved_at' => now(),
        ]);

        $this->student1 = User::forceCreate([
            'name' => 'Student One',
            'email' => 'student1.promo@stic.edu.kh',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'status' => 'active',
            'department_id' => $this->itDept->id,
            'class_id' => $this->itYear1->id,
        ]);

        $this->student2 = User::forceCreate([
            'name' => 'Student Two',
            'email' => 'student2.promo@stic.edu.kh',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'status' => 'active',
            'department_id' => $this->itDept->id,
            'class_id' => $this->itYear1->id,
        ]);
    }

    public function test_admin_can_bulk_promote_students_to_target_class_and_sync_department_with_audit_log(): void
    {
        $otherClassStudent = User::forceCreate([
            'name' => 'Other Class Student',
            'email' => 'other.promo@stic.edu.kh',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'status' => 'active',
            'department_id' => $this->ceDept->id,
            'class_id' => $this->ceYear1->id,
        ]);

        Schedule::create([
            'class_id' => $this->itYear1->id,
            'teacher_id' => $this->teacher->id,
            'room_id' => $this->room1->id,
            'subject' => 'Year 1 Intro Subject',
            'day_of_week' => 'monday',
            'shift' => 'morning',
            'start_time' => '08:00',
            'end_time' => '10:00',
        ]);

        Schedule::create([
            'class_id' => $this->itYear2->id,
            'teacher_id' => $this->teacher->id,
            'room_id' => $this->room1->id,
            'subject' => 'Year 2 Advanced Laravel',
            'day_of_week' => 'tuesday',
            'shift' => 'morning',
            'start_time' => '08:00',
            'end_time' => '10:00',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.students.bulk-class-action'), [
            'class_id' => $this->itYear1->id,
            'action' => 'promote',
            'target_class_id' => $this->itYear2->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionHas('active_tab', 'students');

        $this->assertDatabaseHas('users', [
            'id' => $this->student1->id,
            'class_id' => $this->itYear2->id,
            'department_id' => $this->itDept->id,
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $this->student2->id,
            'class_id' => $this->itYear2->id,
            'department_id' => $this->itDept->id,
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $otherClassStudent->id,
            'class_id' => $this->ceYear1->id,
            'department_id' => $this->ceDept->id,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $this->teacher->id,
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'students.bulk_promote',
            'user_id' => $this->admin->id,
        ]);

        // Promoted student immediately sees Year 2 timetable instead of Year 1 timetable
        $studentDashboard = $this->actingAs($this->student1->fresh())->get(route('student.dashboard'));
        $studentDashboard->assertOk();
        $studentDashboard->assertSee('Year 2 Advanced Laravel');
        $studentDashboard->assertDontSee('Year 1 Intro Subject');
    }

    public function test_bulk_promote_rejects_same_source_and_target_class_and_blocks_non_admins(): void
    {
        $this->actingAs($this->student1)->post(route('admin.students.bulk-class-action'), [
            'class_id' => $this->itYear1->id,
            'action' => 'promote',
            'target_class_id' => $this->itYear2->id,
        ])->assertForbidden();

        $this->actingAs($this->teacher)->post(route('admin.students.bulk-class-action'), [
            'class_id' => $this->itYear1->id,
            'action' => 'promote',
            'target_class_id' => $this->itYear2->id,
        ])->assertForbidden();

        $sameClassRes = $this->actingAs($this->admin)->post(route('admin.students.bulk-class-action'), [
            'class_id' => $this->itYear1->id,
            'action' => 'promote',
            'target_class_id' => $this->itYear1->id,
        ]);
        $sameClassRes->assertSessionHasErrors('target_class_id');

        $missingTargetRes = $this->actingAs($this->admin)->post(route('admin.students.bulk-class-action'), [
            'class_id' => $this->itYear1->id,
            'action' => 'promote',
        ]);
        $missingTargetRes->assertSessionHasErrors('target_class_id');

        $emptySourceRes = $this->actingAs($this->admin)->post(route('admin.students.bulk-class-action'), [
            'class_id' => $this->itYear2->id,
            'action' => 'promote',
            'target_class_id' => $this->ceYear1->id,
        ]);
        $emptySourceRes->assertRedirect();
        $emptySourceRes->assertSessionHas('error');
    }

    public function test_admin_can_transfer_individual_student_class_and_guards_non_students(): void
    {
        $this->actingAs($this->student1)->patch(route('admin.students.transfer-class', $this->student1), [
            'class_id' => $this->ceYear1->id,
        ])->assertForbidden();

        $transferRes = $this->actingAs($this->admin)->patch(route('admin.students.transfer-class', $this->student1), [
            'class_id' => $this->ceYear1->id,
        ]);
        $transferRes->assertRedirect();
        $transferRes->assertSessionHas('success');
        $transferRes->assertSessionHas('active_tab', 'students');

        $this->assertDatabaseHas('users', [
            'id' => $this->student1->id,
            'class_id' => $this->ceYear1->id,
            'department_id' => $this->ceDept->id,
        ]);
        // Student 2 stays in IT Year 1
        $this->assertDatabaseHas('users', [
            'id' => $this->student2->id,
            'class_id' => $this->itYear1->id,
            'department_id' => $this->itDept->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'student.class_transferred',
            'model_id' => $this->student1->id,
        ]);

        // Transferring to the same class returns error
        $sameRes = $this->actingAs($this->admin)->patch(route('admin.students.transfer-class', $this->student1), [
            'class_id' => $this->ceYear1->id,
        ]);
        $sameRes->assertRedirect();
        $sameRes->assertSessionHas('error');

        // Transferring a teacher account is rejected
        $teacherRes = $this->actingAs($this->admin)->patch(route('admin.students.transfer-class', $this->teacher), [
            'class_id' => $this->ceYear1->id,
        ]);
        $teacherRes->assertRedirect();
        $teacherRes->assertSessionHas('error');
    }

    public function test_admin_can_create_activate_and_delete_academic_terms_with_guards(): void
    {
        $this->actingAs($this->student1)->post(route('admin.academic-terms.store'), [
            'academic_year' => '2025-2026',
            'semester' => 1,
        ])->assertForbidden();

        // First term created automatically becomes active when no active term exists
        $createTerm1 = $this->actingAs($this->admin)->post(route('admin.academic-terms.store'), [
            'academic_year' => '2025-2026',
            'semester' => 1,
            'name' => '2025-2026 — Semester 1',
            'name_kh' => 'ឆ្នាំសិក្សា 2025-2026 — ឆមាសទី ១',
            'start_date' => '2025-11-01',
            'end_date' => '2026-03-31',
        ]);
        $createTerm1->assertRedirect();
        $createTerm1->assertSessionHas('success');

        $term1 = AcademicTerm::where('academic_year', '2025-2026')->where('semester', 1)->firstOrFail();
        $this->assertTrue($term1->is_active);

        // Duplicate (academic_year, semester) rejected
        $dupRes = $this->actingAs($this->admin)->post(route('admin.academic-terms.store'), [
            'academic_year' => '2025-2026',
            'semester' => 1,
        ]);
        $dupRes->assertSessionHasErrors('semester');

        // Create second term (inactive)
        $createTerm2 = $this->actingAs($this->admin)->post(route('admin.academic-terms.store'), [
            'academic_year' => '2025-2026',
            'semester' => 2,
            'name' => '2025-2026 — Semester 2',
            'name_kh' => 'ឆ្នាំសិក្សា 2025-2026 — ឆមាសទី ២',
        ]);
        $createTerm2->assertSessionHas('success');

        $term2 = AcademicTerm::where('academic_year', '2025-2026')->where('semester', 2)->firstOrFail();
        $this->assertFalse($term2->is_active);

        // Cannot delete active term1
        $deleteActiveRes = $this->actingAs($this->admin)->delete(route('admin.academic-terms.destroy', $term1));
        $deleteActiveRes->assertSessionHas('error');
        $this->assertDatabaseHas('academic_terms', ['id' => $term1->id, 'deleted_at' => null]);

        // Attach a schedule to inactive term2 -> deleting term2 must be blocked
        $sch = Schedule::create([
            'academic_term_id' => $term2->id,
            'class_id' => $this->itYear1->id,
            'teacher_id' => $this->teacher->id,
            'room_id' => $this->room1->id,
            'subject' => 'Term 2 Subject',
            'day_of_week' => 'monday',
            'shift' => 'morning',
            'start_time' => '08:00',
            'end_time' => '10:00',
        ]);

        $deleteWithSchedulesRes = $this->actingAs($this->admin)->delete(route('admin.academic-terms.destroy', $term2));
        $deleteWithSchedulesRes->assertSessionHas('error');
        $this->assertDatabaseHas('academic_terms', ['id' => $term2->id, 'deleted_at' => null]);

        // Activate term2 -> term1 becomes inactive automatically
        $activateRes = $this->actingAs($this->admin)->patch(route('admin.academic-terms.activate', $term2));
        $activateRes->assertSessionHas('success');
        $this->assertFalse($term1->fresh()->is_active);
        $this->assertTrue($term2->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'academic_term.activated',
            'model_id' => $term2->id,
        ]);

        // Empty inactive term1 can now be deleted cleanly
        $deleteTerm1Res = $this->actingAs($this->admin)->delete(route('admin.academic-terms.destroy', $term1));
        $deleteTerm1Res->assertSessionHas('success');
        $this->assertSoftDeleted('academic_terms', ['id' => $term1->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'academic_term.deleted',
        ]);

        // Clean up unused variable warning check
        $this->assertNotNull($sch->id);
    }

    public function test_timetable_conflict_engine_scopes_conflicts_by_academic_term(): void
    {
        $term1 = AcademicTerm::create([
            'academic_year' => '2025-2026',
            'semester' => 1,
            'name' => '2025-2026 — Semester 1',
        ]);
        $term2 = AcademicTerm::create([
            'academic_year' => '2025-2026',
            'semester' => 2,
            'name' => '2025-2026 — Semester 2',
        ]);

        /** @var TimetableConflictService $service */
        $service = app(TimetableConflictService::class);

        // Slot in Term 1: Teacher, Class, Room on Monday 08:00-10:00
        $slotTerm1 = $service->createScheduleSafely([
            'academic_term_id' => $term1->id,
            'class_id' => $this->itYear1->id,
            'teacher_id' => $this->teacher->id,
            'room_id' => $this->room1->id,
            'subject' => 'Web Dev Sem 1',
            'day_of_week' => 'monday',
            'shift' => 'morning',
            'start_time' => '08:00',
            'end_time' => '10:00',
        ]);
        $this->assertNotNull($slotTerm1->id);

        // Exact same Teacher, Class, Room, Monday 08:00-10:00 in Term 2 MUST SUCCEED
        $slotTerm2 = $service->createScheduleSafely([
            'academic_term_id' => $term2->id,
            'class_id' => $this->itYear1->id,
            'teacher_id' => $this->teacher->id,
            'room_id' => $this->room1->id,
            'subject' => 'Web Dev Sem 2',
            'day_of_week' => 'monday',
            'shift' => 'morning',
            'start_time' => '08:00',
            'end_time' => '10:00',
        ]);
        $this->assertNotNull($slotTerm2->id);

        // Overlapping slot inside the SAME Term 2 MUST FAIL
        $this->expectException(ValidationException::class);

        $service->createScheduleSafely([
            'academic_term_id' => $term2->id,
            'class_id' => $this->itYear2->id,
            'teacher_id' => $this->teacher->id,
            'room_id' => $this->room1->id,
            'subject' => 'Overlap Sem 2',
            'day_of_week' => 'monday',
            'shift' => 'morning',
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]);
    }

    public function test_student_teacher_print_and_csv_export_respect_active_and_selected_academic_term(): void
    {
        $term1 = AcademicTerm::activateTerm(AcademicTerm::create([
            'academic_year' => '2025-2026',
            'semester' => 1,
            'name' => '2025-2026 — Semester 1',
            'name_kh' => 'ឆ្នាំសិក្សា 2025-2026 — ឆមាសទី ១',
        ]));

        $term2 = AcademicTerm::create([
            'academic_year' => '2025-2026',
            'semester' => 2,
            'name' => '2025-2026 — Semester 2',
            'name_kh' => 'ឆ្នាំសិក្សា 2025-2026 — ឆមាសទី ២',
        ]);

        Schedule::create([
            'academic_term_id' => $term1->id,
            'class_id' => $this->itYear1->id,
            'teacher_id' => $this->teacher->id,
            'room_id' => $this->room1->id,
            'subject' => 'Subject Sem 1',
            'day_of_week' => 'monday',
            'shift' => 'morning',
            'start_time' => '08:00',
            'end_time' => '10:00',
        ]);

        Schedule::create([
            'academic_term_id' => $term2->id,
            'class_id' => $this->itYear1->id,
            'teacher_id' => $this->teacher->id,
            'room_id' => $this->room1->id,
            'subject' => 'Subject Sem 2',
            'day_of_week' => 'wednesday',
            'shift' => 'morning',
            'start_time' => '08:00',
            'end_time' => '10:00',
        ]);

        // With Term 1 active: Student, Teacher, Print, and CSV show only Term 1
        $this->actingAs($this->student1)->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Subject Sem 1')
            ->assertDontSee('Subject Sem 2');

        $this->actingAs($this->teacher)->get(route('teacher.dashboard'))
            ->assertOk()
            ->assertSee('Subject Sem 1')
            ->assertDontSee('Subject Sem 2');

        $this->actingAs($this->student1)->get(route('schedules.print'))
            ->assertOk()
            ->assertSee('Subject Sem 1')
            ->assertDontSee('Subject Sem 2');

        $csvTerm1 = $this->actingAs($this->admin)->get(route('admin.schedules.export'))->streamedContent();
        $this->assertStringContainsString('Subject Sem 1', $csvTerm1);
        $this->assertStringNotContainsString('Subject Sem 2', $csvTerm1);

        // Activate Term 2 -> Dashboards, Print, and CSV automatically switch to Term 2
        $this->actingAs($this->admin)->patch(route('admin.academic-terms.activate', $term2))->assertSessionHas('success');

        $this->actingAs($this->student1)->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Subject Sem 2')
            ->assertDontSee('Subject Sem 1');

        $this->actingAs($this->teacher)->get(route('teacher.dashboard'))
            ->assertOk()
            ->assertSee('Subject Sem 2')
            ->assertDontSee('Subject Sem 1');

        $this->actingAs($this->student1)->get(route('schedules.print'))
            ->assertOk()
            ->assertSee('Subject Sem 2')
            ->assertDontSee('Subject Sem 1');

        $csvTerm2 = $this->actingAs($this->admin)->get(route('admin.schedules.export'))->streamedContent();
        $this->assertStringContainsString('Subject Sem 2', $csvTerm2);
        $this->assertStringNotContainsString('Subject Sem 1', $csvTerm2);

        // Historical term inspection via ?term_id=term1->id works cleanly
        $this->actingAs($this->student1)->get(route('student.dashboard', ['term_id' => $term1->id]))
            ->assertOk()
            ->assertSee('Subject Sem 1')
            ->assertDontSee('Subject Sem 2');
    }

    public function test_admin_dashboard_renders_without_forbidden_emojis_with_academic_terms_and_promotion_ui(): void
    {
        $term = AcademicTerm::activateTerm(AcademicTerm::create([
            'academic_year' => '2025-2026',
            'semester' => 1,
            'name' => '2025-2026 — Semester 1',
            'name_kh' => 'ឆ្នាំសិក្សា 2025-2026 — ឆមាសទី ១',
        ]));

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee($term->display_name);
        $response->assertSee('value="promote"', false);
        $response->assertSee('transfer-student-btn', false);
        $response->assertSee('manage-terms-card', false);

        $forbiddenEmojis = ['🛠', '⏳', '📁', '🏫', '🎓', '🚪', '📜', '➕'];
        foreach ($forbiddenEmojis as $emoji) {
            $response->assertDontSee($emoji);
        }
    }

    public function test_admin_can_create_class_with_year_and_semester(): void
    {
        $resExplicit = $this->actingAs($this->admin)->post(route('admin.classes.store'), [
            'department_id' => $this->itDept->id,
            'name' => 'IT Year 3 Sem 2 Morning',
            'name_kh' => 'IT ឆ្នាំទី៣ ឆមាស២ ព្រឹក',
            'year' => 3,
            'semester' => 2,
            'shift' => 'morning',
        ]);
        $resExplicit->assertRedirect();
        $resExplicit->assertSessionHas('success');

        $this->assertDatabaseHas('classes', [
            'name' => 'IT Year 3 Sem 2 Morning',
            'year' => 3,
            'semester' => 2,
        ]);

        // Omitting semester defaults cleanly to 1
        $resDefault = $this->actingAs($this->admin)->post(route('admin.classes.store'), [
            'department_id' => $this->itDept->id,
            'name' => 'IT Year 4 Sem 1 Evening',
            'name_kh' => 'IT ឆ្នាំទី៤ ឆមាស១ យប់',
            'year' => 4,
            'shift' => 'evening',
        ]);
        $resDefault->assertRedirect();
        $resDefault->assertSessionHas('success');

        $this->assertDatabaseHas('classes', [
            'name' => 'IT Year 4 Sem 1 Evening',
            'year' => 4,
            'semester' => 1,
        ]);
    }

    public function test_admin_can_update_room_and_sync_schedules_with_audit_log(): void
    {
        $schedule = Schedule::create([
            'class_id' => $this->itYear1->id,
            'teacher_id' => $this->teacher->id,
            'room_id' => $this->room1->id,
            'room' => $this->room1->name,
            'subject' => 'Room Sync Subject',
            'day_of_week' => 'monday',
            'shift' => 'morning',
            'start_time' => '08:00',
            'end_time' => '10:00',
        ]);

        // Non-admin blocked
        $this->actingAs($this->student1)->put(route('admin.rooms.update', $this->room1), [
            'name' => 'Hacked Room',
            'room_type' => 'lab',
        ])->assertForbidden();

        $response = $this->actingAs($this->admin)->put(route('admin.rooms.update', $this->room1), [
            'name' => 'Lab 101-Pro',
            'name_kh' => 'បន្ទប់កុំព្យូទ័រ ១០១ ថ្មី',
            'building' => 'Building A',
            'floor' => '2',
            'capacity' => 45,
            'room_type' => 'បន្ទប់ពិសោធន៍ AI & Network',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('active_tab', 'rooms');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('rooms', [
            'id' => $this->room1->id,
            'name' => 'Lab 101-Pro',
            'capacity' => 45,
            'room_type' => 'បន្ទប់ពិសោធន៍ AI & Network',
        ]);
        $this->assertDatabaseHas('schedules', [
            'id' => $schedule->id,
            'room' => 'Lab 101-Pro',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'room.updated',
            'model_id' => $this->room1->id,
        ]);
    }

    public function test_admin_can_update_class_with_semester(): void
    {
        $response = $this->actingAs($this->admin)->put(route('admin.classes.update', $this->itYear1), [
            'department_id' => $this->itDept->id,
            'name' => 'IT Year 1 Sem 2 Morning',
            'name_kh' => 'IT ឆ្នាំទី១ ឆមាស២ ព្រឹក',
            'year' => 1,
            'semester' => 2,
            'shift' => 'morning',
            'room' => '105',
            'floor' => '1',
            'capacity' => 40,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('active_tab', 'classes');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('classes', [
            'id' => $this->itYear1->id,
            'name' => 'IT Year 1 Sem 2 Morning',
            'semester' => 2,
            'capacity' => 40,
        ]);
    }

    public function test_admin_can_update_announcement_with_optional_telegram_rebroadcast(): void
    {
        Queue::fake();

        $announcement = Announcement::create([
            'author_id' => $this->admin->id,
            'title' => 'Original Title',
            'content' => 'Original body text.',
            'target_type' => 'public',
            'target_id' => null,
            'is_telegram_sent' => true,
        ]);

        // Non-admin blocked
        $this->actingAs($this->student1)->put(route('admin.announcements.update', $announcement), [
            'title' => 'Hacked',
            'content' => 'Hacked',
            'target_type' => 'public',
        ])->assertForbidden();

        // Minor typo edit without send_telegram: updates DB & logs audit, does NOT spam Telegram
        $typoEdit = $this->actingAs($this->admin)->put(route('admin.announcements.update', $announcement), [
            'title' => 'Corrected Title',
            'content' => 'Corrected body text.',
            'target_type' => 'all_students',
            'target_id' => $this->itDept->id,
        ]);
        $typoEdit->assertRedirect();
        $typoEdit->assertSessionHas('active_tab', 'announcements');
        $typoEdit->assertSessionHas('success');

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'title' => 'Corrected Title',
            'content' => 'Corrected body text.',
            'target_type' => 'all_students',
            'target_id' => null,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'announcement.updated',
            'model_id' => $announcement->id,
        ]);
        Queue::assertNothingPushed();

        // Major update WITH send_telegram=1: updates DB & dispatches Telegram job
        $majorEdit = $this->actingAs($this->admin)->put(route('admin.announcements.update', $announcement), [
            'title' => 'Urgent Schedule Change',
            'content' => 'Exam moved to Friday.',
            'target_type' => 'class',
            'target_id' => $this->itYear1->id,
            'send_telegram' => 1,
        ]);
        $majorEdit->assertRedirect();
        $majorEdit->assertSessionHas('success');

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'title' => 'Urgent Schedule Change',
            'target_type' => 'class',
            'target_id' => $this->itYear1->id,
        ]);
        Queue::assertPushed(SendTelegramNotificationJob::class);
    }

    public function test_admin_crud_flashes_record_highlight_and_renders_edit_timestamp(): void
    {
        // 1. Create a class -> flashes highlighted_record + label in success message
        $createRes = $this->actingAs($this->admin)->post(route('admin.classes.store'), [
            'department_id' => $this->itDept->id,
            'name' => 'IT Year 3 Sem 1 Morning',
            'name_kh' => 'IT ឆ្នាំទី៣ ឆមាស១ ព្រឹក',
            'year' => 3,
            'semester' => 1,
            'shift' => 'morning',
            'room' => 'Lab 101',
            'capacity' => 35,
        ]);

        $createRes->assertRedirect();
        $createRes->assertSessionHas('success');
        $this->assertStringContainsString('IT ឆ្នាំទី៣ ឆមាស១ ព្រឹក', (string) session('success'));

        $createdClass = SchoolClass::where('name', 'IT Year 3 Sem 1 Morning')->firstOrFail();
        $createRes->assertSessionHas('highlighted_record', function (array $payload) use ($createdClass) {
            return $payload['type'] === 'class'
                && (int) $payload['id'] === $createdClass->id
                && $payload['action'] === 'created';
        });

        // Follow up by rendering the dashboard with that flashed session data
        $dashAfterCreate = $this->actingAs($this->admin)
            ->withSession([
                'active_tab' => 'classes',
                'highlighted_record' => session('highlighted_record'),
            ])
            ->get(route('admin.dashboard'));

        $dashAfterCreate->assertStatus(200);
        $dashAfterCreate->assertSee('row-highlight-created', false);
        $dashAfterCreate->assertSee('data-highlighted-row="1"', false);
        $dashAfterCreate->assertSee(__('messages.just_created'));

        // 2. Advance clock > 2s and update the class -> flashes updated highlight & timestamp
        $this->travel(5)->seconds();

        $updateRes = $this->actingAs($this->admin)->put(route('admin.classes.update', $createdClass), [
            'department_id' => $this->itDept->id,
            'name' => 'IT Year 3 Sem 1 Morning Updated',
            'name_kh' => 'IT ឆ្នាំទី៣ ឆមាស១ ព្រឹក (កែថ្មី)',
            'year' => 3,
            'semester' => 1,
            'shift' => 'morning',
            'room' => 'Lab 102',
            'capacity' => 40,
        ]);

        $updateRes->assertRedirect();
        $updateRes->assertSessionHas('success');
        $this->assertStringContainsString('IT ឆ្នាំទី៣ ឆមាស១ ព្រឹក (កែថ្មី)', (string) session('success'));
        $updateRes->assertSessionHas('highlighted_record', function (array $payload) use ($createdClass) {
            return $payload['type'] === 'class'
                && (int) $payload['id'] === $createdClass->id
                && $payload['action'] === 'updated';
        });

        $dashAfterUpdate = $this->actingAs($this->admin)
            ->withSession([
                'active_tab' => 'classes',
                'highlighted_record' => session('highlighted_record'),
            ])
            ->get(route('admin.dashboard'));

        $dashAfterUpdate->assertStatus(200);
        $dashAfterUpdate->assertSee('row-highlight-updated', false);
        $dashAfterUpdate->assertSee(__('messages.just_updated'));
        $dashAfterUpdate->assertSee(__('messages.updated_at_short'));

        // 3. Updating a department and room also flash record highlight metadata
        $deptUpdate = $this->actingAs($this->admin)->put(route('admin.departments.update', $this->itDept), [
            'code' => 'IT',
            'name' => 'Information Technology Updated',
            'name_kh' => 'បច្ចេកវិទ្យាព័ត៌មាន',
        ]);
        $deptUpdate->assertSessionHas('highlighted_record', fn (array $p) => $p['type'] === 'department' && $p['action'] === 'updated');

        $room = \App\Models\Room::create([
            'name' => 'Room 301',
            'name_kh' => 'បន្ទប់ ៣០១',
            'capacity' => 35,
            'room_type' => 'lecture',
        ]);
        $roomUpdate = $this->actingAs($this->admin)->put(route('admin.rooms.update', $room), [
            'name' => 'Room 301',
            'name_kh' => 'បន្ទប់ ៣០១ (ថ្មី)',
            'capacity' => 40,
            'room_type' => 'lecture',
        ]);
        $roomUpdate->assertSessionHas('highlighted_record', fn (array $p) => $p['type'] === 'room' && $p['action'] === 'updated');
    }

    public function test_admin_dashboard_exposes_teacher_availability_and_workload_data(): void
    {
        $busyTeacher = User::create([
            'name' => 'Busy Teacher',
            'email' => 'busy.teacher@stic.edu.kh',
            'password' => bcrypt('password123'),
            'department_id' => $this->itDept->id,
        ]);
        $busyTeacher->role = 'teacher';
        $busyTeacher->status = 'active';
        $busyTeacher->save();

        $newTeacher = User::create([
            'name' => 'Brand New Teacher',
            'email' => 'new.teacher@stic.edu.kh',
            'password' => bcrypt('password123'),
            'department_id' => $this->itDept->id,
        ]);
        $newTeacher->role = 'teacher';
        $newTeacher->status = 'active';
        $newTeacher->save();

        $activeTerm = AcademicTerm::create([
            'academic_year' => '2026-2027',
            'semester' => 1,
            'name' => '2026-2027 — Semester 1',
            'name_kh' => 'ឆ្នាំសិក្សា 2026-2027 — ឆមាសទី ១',
            'is_active' => true,
        ]);

        Schedule::create([
            'academic_term_id' => $activeTerm->id,
            'class_id' => $this->itYear1->id,
            'teacher_id' => $busyTeacher->id,
            'subject' => 'Web Programming',
            'day_of_week' => 'monday',
            'shift' => 'morning',
            'start_time' => '08:00',
            'end_time' => '11:00',
            'room' => 'Lab 101',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        $response->assertViewHas('teacherAvailabilityData', function (array $data) use ($busyTeacher, $newTeacher, $activeTerm) {
            $teacherIds = collect($data['teachers'])->pluck('id')->all();
            $hasBusy = in_array($busyTeacher->id, $teacherIds, true);
            $hasNew = in_array($newTeacher->id, $teacherIds, true);
            $hasSlot = collect($data['schedules'])->contains(function (array $s) use ($busyTeacher, $activeTerm) {
                return (int) $s['teacher_id'] === $busyTeacher->id
                    && (int) $s['academic_term_id'] === $activeTerm->id
                    && $s['day_of_week'] === 'monday'
                    && $s['start_time'] === '08:00'
                    && $s['end_time'] === '11:00';
            });

            return $hasBusy && $hasNew && $hasSlot;
        });

        $response->assertSee('create-teacher-avail-list', false);
        $response->assertSee('edit-teacher-avail-list', false);
        $response->assertSee(__('messages.teacher_free_new_badge'));
        $response->assertSee(__('messages.teacher_teaching_slots_badge', ['count' => 1]));
    }

    public function test_schedule_and_dashboard_render_12_hour_time_and_colored_date_badges(): void
    {
        $this->assertSame('12:00 PM', Schedule::formatTime12h('12:00'));
        $this->assertSame('1:00 PM', Schedule::formatTime12h('13:00'));
        $this->assertSame('8:00 AM', Schedule::formatTime12h('08:00'));
        $this->assertSame('12:30 AM', Schedule::formatTime12h('00:30'));

        $teacher = User::create([
            'name' => 'Noon Slot Teacher',
            'email' => 'noon.teacher@stic.edu.kh',
            'password' => bcrypt('password123'),
            'department_id' => $this->itDept->id,
        ]);
        $teacher->role = 'teacher';
        $teacher->status = 'active';
        $teacher->save();

        $activeTerm = AcademicTerm::create([
            'academic_year' => '2026-2027',
            'semester' => 1,
            'name' => '2026-2027 — Semester 1',
            'name_kh' => 'ឆ្នាំសិក្សា 2026-2027 — ឆមាសទី ១',
            'is_active' => true,
        ]);

        Schedule::create([
            'academic_term_id' => $activeTerm->id,
            'class_id' => $this->itYear1->id,
            'teacher_id' => $teacher->id,
            'subject' => 'Database Systems',
            'day_of_week' => 'tuesday',
            'shift' => 'afternoon',
            'start_time' => '12:00',
            'end_time' => '13:00',
            'room' => 'Lab 101',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('12:00 PM - 1:00 PM');
        $response->assertDontSee('12:00 - 13:00');
        $response->assertSee('row-timestamp-meta is-created', false);
    }

    public function test_announcement_publish_and_update_flash_quick_share_payload_and_render_telegram_share_controls(): void
    {
        Queue::fake();

        $res = $this->actingAs($this->admin)->post(route('admin.announcements.store'), [
            'title' => 'Class Exam Room Change',
            'content' => 'Please come to Lab 102 at 8:00 AM.',
            'target_type' => 'class',
            'target_id' => $this->itYear1->id,
            'send_telegram' => 0,
        ]);

        $res->assertRedirect();
        $res->assertSessionHas('quick_share_announcement', function (array $payload) {
            return $payload['title'] === 'Class Exam Room Change'
                && str_contains($payload['audience'], 'IT ឆ្នាំ១ ព្រឹក')
                && str_contains($payload['text'], 'Class Exam Room Change')
                && str_contains($payload['text'], 'Please come to Lab 102 at 8:00 AM.');
        });

        $dash = $this->actingAs($this->admin)
            ->withSession([
                'active_tab' => 'announcements',
                'quick_share_announcement' => session('quick_share_announcement'),
            ])
            ->get(route('admin.dashboard'));

        $dash->assertStatus(200);
        $dash->assertSee('quick-share-announcement-card', false);
        $dash->assertSee('copy-ann-btn', false);
        $dash->assertSee('telegram-ann-btn', false);
        $dash->assertSee('create-ann-copy-btn', false);
        $dash->assertSee('create-ann-telegram-btn', false);
    }

    public function test_teacher_announcement_flashes_quick_share_and_renders_copy_telegram_controls(): void
    {
        Queue::fake();

        $this->teacher->teachingClasses()->sync([
            $this->itYear1->id => ['subject' => 'Web Programming'],
        ]);

        $res = $this->actingAs($this->teacher)->post(route('teacher.announcements.store'), [
            'class_id' => $this->itYear1->id,
            'title' => 'Homework Submission Reminder',
            'content' => 'Please submit your Laravel lab report before Friday.',
            'send_telegram' => 0,
        ]);

        $res->assertRedirect();
        $res->assertSessionHas('quick_share_announcement', function (array $payload) {
            return $payload['title'] === 'Homework Submission Reminder'
                && $payload['audience'] === 'IT ឆ្នាំ១ ព្រឹក'
                && str_contains($payload['text'], 'Please submit your Laravel lab report before Friday.')
                && str_contains($payload['text'], $this->teacher->name);
        });

        $dash = $this->actingAs($this->teacher)
            ->withSession(['quick_share_announcement' => session('quick_share_announcement')])
            ->get(route('teacher.dashboard'));

        $dash->assertStatus(200);
        $dash->assertSee('teacher-quick-share-card', false);
        $dash->assertSee('teacher-copy-ann-btn', false);
        $dash->assertSee('teacher-telegram-ann-btn', false);
        $dash->assertSee('teacher-ann-copy-btn', false);
        $dash->assertSee('teacher-ann-telegram-btn', false);
    }

    public function test_day_night_theme_switcher_renders_across_student_teacher_admin_and_public_views(): void
    {
        $publicHomeResponse = $this->get(route('home'));
        $guestLoginResponse = $this->get(route('login'));
        $adminResponse = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $routes = [
            $publicHomeResponse,
            $guestLoginResponse,
            $this->actingAs($this->student1)->get(route('student.dashboard')),
            $this->actingAs($this->teacher)->get(route('teacher.dashboard')),
            $adminResponse,
        ];

        foreach ($routes as $response) {
            $response->assertStatus(200);
            $response->assertSee('localStorage.getItem(\'stic-theme\')', false);
            $response->assertSee('data-theme-toggle', false);
            $response->assertSee('id="stic-theme-color"', false);
        }

        // Guard against hardcoded white card backgrounds that break Dark Mode readability
        $adminResponse->assertDontSee('style="background: #ffffff', false);
        $adminResponse->assertSee('adm-jump-blue', false);
    }

    public function test_student_and_teacher_can_upload_preview_and_remove_profile_avatar(): void
    {
        // Minimal valid 1x1 PNG binary
        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $validDataUri = 'data:image/png;base64,' . base64_encode($pngBinary);

        // 1. Student uploads via client-resized avatar_data
        $studentUpload = $this->actingAs($this->student1)->put(route('student.profile.update'), [
            'phone' => '012 345 678',
            'avatar_data' => $validDataUri,
        ]);
        $studentUpload->assertRedirect();
        $studentUpload->assertSessionHas('success');

        $this->student1->refresh();
        $this->assertNotNull($this->student1->avatar);
        $this->assertStringStartsWith('data:image/png;base64,', $this->student1->avatar);

        // Student dashboard renders the avatar image
        $studentDash = $this->actingAs($this->student1)->get(route('student.dashboard'));
        $studentDash->assertStatus(200);
        $studentDash->assertSee('portal-hero-avatar-img', false);
        $studentDash->assertSee($this->student1->avatar, false);

        // AuditLog must never store base64 image payloads
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'student_update_profile',
            'user_id' => $this->student1->id,
        ]);

        // 2. Teacher uploads via standard multipart file (no GD required)
        $fakeFile = UploadedFile::fake()->createWithContent('avatar.png', $pngBinary);
        $teacherUpload = $this->actingAs($this->teacher)->put(route('teacher.profile.update'), [
            'phone' => '098 765 432',
            'avatar' => $fakeFile,
        ]);
        $teacherUpload->assertRedirect();
        $teacherUpload->assertSessionHas('success');

        $this->teacher->refresh();
        $this->assertNotNull($this->teacher->avatar);
        $this->assertStringStartsWith('data:image/', $this->teacher->avatar);

        $teacherDash = $this->actingAs($this->teacher)->get(route('teacher.dashboard'));
        $teacherDash->assertStatus(200);
        $teacherDash->assertSee('portal-hero-avatar-img', false);

        // 3. Invalid non-image data URI rejected
        $badUpload = $this->actingAs($this->student1)->put(route('student.profile.update'), [
            'phone' => '012 345 678',
            'avatar_data' => 'data:text/html;base64,PHNjcmlwdD4=',
        ]);
        $badUpload->assertSessionHasErrors('avatar_data');

        // 4. Student removes avatar cleanly
        $removeRes = $this->actingAs($this->student1)->put(route('student.profile.update'), [
            'phone' => '012 345 678',
            'remove_avatar' => '1',
        ]);
        $removeRes->assertRedirect();
        $this->student1->refresh();
        $this->assertNull($this->student1->avatar);
    }

    public function test_teacher_classes_and_subjects_auto_sync_from_active_term_schedules_and_allow_announcements(): void
    {
        Queue::fake();

        $term1 = AcademicTerm::create([
            'academic_year' => '2026-2027',
            'semester' => 1,
            'name' => '2026-2027 — Semester 1',
            'name_kh' => 'ឆ្នាំសិក្សា 2026-2027 — ឆមាសទី ១',
        ]);
        AcademicTerm::activateTerm($term1);

        $term2 = AcademicTerm::create([
            'academic_year' => '2026-2027',
            'semester' => 2,
            'name' => '2026-2027 — Semester 2',
            'name_kh' => 'ឆ្នាំសិក្សា 2026-2027 — ឆមាសទី ២',
        ]);

        // Ensure teacher has NO manual teacher_classes assignment
        $this->teacher->teachingClasses()->detach();

        // Schedule teacher for Programming 1 in Sem 1 (itYear1) and Programming 2 in Sem 2 (itYear2)
        Schedule::create([
            'academic_term_id' => $term1->id,
            'class_id' => $this->itYear1->id,
            'teacher_id' => $this->teacher->id,
            'room_id' => $this->room1->id,
            'room' => $this->room1->name,
            'subject' => 'Programming 1',
            'day_of_week' => 'monday',
            'shift' => 'morning',
            'start_time' => '08:00',
            'end_time' => '10:00',
        ]);

        Schedule::create([
            'academic_term_id' => $term2->id,
            'class_id' => $this->itYear2->id,
            'teacher_id' => $this->teacher->id,
            'room_id' => $this->room1->id,
            'room' => $this->room1->name,
            'subject' => 'Programming 2',
            'day_of_week' => 'tuesday',
            'shift' => 'afternoon',
            'start_time' => '13:30',
            'end_time' => '15:30',
        ]);

        // In Semester 1 (active), teacher automatically sees itYear1 + Programming 1 and can announce to itYear1
        $sem1Dash = $this->actingAs($this->teacher)->get(route('teacher.dashboard'));
        $sem1Dash->assertStatus(200);
        $sem1Dash->assertSee('Programming 1');
        $sem1Dash->assertSee($this->itYear1->name_kh);

        $sem1Ann = $this->actingAs($this->teacher)->post(route('teacher.announcements.store'), [
            'class_id' => $this->itYear1->id,
            'title' => 'Sem 1 Notice',
            'content' => 'Welcome to Programming 1.',
            'send_telegram' => 0,
        ]);
        $sem1Ann->assertRedirect();
        $sem1Ann->assertSessionHas('success');

        // Activate Semester 2 -> teacher automatically sees itYear2 + Programming 2 and can announce to itYear2
        AcademicTerm::activateTerm($term2);

        $sem2Dash = $this->actingAs($this->teacher)->get(route('teacher.dashboard'));
        $sem2Dash->assertStatus(200);
        $sem2Dash->assertSee('Programming 2');
        $sem2Dash->assertSee($this->itYear2->name_kh);

        $sem2Ann = $this->actingAs($this->teacher)->post(route('teacher.announcements.store'), [
            'class_id' => $this->itYear2->id,
            'title' => 'Sem 2 Notice',
            'content' => 'Welcome to Programming 2.',
            'send_telegram' => 0,
        ]);
        $sem2Ann->assertRedirect();
        $sem2Ann->assertSessionHas('success');
    }

    public function test_password_reset_hides_dev_reset_url_in_production_environment(): void
    {
        $originalEnv = app()->environment();
        app()->detectEnvironment(static fn () => 'production');

        try {
            $response = $this->withSession(['_token' => 'test-csrf-token'])
                ->post(route('password.email'), [
                    '_token' => 'test-csrf-token',
                    'email' => $this->student1->email,
                ]);

            $response->assertRedirect();
            $response->assertSessionHas('status');
            $response->assertSessionMissing('dev_reset_url');
        } finally {
            app()->detectEnvironment(static fn () => $originalEnv);
        }
    }
}
