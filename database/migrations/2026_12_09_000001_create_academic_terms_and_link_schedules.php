<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('academic_terms')) {
            Schema::create('academic_terms', function (Blueprint $table) {
                $table->id();
                $table->string('academic_year', 20);
                $table->unsignedTinyInteger('semester');
                $table->string('name', 100);
                $table->string('name_kh', 100)->nullable();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->boolean('is_active')->default(false)->index();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS academic_terms_year_semester_unique ON academic_terms (academic_year, semester) WHERE deleted_at IS NULL;');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS academic_terms_single_active_unique ON academic_terms (is_active) WHERE is_active = true AND deleted_at IS NULL;');
        }

        Schema::table('schedules', function (Blueprint $table) {
            if (!Schema::hasColumn('schedules', 'academic_term_id')) {
                $table->foreignId('academic_term_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('academic_terms')
                    ->nullOnDelete();
            }

            $table->index(['academic_term_id', 'teacher_id', 'day_of_week'], 'schedules_term_teacher_day_idx');
            $table->index(['academic_term_id', 'class_id', 'day_of_week'], 'schedules_term_class_day_idx');
            $table->index(['academic_term_id', 'room_id', 'day_of_week'], 'schedules_term_room_day_idx');
        });

        // Safe backfill for existing databases that already have schedules
        if (DB::table('schedules')->exists() && DB::table('academic_terms')->doesntExist()) {
            $now = now();
            $year = (int) $now->format('Y');
            $month = (int) $now->format('n');
            $academicYear = $month >= 10 ? ($year . '-' . ($year + 1)) : (($year - 1) . '-' . $year);

            $termId = DB::table('academic_terms')->insertGetId([
                'academic_year' => $academicYear,
                'semester' => 1,
                'name' => "{$academicYear} — Semester 1",
                'name_kh' => "ឆ្នាំសិក្សា {$academicYear} — ឆមាសទី ១",
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('schedules')->whereNull('academic_term_id')->update(['academic_term_id' => $termId]);
        }

        // Update PostgreSQL GiST exclusion constraint to scope overlap checks by academic_term_id
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist;');
            DB::statement('ALTER TABLE schedules DROP CONSTRAINT IF EXISTS no_teacher_overlap;');
            DB::statement("
                ALTER TABLE schedules ADD CONSTRAINT no_teacher_overlap EXCLUDE USING gist (
                    teacher_id WITH =,
                    day_of_week WITH =,
                    (COALESCE(academic_term_id, 0::bigint)) WITH =,
                    tsrange(('2000-01-01'::date + start_time), ('2000-01-01'::date + end_time)) WITH &&
                ) WHERE (start_time IS NOT NULL AND end_time IS NOT NULL);
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE schedules DROP CONSTRAINT IF EXISTS no_teacher_overlap;');
            DB::statement("
                ALTER TABLE schedules ADD CONSTRAINT no_teacher_overlap EXCLUDE USING gist (
                    teacher_id WITH =,
                    day_of_week WITH =,
                    tsrange(('2000-01-01'::date + start_time), ('2000-01-01'::date + end_time)) WITH &&
                ) WHERE (start_time IS NOT NULL AND end_time IS NOT NULL);
            ");
        }

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropIndex('schedules_term_teacher_day_idx');
            $table->dropIndex('schedules_term_class_day_idx');
            $table->dropIndex('schedules_term_room_day_idx');

            if (Schema::hasColumn('schedules', 'academic_term_id')) {
                $table->dropForeign(['academic_term_id']);
                $table->dropColumn('academic_term_id');
            }
        });

        Schema::dropIfExists('academic_terms');
    }
};
