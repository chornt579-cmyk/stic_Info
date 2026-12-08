<?php

namespace Tests\Feature;

use App\Jobs\SendTelegramNotificationJob;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class Phase6EnhancementsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $teacher;
    protected User $student;
    protected Department $department;
    protected SchoolClass $class1;
    protected SchoolClass $class2;
    protected Room $room1;
    protected Room $room2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->department = Department::create([
            'name' => 'Information Technology',
            'name_kh' => 'បច្ចេកវិទ្យាព័ត៌មាន',
            'code' => 'IT',
        ]);

        $this->class1 = SchoolClass::create([
            'department_id' => $this->department->id,
            'name' => 'IT Year 1 A',
            'name_kh' => 'IT ឆ្នាំទី១ ក',
            'year' => 1,
            'shift' => 'morning',
            'room' => '101',
        ]);

        $this->class2 = SchoolClass::create([
            'department_id' => $this->department->id,
            'name' => 'IT Year 1 B',
            'name_kh' => 'IT ឆ្នាំទី១ ខ',
            'year' => 1,
            'shift' => 'morning',
            'room' => '102',
        ]);

        $this->room1 = Room::create([
            'name' => 'Lab 101',
            'building' => 'Building A',
            'room_type' => 'lab',
            'capacity' => 30,
        ]);

        $this->room2 = Room::create([
            'name' => 'Lab 102',
            'building' => 'Building A',
            'room_type' => 'lab',
            'capacity' => 30,
        ]);

        $this->admin = User::forceCreate([
            'name' => 'Admin User',
            'email' => 'admin.p6@stic.edu.kh',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'approved_at' => now(),
        ]);

        $this->teacher = User::forceCreate([
            'name' => 'Teacher User',
            'email' => 'teacher.p6@stic.edu.kh',
            'password' => Hash::make('password123'),
            'role' => 'teacher',
            'status' => 'active',
            'department_id' => $this->department->id,
            'approved_at' => now(),
        ]);

        $this->student = User::forceCreate([
            'name' => 'Student User',
            'email' => 'student.p6@stic.edu.kh',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'status' => 'active',
            'department_id' => $this->department->id,
            'class_id' => $this->class1->id,
        ]);
    }

    public function test_locale_switch_route_persists_supported_locales_and_ignores_invalid(): void
    {
        $responseEn = $this->from('/')->get(route('locale.switch', ['locale' => 'en']));
        $responseEn->assertRedirect('/');
        $this->assertEquals('en', session('locale'));

        $responseInvalid = $this->from('/')->get(route('locale.switch', ['locale' => 'fr']));
        $responseInvalid->assertRedirect('/');
        $this->assertEquals('en', session('locale'));

        $responseKm = $this->from('/')->get(route('locale.switch', ['locale' => 'km']));
        $responseKm->assertRedirect('/');
        $this->assertEquals('km', session('locale'));
    }

    public function test_admin_can_update_schedule_with_telegram_alert_and_audit_log(): void
    {
        Queue::fake();

        $schedule = Schedule::create([
            'class_id' => $this->class1->id,
            'teacher_id' => $this->teacher->id,
            'subject' => 'Web Basics',
            'day_of_week' => 'monday',
            'shift' => 'morning',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'room_id' => $this->room1->id,
            'room' => $this->room1->name,
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.schedules.update', $schedule), [
            'class_id' => $this->class1->id,
            'teacher_id' => $this->teacher->id,
            'subject' => 'Web Development Advanced',
            'day_of_week' => 'tuesday',
            'shift' => 'morning',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'room_id' => $this->room2->id,
            'notify_telegram' => 1,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('schedules', [
            'id' => $schedule->id,
            'subject' => 'Web Development Advanced',
            'day_of_week' => 'tuesday',
            'room_id' => $this->room2->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'schedule.updated',
            'model_id' => $schedule->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'telegram.schedule_alert_dispatched',
            'model_id' => $schedule->id,
        ]);

        Queue::assertPushed(SendTelegramNotificationJob::class);
    }

    public function test_admin_cannot_update_schedule_into_overlapping_slot(): void
    {
        Schedule::create([
            'class_id' => $this->class1->id,
            'teacher_id' => $this->teacher->id,
            'subject' => 'Existing Morning Slot',
            'day_of_week' => 'monday',
            'shift' => 'morning',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'room_id' => $this->room1->id,
            'room' => $this->room1->name,
        ]);

        $schedule2 = Schedule::create([
            'class_id' => $this->class2->id,
            'teacher_id' => $this->teacher->id,
            'subject' => 'Afternoon Slot',
            'day_of_week' => 'monday',
            'shift' => 'afternoon',
            'start_time' => '13:00',
            'end_time' => '15:00',
            'room_id' => $this->room2->id,
            'room' => $this->room2->name,
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.schedules.update', $schedule2), [
            'class_id' => $this->class2->id,
            'teacher_id' => $this->teacher->id,
            'subject' => 'Afternoon Slot',
            'day_of_week' => 'monday',
            'shift' => 'morning',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room_id' => $this->room2->id,
        ]);

        $response->assertSessionHasErrors();
        $this->assertDatabaseHas('schedules', [
            'id' => $schedule2->id,
            'shift' => 'afternoon',
        ]);
    }

    public function test_role_scoped_printable_schedule_view(): void
    {
        Schedule::create([
            'class_id' => $this->class1->id,
            'teacher_id' => $this->teacher->id,
            'subject' => 'Class 1 Subject',
            'day_of_week' => 'monday',
            'shift' => 'morning',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'room_id' => $this->room1->id,
            'room' => $this->room1->name,
        ]);

        Schedule::create([
            'class_id' => $this->class2->id,
            'teacher_id' => $this->teacher->id,
            'subject' => 'Class 2 Secret Subject',
            'day_of_week' => 'tuesday',
            'shift' => 'morning',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'room_id' => $this->room2->id,
            'room' => $this->room2->name,
        ]);

        // Student sees only Class 1
        $studentRes = $this->actingAs($this->student)->get(route('schedules.print'));
        $studentRes->assertOk();
        $studentRes->assertSee('Class 1 Subject');
        $studentRes->assertDontSee('Class 2 Secret Subject');

        // Teacher sees both taught classes
        $teacherRes = $this->actingAs($this->teacher)->get(route('schedules.print'));
        $teacherRes->assertOk();
        $teacherRes->assertSee('Class 1 Subject');
        $teacherRes->assertSee('Class 2 Secret Subject');

        // Pending user is blocked
        $pending = User::forceCreate([
            'name' => 'Pending Teacher',
            'email' => 'pending.p6@stic.edu.kh',
            'password' => Hash::make('password123'),
            'role' => 'teacher',
            'status' => 'pending',
        ]);
        $this->actingAs($pending)->get(route('schedules.print'))->assertForbidden();
    }

    public function test_admin_can_export_schedules_csv_and_audit_log_is_recorded(): void
    {
        Schedule::create([
            'class_id' => $this->class1->id,
            'teacher_id' => $this->teacher->id,
            'subject' => 'Database Systems',
            'day_of_week' => 'saturday',
            'shift' => 'morning',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'room_id' => $this->room1->id,
            'room' => $this->room1->name,
        ]);

        // Non-admin blocked
        $this->actingAs($this->student)->get(route('admin.schedules.export'))->assertForbidden();

        // Admin export succeeds & logs audit event
        $response = $this->actingAs($this->admin)->get(route('admin.schedules.export'));
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Database Systems', $content);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'schedule.exported',
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_admin_can_bulk_suspend_and_reactivate_students_by_class(): void
    {
        $student2 = User::forceCreate([
            'name' => 'Student Two Class 1',
            'email' => 'student2.p6@stic.edu.kh',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'status' => 'active',
            'department_id' => $this->department->id,
            'class_id' => $this->class1->id,
        ]);

        $studentClass2 = User::forceCreate([
            'name' => 'Student Class 2',
            'email' => 'student.c2.p6@stic.edu.kh',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'status' => 'active',
            'department_id' => $this->department->id,
            'class_id' => $this->class2->id,
        ]);

        $suspendRes = $this->actingAs($this->admin)->post(route('admin.students.bulk-class-action'), [
            'class_id' => $this->class1->id,
            'action' => 'suspend',
        ]);

        $suspendRes->assertRedirect();
        $suspendRes->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['id' => $this->student->id, 'status' => 'suspended']);
        $this->assertDatabaseHas('users', ['id' => $student2->id, 'status' => 'suspended']);
        $this->assertDatabaseHas('users', ['id' => $studentClass2->id, 'status' => 'active']);
        $this->assertDatabaseHas('users', ['id' => $this->teacher->id, 'status' => 'active']);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'students.bulk_suspend',
            'user_id' => $this->admin->id,
        ]);

        $activateRes = $this->actingAs($this->admin)->post(route('admin.students.bulk-class-action'), [
            'class_id' => $this->class1->id,
            'action' => 'activate',
        ]);

        $activateRes->assertRedirect();
        $activateRes->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['id' => $this->student->id, 'status' => 'active']);
        $this->assertDatabaseHas('users', ['id' => $student2->id, 'status' => 'active']);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'students.bulk_activate',
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_admin_can_bulk_archive_graduated_class_and_non_admin_is_blocked(): void
    {
        $studentClass2 = User::forceCreate([
            'name' => 'Student Class 2',
            'email' => 'student.c2.archive@stic.edu.kh',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'status' => 'active',
            'department_id' => $this->department->id,
            'class_id' => $this->class2->id,
        ]);

        // Non-admins must be blocked
        $this->actingAs($this->student)->post(route('admin.students.bulk-class-action'), [
            'class_id' => $this->class1->id,
            'action' => 'archive',
        ])->assertForbidden();

        $this->actingAs($this->teacher)->post(route('admin.students.bulk-class-action'), [
            'class_id' => $this->class1->id,
            'action' => 'archive',
        ])->assertForbidden();

        // Admin archives class 1
        $archiveRes = $this->actingAs($this->admin)->post(route('admin.students.bulk-class-action'), [
            'class_id' => $this->class1->id,
            'action' => 'archive',
        ]);

        $archiveRes->assertRedirect();
        $archiveRes->assertSessionHas('success');

        $this->assertSoftDeleted('users', ['id' => $this->student->id]);
        $this->assertDatabaseHas('users', ['id' => $studentClass2->id, 'status' => 'active', 'deleted_at' => null]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'students.bulk_archive',
            'user_id' => $this->admin->id,
        ]);

        // Running again on empty class returns error
        $emptyRes = $this->actingAs($this->admin)->post(route('admin.students.bulk-class-action'), [
            'class_id' => $this->class1->id,
            'action' => 'archive',
        ]);
        $emptyRes->assertRedirect();
        $emptyRes->assertSessionHas('error');
    }

    public function test_admin_can_print_and_export_students_by_class_with_audit_log(): void
    {
        User::forceCreate([
            'name' => 'Student Class 2 Export',
            'email' => 'student.c2.export@stic.edu.kh',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'status' => 'active',
            'department_id' => $this->department->id,
            'class_id' => $this->class2->id,
        ]);

        // Non-admins blocked
        $this->actingAs($this->student)->get(route('admin.students.print'))->assertForbidden();
        $this->actingAs($this->teacher)->get(route('admin.students.export'))->assertForbidden();

        // Admin printable view scoped to class 1
        $printRes = $this->actingAs($this->admin)->get(route('admin.students.print', ['class_id' => $this->class1->id]));
        $printRes->assertOk();
        $printRes->assertSee('Student User');
        $printRes->assertDontSee('Student Class 2 Export');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'students.printed',
            'user_id' => $this->admin->id,
        ]);

        // Admin CSV export scoped to class 1 with UTF-8 BOM
        $exportRes = $this->actingAs($this->admin)->get(route('admin.students.export', ['class_id' => $this->class1->id]));
        $exportRes->assertOk();
        $this->assertStringContainsString('text/csv', $exportRes->headers->get('Content-Type'));
        $content = $exportRes->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Student User', $content);
        $this->assertStringNotContainsString('Student Class 2 Export', $content);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'students.exported',
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_admin_can_create_room_with_custom_free_text_room_type(): void
    {
        $customType = 'បន្ទប់ពិសោធន៍ IT / Network Lab';

        $response = $this->actingAs($this->admin)->post(route('admin.rooms.store'), [
            'name' => 'NetLab-202',
            'name_kh' => 'បន្ទប់បណ្ដាញ ២០២',
            'building' => 'Building B',
            'floor' => '2',
            'capacity' => 40,
            'room_type' => $customType,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('active_tab', 'rooms');

        $this->assertDatabaseHas('rooms', [
            'name' => 'NetLab-202',
            'room_type' => $customType,
        ]);
    }

    public function test_admin_mutations_preserve_active_tab_in_session(): void
    {
        $deptResponse = $this->actingAs($this->admin)->post(route('admin.departments.store'), [
            'name' => 'Mechanical Engineering',
            'name_kh' => 'វិស្វកម្មមេកានិក',
            'code' => 'ME',
        ]);

        $deptResponse->assertRedirect();
        $deptResponse->assertSessionHas('active_tab', 'departments');

        $dashboardWithDeptTab = $this->actingAs($this->admin)
            ->withSession(['active_tab' => 'departments'])
            ->get(route('admin.dashboard'));
        $dashboardWithDeptTab->assertOk();
        $dashboardWithDeptTab->assertSee('data-active-tab="departments"', false);

        $roomResponse = $this->actingAs($this->admin)->post(route('admin.rooms.store'), [
            'name' => 'Hall-99',
            'room_type' => 'សាលប្រជុំធំ',
        ]);

        $roomResponse->assertRedirect();
        $roomResponse->assertSessionHas('active_tab', 'rooms');
    }
}
