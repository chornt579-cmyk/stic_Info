<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Additive, backward-compatible data-integrity hardening:
     * 1. SoftDeletes on departments, classes, schedules, announcements.
     * 2. Case-insensitive partial unique index on users.email (WHERE deleted_at IS NULL).
     * 3. Partial unique indexes on departments.code, rooms.name, classes, and academic_terms
     *    across both PostgreSQL and SQLite.
     * 4. PostgreSQL btree_gist exclusion constraints on schedules for teacher, class, AND room
     *    (ignoring soft-deleted schedules).
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        // 1. Add softDeletes() to core entities per AGENTS.md section 3.4
        foreach (['departments', 'classes', 'schedules', 'announcements'] as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->softDeletes();
                });
            }
        }

        // 2. Normalize existing user emails to trimmed lowercase before recreating case-insensitive unique index
        if (Schema::hasTable('users')) {
            DB::statement('UPDATE users SET email = LOWER(TRIM(email)) WHERE email IS NOT NULL AND email != LOWER(TRIM(email));');

            if (in_array($driver, ['pgsql', 'sqlite'], true)) {
                DB::statement('DROP INDEX IF EXISTS users_email_unique;');
                DB::statement('CREATE UNIQUE INDEX users_email_unique ON users (LOWER(email)) WHERE deleted_at IS NULL;');
            }
        }

        // 3. Replace departments.code unique constraint with soft-delete-aware partial unique index
        if (Schema::hasTable('departments')) {
            if ($driver === 'pgsql') {
                DB::statement('ALTER TABLE departments DROP CONSTRAINT IF EXISTS departments_code_unique;');
                DB::statement('DROP INDEX IF EXISTS departments_code_unique;');
                DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS departments_code_unique ON departments (LOWER(code)) WHERE deleted_at IS NULL;');
            } elseif ($driver === 'sqlite') {
                DB::statement('DROP INDEX IF EXISTS departments_code_unique;');
                DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS departments_code_unique ON departments (LOWER(code)) WHERE deleted_at IS NULL;');
            }
        }

        // 4. Case-insensitive partial unique index on rooms.name (consistent across create & update)
        if (Schema::hasTable('rooms') && in_array($driver, ['pgsql', 'sqlite'], true)) {
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS rooms_name_active_unique ON rooms (LOWER(name)) WHERE deleted_at IS NULL;');
        }

        // 5. Partial unique index preventing duplicate active classes under same dept/year/semester/shift/name
        if (Schema::hasTable('classes') && in_array($driver, ['pgsql', 'sqlite'], true)) {
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS classes_unique_active ON classes (department_id, year, semester, shift, LOWER(name)) WHERE deleted_at IS NULL;');
        }

        // 6. Enforce academic_terms partial unique indexes on SQLite as well (matching PostgreSQL)
        if (Schema::hasTable('academic_terms') && $driver === 'sqlite') {
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS academic_terms_year_semester_unique ON academic_terms (academic_year, semester) WHERE deleted_at IS NULL;');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS academic_terms_single_active_unique ON academic_terms (is_active) WHERE is_active = 1 AND deleted_at IS NULL;');
        }

        // 7. PostgreSQL GiST exclusion constraints for teacher, class, AND room (respecting soft deletes)
        if ($driver === 'pgsql' && Schema::hasTable('schedules')) {
            DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist;');

            DB::statement('ALTER TABLE schedules DROP CONSTRAINT IF EXISTS no_teacher_overlap;');
            DB::statement("
                ALTER TABLE schedules ADD CONSTRAINT no_teacher_overlap EXCLUDE USING gist (
                    teacher_id WITH =,
                    day_of_week WITH =,
                    (COALESCE(academic_term_id, 0::bigint)) WITH =,
                    tsrange(('2000-01-01'::date + start_time), ('2000-01-01'::date + end_time)) WITH &&
                ) WHERE (start_time IS NOT NULL AND end_time IS NOT NULL AND deleted_at IS NULL);
            ");

            DB::statement('ALTER TABLE schedules DROP CONSTRAINT IF EXISTS no_class_overlap;');
            DB::statement("
                ALTER TABLE schedules ADD CONSTRAINT no_class_overlap EXCLUDE USING gist (
                    class_id WITH =,
                    day_of_week WITH =,
                    (COALESCE(academic_term_id, 0::bigint)) WITH =,
                    tsrange(('2000-01-01'::date + start_time), ('2000-01-01'::date + end_time)) WITH &&
                ) WHERE (start_time IS NOT NULL AND end_time IS NOT NULL AND deleted_at IS NULL);
            ");

            DB::statement('ALTER TABLE schedules DROP CONSTRAINT IF EXISTS no_room_overlap;');
            DB::statement("
                ALTER TABLE schedules ADD CONSTRAINT no_room_overlap EXCLUDE USING gist (
                    room_id WITH =,
                    day_of_week WITH =,
                    (COALESCE(academic_term_id, 0::bigint)) WITH =,
                    tsrange(('2000-01-01'::date + start_time), ('2000-01-01'::date + end_time)) WITH &&
                ) WHERE (room_id IS NOT NULL AND start_time IS NOT NULL AND end_time IS NOT NULL AND deleted_at IS NULL);
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql' && Schema::hasTable('schedules')) {
            DB::statement('ALTER TABLE schedules DROP CONSTRAINT IF EXISTS no_room_overlap;');
            DB::statement('ALTER TABLE schedules DROP CONSTRAINT IF EXISTS no_class_overlap;');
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

        if ($driver === 'sqlite') {
            DB::statement('DROP INDEX IF EXISTS academic_terms_year_semester_unique;');
            DB::statement('DROP INDEX IF EXISTS academic_terms_single_active_unique;');
        }

        if (in_array($driver, ['pgsql', 'sqlite'], true)) {
            DB::statement('DROP INDEX IF EXISTS classes_unique_active;');
            DB::statement('DROP INDEX IF EXISTS rooms_name_active_unique;');
            DB::statement('DROP INDEX IF EXISTS departments_code_unique;');
            DB::statement('DROP INDEX IF EXISTS users_email_unique;');
            DB::statement('CREATE UNIQUE INDEX users_email_unique ON users (email) WHERE deleted_at IS NULL;');
        }

        foreach (['announcements', 'schedules', 'classes', 'departments'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropSoftDeletes();
                });
            }
        }
    }
};
