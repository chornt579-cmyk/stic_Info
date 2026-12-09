<?php

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\Announcement;
use App\Models\Department;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\TimetableConflictService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class DemoDataSeeder extends Seeder
{
    /**
     * Populate realistic STIC Siem Reap demo data (idempotent & additive).
     */
    public function run(): void
    {
        if (!app()->environment(['local', 'testing'])) {
            $this->command?->warn('DemoDataSeeder is restricted to local and testing environments only.');
            return;
        }

        // 1. Departments (6 total)
        $departments = [];
        $deptDefinitions = [
            ['code' => 'IT', 'name' => 'Information Technology', 'name_kh' => 'បច្ចេកវិទ្យាព័ត៌មាន', 'description' => 'ដេប៉ាតឺម៉ង់បច្ចេកវិទ្យាព័ត៌មាន STIC សៀមរាប'],
            ['code' => 'CE', 'name' => 'Civil Engineering', 'name_kh' => 'វិស្វកម្មសំណង់', 'description' => 'ដេប៉ាតឺម៉ង់វិស្វកម្មសំណង់ស៊ីវិល'],
            ['code' => 'EE', 'name' => 'Electrical Engineering', 'name_kh' => 'វិស្វកម្មអគ្គិសនី', 'description' => 'ដេប៉ាតឺម៉ង់វិស្វកម្មអគ្គិសនី និងអេឡិចត្រូនិក'],
            ['code' => 'ACC', 'name' => 'Accounting', 'name_kh' => 'គណនេយ្យ', 'description' => 'ដេប៉ាតឺម៉ង់គណនេយ្យ និងហិរញ្ញវត្ថុ'],
            ['code' => 'ME', 'name' => 'Mechanical Engineering', 'name_kh' => 'វិស្វកម្មមេកានិក', 'description' => 'ដេប៉ាតឺម៉ង់វិស្វកម្មមេកានិក និងយន្តការឧស្សាហកម្ម'],
            ['code' => 'TOU', 'name' => 'Tourism & Hospitality', 'name_kh' => 'ទេសចរណ៍ និងបដិសណ្ឋារកិច្ច', 'description' => 'ដេប៉ាតឺម៉ង់គ្រប់គ្រងទេសចរណ៍ និងបដិសណ្ឋារកិច្ច'],
        ];

        foreach ($deptDefinitions as $deptData) {
            $departments[$deptData['code']] = Department::firstOrCreate(
                ['code' => $deptData['code']],
                $deptData
            );
        }

        // 2. Classes (12 total across departments, years, and shifts)
        $classes = [];
        $classDefinitions = [
            'IT_Y1_M' => ['dept' => 'IT', 'name' => 'IT Year 1 Morning', 'name_kh' => 'IT ឆ្នាំ១ ព្រឹក', 'year' => 1, 'shift' => 'morning', 'room' => '101', 'floor' => '1', 'capacity' => 35],
            'IT_Y2_M' => ['dept' => 'IT', 'name' => 'IT Year 2 Morning', 'name_kh' => 'IT ឆ្នាំ២ ព្រឹក', 'year' => 2, 'shift' => 'morning', 'room' => '102', 'floor' => '1', 'capacity' => 35],
            'IT_Y1_A' => ['dept' => 'IT', 'name' => 'IT Year 1 Afternoon', 'name_kh' => 'IT ឆ្នាំ១ រសៀល', 'year' => 1, 'shift' => 'afternoon', 'room' => '103', 'floor' => '1', 'capacity' => 35],
            'IT_Y2_A' => ['dept' => 'IT', 'name' => 'IT Year 2 Afternoon', 'name_kh' => 'IT ឆ្នាំ២ រសៀល', 'year' => 2, 'shift' => 'afternoon', 'room' => '104', 'floor' => '1', 'capacity' => 35],
            'CE_Y1_M' => ['dept' => 'CE', 'name' => 'Civil Eng Year 1 Morning', 'name_kh' => 'សំណង់ ឆ្នាំ១ ព្រឹក', 'year' => 1, 'shift' => 'morning', 'room' => '201', 'floor' => '2', 'capacity' => 40],
            'CE_Y2_M' => ['dept' => 'CE', 'name' => 'Civil Eng Year 2 Morning', 'name_kh' => 'សំណង់ ឆ្នាំ២ ព្រឹក', 'year' => 2, 'shift' => 'morning', 'room' => '202', 'floor' => '2', 'capacity' => 40],
            'EE_Y1_M' => ['dept' => 'EE', 'name' => 'Electrical Eng Year 1 Morning', 'name_kh' => 'អគ្គិសនី ឆ្នាំ១ ព្រឹក', 'year' => 1, 'shift' => 'morning', 'room' => '203', 'floor' => '2', 'capacity' => 35],
            'EE_Y2_M' => ['dept' => 'EE', 'name' => 'Electrical Eng Year 2 Morning', 'name_kh' => 'អគ្គិសនី ឆ្នាំ២ ព្រឹក', 'year' => 2, 'shift' => 'morning', 'room' => '204', 'floor' => '2', 'capacity' => 35],
            'ACC_Y1_A' => ['dept' => 'ACC', 'name' => 'Accounting Year 1 Afternoon', 'name_kh' => 'គណនេយ្យ ឆ្នាំ១ រសៀល', 'year' => 1, 'shift' => 'afternoon', 'room' => '301', 'floor' => '3', 'capacity' => 40],
            'ACC_Y2_A' => ['dept' => 'ACC', 'name' => 'Accounting Year 2 Afternoon', 'name_kh' => 'គណនេយ្យ ឆ្នាំ២ រសៀល', 'year' => 2, 'shift' => 'afternoon', 'room' => '302', 'floor' => '3', 'capacity' => 40],
            'ME_Y1_M' => ['dept' => 'ME', 'name' => 'Mechanical Eng Year 1 Morning', 'name_kh' => 'មេកានិក ឆ្នាំ១ ព្រឹក', 'year' => 1, 'shift' => 'morning', 'room' => 'W-101', 'floor' => '1', 'capacity' => 30],
            'TOU_Y1_E' => ['dept' => 'TOU', 'name' => 'Tourism Year 1 Evening', 'name_kh' => 'ទេសចរណ៍ ឆ្នាំ១ យប់', 'year' => 1, 'shift' => 'evening', 'room' => '303', 'floor' => '3', 'capacity' => 35],
        ];

        foreach ($classDefinitions as $key => $cData) {
            $dept = $departments[$cData['dept']];
            $classes[$key] = SchoolClass::firstOrCreate(
                [
                    'department_id' => $dept->id,
                    'name' => $cData['name'],
                ],
                [
                    'name_kh' => $cData['name_kh'],
                    'year' => $cData['year'],
                    'shift' => $cData['shift'],
                    'room' => $cData['room'],
                    'floor' => $cData['floor'],
                    'capacity' => $cData['capacity'],
                ]
            );
        }

        // 3. Rooms (10 new rooms + any existing)
        $rooms = [];
        $roomDefinitions = [
            ['name' => 'Lab 101', 'name_kh' => 'បន្ទប់កុំព្យូទ័រ ១០១', 'building' => 'Building A', 'floor' => '1', 'capacity' => 35, 'room_type' => 'lab'],
            ['name' => 'Lab 102', 'name_kh' => 'បន្ទប់កុំព្យូទ័រ ១០២', 'building' => 'Building A', 'floor' => '1', 'capacity' => 35, 'room_type' => 'lab'],
            ['name' => 'NetLab 201', 'name_kh' => 'បន្ទប់បណ្ដាញ ២០១', 'building' => 'Building A', 'floor' => '2', 'capacity' => 32, 'room_type' => 'lab'],
            ['name' => 'Room 103', 'name_kh' => 'បន្ទប់ទ្រឹស្ដី ១០៣', 'building' => 'Building A', 'floor' => '1', 'capacity' => 40, 'room_type' => 'lecture'],
            ['name' => 'Room 202', 'name_kh' => 'បន្ទប់ទ្រឹស្ដី ២០២', 'building' => 'Building B', 'floor' => '2', 'capacity' => 40, 'room_type' => 'lecture'],
            ['name' => 'Room 203', 'name_kh' => 'បន្ទប់ទ្រឹស្ដី ២០៣', 'building' => 'Building B', 'floor' => '2', 'capacity' => 40, 'room_type' => 'lecture'],
            ['name' => 'CAD Lab 1', 'name_kh' => 'បន្ទប់គូរប្លង់ CAD ១', 'building' => 'Building B', 'floor' => '1', 'capacity' => 35, 'room_type' => 'lab'],
            ['name' => 'Electrical Workshop', 'name_kh' => 'រោងជាងអគ្គិសនី', 'building' => 'Workshop C', 'floor' => '1', 'capacity' => 30, 'room_type' => 'workshop'],
            ['name' => 'Mechanical Workshop', 'name_kh' => 'រោងជាងមេកានិក', 'building' => 'Workshop C', 'floor' => '1', 'capacity' => 30, 'room_type' => 'workshop'],
            ['name' => 'Main Hall', 'name_kh' => 'សាលប្រជុំធំ', 'building' => 'Admin Building', 'floor' => '1', 'capacity' => 150, 'room_type' => 'hall'],
        ];

        foreach ($roomDefinitions as $rData) {
            $rooms[$rData['name']] = Room::firstOrCreate(
                ['name' => $rData['name']],
                $rData
            );
        }

        // 4. Academic Terms (preserve existing active term if present, add history & upcoming semester)
        $activeTerm = AcademicTerm::active();
        if (!$activeTerm) {
            $activeTerm = AcademicTerm::firstOrCreate(
                ['academic_year' => '2026-2027', 'semester' => 1],
                [
                    'name' => '2026-2027 — Semester 1',
                    'name_kh' => 'ឆ្នាំសិក្សា 2026-2027 — ឆមាសទី ១',
                    'start_date' => '2026-10-15',
                    'end_date' => '2027-03-15',
                ]
            );
            $activeTerm = AcademicTerm::activateTerm($activeTerm);
        } elseif (!$activeTerm->start_date || !$activeTerm->end_date) {
            $activeTerm->start_date = $activeTerm->start_date ?? '2026-10-15';
            $activeTerm->end_date = $activeTerm->end_date ?? '2027-03-15';
            $activeTerm->save();
        }

        $histTerm = AcademicTerm::firstOrCreate(
            ['academic_year' => '2025-2026', 'semester' => 2],
            [
                'name' => '2025-2026 — Semester 2',
                'name_kh' => 'ឆ្នាំសិក្សា 2025-2026 — ឆមាសទី ២',
                'start_date' => '2026-04-15',
                'end_date' => '2026-09-15',
            ]
        );

        $sem2Term = AcademicTerm::firstOrCreate(
            ['academic_year' => '2026-2027', 'semester' => 2],
            [
                'name' => '2026-2027 — Semester 2',
                'name_kh' => 'ឆ្នាំសិក្សា 2026-2027 — ឆមាសទី ២',
                'start_date' => '2027-04-15',
                'end_date' => '2027-09-15',
            ]
        );

        // 5. Admin fallback & Teachers (7 active new + 2 pending approvals)
        $admin = User::where('role', 'admin')->first();
        if (!$admin) {
            $admin = $this->upsertUser('admin@stic.edu.kh', [
                'name' => 'Admin STIC',
                'phone' => '012345678',
            ], 'admin', 'active');
        }

        $teachers = [];
        $teacherDefinitions = [
            'it_1' => ['name' => 'លោកគ្រូ កែវ វិបុល', 'email' => 'vibol.it@stic.edu.kh', 'phone' => '012811001', 'dept' => 'IT', 'status' => 'active', 'classes' => [['IT_Y1_M', 'Computer Architecture'], ['IT_Y2_M', 'PHP & Laravel Framework']]],
            'it_2' => ['name' => 'អ្នកគ្រូ សុខ ម៉ាលី', 'email' => 'maly.it@stic.edu.kh', 'phone' => '012811002', 'dept' => 'IT', 'status' => 'active', 'classes' => [['IT_Y1_A', 'Networking & Linux'], ['IT_Y2_A', 'Cloud & DevOps Basics']]],
            'ce_1' => ['name' => 'លោកគ្រូ ហេង ភារម្យ', 'email' => 'phearum.ce@stic.edu.kh', 'phone' => '012811003', 'dept' => 'CE', 'status' => 'active', 'classes' => [['CE_Y1_M', 'AutoCAD Drafting'], ['CE_Y2_M', 'Structural Analysis']]],
            'ee_1' => ['name' => 'លោកគ្រូ ជា សម្បត្តិ', 'email' => 'sambath.ee@stic.edu.kh', 'phone' => '012811004', 'dept' => 'EE', 'status' => 'active', 'classes' => [['EE_Y1_M', 'Circuit Theory'], ['EE_Y2_M', 'PLC & Industrial Control']]],
            'acc_1' => ['name' => 'អ្នកគ្រូ លី ស្រីនាង', 'email' => 'sreyneang.acc@stic.edu.kh', 'phone' => '012811005', 'dept' => 'ACC', 'status' => 'active', 'classes' => [['ACC_Y1_A', 'Financial Accounting I'], ['ACC_Y2_A', 'Taxation & Auditing']]],
            'me_1' => ['name' => 'លោកគ្រូ អ៊ុំ រ៉ាវី', 'email' => 'ravy.me@stic.edu.kh', 'phone' => '012811006', 'dept' => 'ME', 'status' => 'active', 'classes' => [['ME_Y1_M', 'Engineering Mechanics']]],
            'tou_1' => ['name' => 'អ្នកគ្រូ ចាន់ ដានី', 'email' => 'dany.tou@stic.edu.kh', 'phone' => '012811007', 'dept' => 'TOU', 'status' => 'active', 'classes' => [['TOU_Y1_E', 'Hospitality Operations']]],
            'pending_1' => ['name' => 'លោកគ្រូ នួន សុភ័ក្រ', 'email' => 'sopheak.pending@stic.edu.kh', 'phone' => '017990001', 'dept' => 'IT', 'status' => 'pending', 'classes' => []],
            'pending_2' => ['name' => 'អ្នកគ្រូ តាំង បុប្ផា', 'email' => 'bopha.pending@stic.edu.kh', 'phone' => '017990002', 'dept' => 'ACC', 'status' => 'pending', 'classes' => []],
        ];

        foreach ($teacherDefinitions as $key => $tData) {
            $teacher = $this->upsertUser($tData['email'], [
                'name' => $tData['name'],
                'phone' => $tData['phone'],
                'department_id' => $departments[$tData['dept']]->id,
            ], 'teacher', $tData['status']);

            foreach ($tData['classes'] as [$classKey, $subject]) {
                $teacher->teachingClasses()->syncWithoutDetaching([
                    $classes[$classKey]->id => ['subject' => $subject],
                ]);
            }

            $teachers[$key] = $teacher;
        }

        // 6. Students (34 realistic Khmer students across all 12 classes)
        $studentDefinitions = [
            // IT Year 1 Morning (5 new + existing)
            ['សុខ សុវណ្ណារ៉ា', 'sovanara.it1@stic.edu.kh', '011500101', 'IT', 'IT_Y1_M'],
            ['ចាន់ មករា', 'makara.it1@stic.edu.kh', '011500102', 'IT', 'IT_Y1_M'],
            ['លឹម ស្រីពេជ្រ', 'sreypich.it1@stic.edu.kh', '011500103', 'IT', 'IT_Y1_M'],
            ['កែវ បញ្ញា', 'panha.it1@stic.edu.kh', '011500104', 'IT', 'IT_Y1_M'],
            ['ហ៊ុន រដ្ឋា', 'rotha.it1@stic.edu.kh', '011500105', 'IT', 'IT_Y1_M'],
            // IT Year 2 Morning (5)
            ['ផល សុជាតិ', 'socheat.it2@stic.edu.kh', '011500201', 'IT', 'IT_Y2_M'],
            ['មាស វិច្ឆិកា', 'vichhika.it2@stic.edu.kh', '011500202', 'IT', 'IT_Y2_M'],
            ['ទិត្យ ច័ន្ទដារ៉ា', 'chandara.it2@stic.edu.kh', '011500203', 'IT', 'IT_Y2_M'],
            ['សៅ សុីណាត', 'sinat.it2@stic.edu.kh', '011500204', 'IT', 'IT_Y2_M'],
            ['រស់ គឹមហេង', 'kimheng.it2@stic.edu.kh', '011500205', 'IT', 'IT_Y2_M'],
            // IT Year 1 Afternoon (4)
            ['នី សុខហេង', 'sokheng.ita1@stic.edu.kh', '011500301', 'IT', 'IT_Y1_A'],
            ['អៀម ដាវីត', 'davit.ita1@stic.edu.kh', '011500302', 'IT', 'IT_Y1_A'],
            ['ប៉ែន ពិសី', 'pisey.ita1@stic.edu.kh', '011500303', 'IT', 'IT_Y1_A'],
            ['ស៊ឹម កុសល', 'kosal.ita1@stic.edu.kh', '011500304', 'IT', 'IT_Y1_A'],
            // IT Year 2 Afternoon (3)
            ['យ៉ែម ធារ៉ា', 'theara.ita2@stic.edu.kh', '011500401', 'IT', 'IT_Y2_A'],
            ['វ៉ាន់ ចាន់ណា', 'channa.ita2@stic.edu.kh', '011500402', 'IT', 'IT_Y2_A'],
            ['សែម បូរ៉ា', 'bora.ita2@stic.edu.kh', '011500403', 'IT', 'IT_Y2_A'],
            // CE Year 1 Morning (3 new + existing)
            ['ជា វុទ្ធី', 'vuthy.ce1@stic.edu.kh', '011500501', 'CE', 'CE_Y1_M'],
            ['គង់ សារ៉ាត់', 'sarat.ce1@stic.edu.kh', '011500502', 'CE', 'CE_Y1_M'],
            ['ញ៉ែម លក្ខិណា', 'leakhina.ce1@stic.edu.kh', '011500503', 'CE', 'CE_Y1_M'],
            // CE Year 2 Morning (2)
            ['សួន ពិសិដ្ឋ', 'piseth.ce2@stic.edu.kh', '011500601', 'CE', 'CE_Y2_M'],
            ['ខែម ភារៈ', 'phearak.ce2@stic.edu.kh', '011500602', 'CE', 'CE_Y2_M'],
            // EE Year 1 Morning (3)
            ['ធី មិថុនា', 'mithona.ee1@stic.edu.kh', '011500701', 'EE', 'EE_Y1_M'],
            ['ព្រំ សុខជា', 'sokchea.ee1@stic.edu.kh', '011500702', 'EE', 'EE_Y1_M'],
            ['តុប វាសនា', 'veasna.ee1@stic.edu.kh', '011500703', 'EE', 'EE_Y1_M'],
            // EE Year 2 Morning (2)
            ['ណុប សំអាត', 'samart.ee2@stic.edu.kh', '011500801', 'EE', 'EE_Y2_M'],
            ['ឆាយ លីដា', 'lida.ee2@stic.edu.kh', '011500802', 'EE', 'EE_Y2_M'],
            // ACC Year 1 Afternoon (3)
            ['ស៊ុន ស្រីមុំ', 'sreymom.acc1@stic.edu.kh', '011500901', 'ACC', 'ACC_Y1_A'],
            ['ឡុង ចន្ធូ', 'chanthou.acc1@stic.edu.kh', '011500902', 'ACC', 'ACC_Y1_A'],
            ['ឌុច សុភី', 'sophy.acc1@stic.edu.kh', '011500903', 'ACC', 'ACC_Y1_A'],
            // ACC Year 2 Afternoon (2)
            ['គឹម ស្រីលក្ខណ៍', 'sreyleak.acc2@stic.edu.kh', '011501001', 'ACC', 'ACC_Y2_A'],
            ['នៅ ចាន់រស្មី', 'chanreaksmey.acc2@stic.edu.kh', '011501002', 'ACC', 'ACC_Y2_A'],
            // ME Year 1 Morning (2)
            ['ប៊ុន ធឿន', 'buntoeun.me1@stic.edu.kh', '011501101', 'ME', 'ME_Y1_M'],
            ['កាន់ សារ៉េត', 'sareth.me1@stic.edu.kh', '011501102', 'ME', 'ME_Y1_M'],
            // TOU Year 1 Evening (2)
            ['សុខា រស្មី', 'reaksmey.tou1@stic.edu.kh', '011501201', 'TOU', 'TOU_Y1_E'],
            ['លី ម៉ារីយ៉ា', 'mariya.tou1@stic.edu.kh', '011501202', 'TOU', 'TOU_Y1_E'],
        ];

        foreach ($studentDefinitions as [$name, $email, $phone, $deptCode, $classKey]) {
            $this->upsertUser($email, [
                'name' => $name,
                'phone' => $phone,
                'department_id' => $departments[$deptCode]->id,
                'class_id' => $classes[$classKey]->id,
            ], 'student', 'active');
        }

        // 7. Conflict-free 7-day Schedules across Active, Upcoming, and Historical Terms
        /** @var TimetableConflictService $conflictService */
        $conflictService = app(TimetableConflictService::class);

        $scheduleSeeds = [
            // --- ACTIVE TERM (2026-2027 Semester 1) ---
            [$activeTerm->id, 'IT_Y1_M', 'it_1', 'Lab 101', 'Computer Architecture', 'tuesday', 'morning', '08:00:00', '11:00:00'],
            [$activeTerm->id, 'IT_Y1_M', 'it_2', 'NetLab 201', 'Computer Networks I', 'thursday', 'morning', '08:00:00', '11:00:00'],
            [$activeTerm->id, 'IT_Y1_M', 'it_1', 'Lab 101', 'UI/UX & Frontend Design', 'friday', 'morning', '08:00:00', '11:00:00'],
            [$activeTerm->id, 'IT_Y1_M', 'it_2', 'Lab 102', 'Weekend Git & Linux Lab', 'saturday', 'morning', '08:00:00', '11:30:00'],

            [$activeTerm->id, 'IT_Y2_M', 'it_1', 'Lab 102', 'PHP & Laravel Framework', 'monday', 'morning', '08:00:00', '11:00:00'],
            [$activeTerm->id, 'IT_Y2_M', 'it_2', 'NetLab 201', 'Server Administration', 'tuesday', 'morning', '08:00:00', '11:00:00'],
            [$activeTerm->id, 'IT_Y2_M', 'it_1', 'Lab 102', 'REST API & Security', 'wednesday', 'morning', '08:00:00', '11:00:00'],
            [$activeTerm->id, 'IT_Y2_M', 'it_1', 'Lab 102', 'Capstone Project Clinic', 'sunday', 'morning', '08:30:00', '11:30:00'],

            [$activeTerm->id, 'IT_Y1_A', 'it_2', 'Lab 101', 'Networking & Linux', 'monday', 'afternoon', '13:30:00', '16:30:00'],
            [$activeTerm->id, 'IT_Y1_A', 'it_1', 'Lab 101', 'Programming Fundamentals', 'wednesday', 'afternoon', '13:30:00', '16:30:00'],
            [$activeTerm->id, 'IT_Y2_A', 'it_2', 'NetLab 201', 'Cloud & DevOps Basics', 'tuesday', 'afternoon', '13:30:00', '16:30:00'],
            [$activeTerm->id, 'IT_Y2_A', 'it_1', 'Lab 102', 'Software Engineering', 'thursday', 'afternoon', '13:30:00', '16:30:00'],

            [$activeTerm->id, 'CE_Y1_M', 'ce_1', 'CAD Lab 1', 'AutoCAD Drafting I', 'tuesday', 'morning', '08:00:00', '11:00:00'],
            [$activeTerm->id, 'CE_Y1_M', 'ce_1', 'Room 202', 'Construction Materials', 'thursday', 'morning', '08:00:00', '11:00:00'],
            [$activeTerm->id, 'CE_Y2_M', 'ce_1', 'Room 202', 'Structural Analysis', 'monday', 'morning', '08:00:00', '11:00:00'],
            [$activeTerm->id, 'CE_Y2_M', 'ce_1', 'CAD Lab 1', 'Surveying Practice', 'saturday', 'morning', '08:00:00', '11:30:00'],

            [$activeTerm->id, 'EE_Y1_M', 'ee_1', 'Room 203', 'Circuit Theory I', 'monday', 'morning', '08:00:00', '11:00:00'],
            [$activeTerm->id, 'EE_Y1_M', 'ee_1', 'Electrical Workshop', 'Electrical Wiring Lab', 'wednesday', 'morning', '08:00:00', '11:00:00'],
            [$activeTerm->id, 'EE_Y2_M', 'ee_1', 'Electrical Workshop', 'PLC & Industrial Control', 'tuesday', 'morning', '08:00:00', '11:00:00'],
            [$activeTerm->id, 'EE_Y2_M', 'ee_1', 'Electrical Workshop', 'Solar & Power Systems', 'friday', 'morning', '08:00:00', '11:00:00'],

            [$activeTerm->id, 'ACC_Y1_A', 'acc_1', 'Room 103', 'Financial Accounting I', 'monday', 'afternoon', '13:30:00', '16:30:00'],
            [$activeTerm->id, 'ACC_Y1_A', 'acc_1', 'Room 103', 'Business Mathematics', 'thursday', 'afternoon', '13:30:00', '16:30:00'],
            [$activeTerm->id, 'ACC_Y2_A', 'acc_1', 'Room 203', 'Taxation & Auditing', 'tuesday', 'afternoon', '13:30:00', '16:30:00'],

            [$activeTerm->id, 'ME_Y1_M', 'me_1', 'Mechanical Workshop', 'Engineering Mechanics', 'tuesday', 'morning', '08:00:00', '11:00:00'],
            [$activeTerm->id, 'ME_Y1_M', 'me_1', 'Mechanical Workshop', 'Welding & Fabrication', 'thursday', 'morning', '08:00:00', '11:00:00'],

            [$activeTerm->id, 'TOU_Y1_E', 'tou_1', 'Room 103', 'Hospitality Operations', 'monday', 'evening', '17:30:00', '20:30:00'],
            [$activeTerm->id, 'TOU_Y1_E', 'tou_1', 'Room 103', 'English for Tourism', 'wednesday', 'evening', '17:30:00', '20:30:00'],

            // --- UPCOMING TERM (2026-2027 Semester 2) ---
            [$sem2Term->id, 'IT_Y1_M', 'it_1', 'Lab 101', 'Object-Oriented Programming', 'monday', 'morning', '08:00:00', '11:00:00'],
            [$sem2Term->id, 'IT_Y1_M', 'it_2', 'NetLab 201', 'Database Design II', 'wednesday', 'morning', '08:00:00', '11:00:00'],
            [$sem2Term->id, 'IT_Y2_M', 'it_1', 'Lab 102', 'Final Year Thesis & Deployment', 'tuesday', 'morning', '08:00:00', '11:00:00'],
            [$sem2Term->id, 'IT_Y2_M', 'it_2', 'NetLab 201', 'Cybersecurity Essentials', 'thursday', 'morning', '08:00:00', '11:00:00'],
            [$sem2Term->id, 'CE_Y1_M', 'ce_1', 'CAD Lab 1', 'Reinforced Concrete Design', 'tuesday', 'morning', '08:00:00', '11:00:00'],
            [$sem2Term->id, 'EE_Y1_M', 'ee_1', 'Electrical Workshop', 'Motor Control & Automation', 'wednesday', 'morning', '08:00:00', '11:00:00'],
            [$sem2Term->id, 'ACC_Y1_A', 'acc_1', 'Room 103', 'Managerial Accounting', 'tuesday', 'afternoon', '13:30:00', '16:30:00'],

            // --- HISTORICAL TERM (2025-2026 Semester 2) ---
            [$histTerm->id, 'IT_Y1_M', 'it_1', 'Lab 101', 'Algorithms & Logic (History)', 'monday', 'morning', '08:00:00', '11:00:00'],
            [$histTerm->id, 'CE_Y1_M', 'ce_1', 'Room 202', 'Engineering Drawing (History)', 'tuesday', 'morning', '08:00:00', '11:00:00'],
        ];

        foreach ($scheduleSeeds as [$termId, $classKey, $teacherKey, $roomName, $subject, $day, $shift, $start, $end]) {
            $class = $classes[$classKey];
            $teacher = $teachers[$teacherKey];
            $room = $rooms[$roomName];

            $alreadyExists = Schedule::where('academic_term_id', $termId)
                ->where('class_id', $class->id)
                ->where('day_of_week', $day)
                ->where('subject', $subject)
                ->exists();

            if ($alreadyExists) {
                continue;
            }

            try {
                $conflictService->createScheduleSafely([
                    'academic_term_id' => $termId,
                    'class_id' => $class->id,
                    'teacher_id' => $teacher->id,
                    'room_id' => $room->id,
                    'room' => $room->name,
                    'subject' => $subject,
                    'day_of_week' => $day,
                    'shift' => $shift,
                    'start_time' => $start,
                    'end_time' => $end,
                ]);
            } catch (ValidationException $e) {
                // Skip gracefully if pre-existing custom user schedules overlap this demo slot
                $this->command?->warn("Skipped overlapping demo slot [{$subject} on {$day}]: " . $e->getMessage());
            }
        }

        // 8. Institutional Announcements (6 realistic bilingual/Khmer notices)
        $announcementSeeds = [
            [
                'author_id' => $admin->id,
                'title' => 'កាលបរិច្ឆេទចុះឈ្មោះចូលរៀន និងបើកឆមាសសិក្សាថ្មី STIC',
                'content' => 'វិទ្យាស្ថាន STIC សៀមរាប សូមជូនដំណឹងដល់និស្សិតទាំងអស់ឱ្យពិនិត្យកាលវិភាគសិក្សាតាមឆមាសសកម្មក្នុងគណនីផ្ទាល់ខ្លួន និងមកចូលរៀនឱ្យបានទៀងទាត់។',
                'target_type' => 'public',
                'target_id' => null,
            ],
            [
                'author_id' => $admin->id,
                'title' => 'សេចក្ដីណែនាំអំពីការប្រើប្រាស់បន្ទប់ពិសោធន៍កុំព្យូទ័រ និងរោងជាងបច្ចេកទេស',
                'content' => 'និស្សិតទាំងអស់ត្រូវពាក់កាតសម្គាល់ខ្លួន និងគោរពវិន័យសុវត្ថិភាពរាល់ពេលចូលអនុវត្តផ្ទាល់នៅក្នុងបន្ទប់ Lab និងរោងជាង។',
                'target_type' => 'all_students',
                'target_id' => null,
            ],
            [
                'author_id' => $admin->id,
                'title' => 'កិច្ចប្រជុំបច្ចេកទេសគ្រូបង្រៀនប្រចាំខែ (Faculty Briefing)',
                'content' => 'សូមគោរពអញ្ជើញលោកគ្រូ អ្នកគ្រូទាំងអស់ចូលរួមកិច្ចប្រជុំបូកសរុបវឌ្ឍនភាពបង្រៀន និងរៀបចំកាលវិភាគឆមាសបន្ទាប់នៅសាលប្រជុំធំ។',
                'target_type' => 'all_teachers',
                'target_id' => null,
            ],
            [
                'author_id' => $admin->id,
                'title' => 'កម្មវិធីប្រកួតប្រជែងស្នាដៃ IT & Robotics ប្រចាំវិទ្យាស្ថាន',
                'content' => 'និស្សិតដេប៉ាតឺម៉ង់ IT អាចចុះឈ្មោះជាក្រុម ៣ នាក់ ដើម្បីចូលរួមបង្ហាញគម្រោង Web App និង IoT នាចុងឆមាសនេះ។',
                'target_type' => 'dept_students',
                'target_id' => $departments['IT']->id,
            ],
            [
                'author_id' => $teachers['it_1']->id,
                'title' => 'កិច្ចការស្រាវជ្រាវ Laravel & Database (IT ឆ្នាំ២ ព្រឹក)',
                'content' => 'សូមនិស្សិតថ្នាក់ IT ឆ្នាំ២ ព្រឹក រៀបចំគម្រោង Mini Project មុនថ្ងៃសុក្រសប្ដាហ៍នេះ។',
                'target_type' => 'class',
                'target_id' => $classes['IT_Y2_M']->id,
            ],
            [
                'author_id' => $teachers['ce_1']->id,
                'title' => 'ការចុះកម្មសិក្សាវាល Surveying Practice (សំណង់ ឆ្នាំ២ ព្រឹក)',
                'content' => 'សូមនិស្សិតត្រៀមឧបករណ៍វាស់ស្ទង់ និងឯកសណ្ឋានសុវត្ថិភាពសម្រាប់ម៉ោងអនុវត្តថ្ងៃសៅរ៍។',
                'target_type' => 'class',
                'target_id' => $classes['CE_Y2_M']->id,
            ],
        ];

        foreach ($announcementSeeds as $annData) {
            Announcement::firstOrCreate(
                ['title' => $annData['title']],
                array_merge($annData, ['is_telegram_sent' => false])
            );
        }

        $this->command?->info('DemoDataSeeder completed successfully.');
    }

    /**
     * Create or update a local/testing user safely with explicit sensitive attributes.
     */
    protected function upsertUser(string $email, array $attributes, string $role, string $status): User
    {
        $user = User::withTrashed()->where('email', $email)->first();

        if (!$user) {
            $user = new User($attributes);
            $user->email = $email;
            $user->password = Hash::make('password123');
            $user->role = $role;
            $user->status = $status;
            $user->approved_at = $status === 'active' ? now() : null;
            $user->save();

            return $user;
        }

        if ($user->trashed()) {
            $user->restore();
        }

        $user->fill($attributes);
        $user->role = $role;
        $user->status = $status;
        if ($status === 'active' && !$user->approved_at) {
            $user->approved_at = now();
        }
        $user->save();

        return $user;
    }
}
