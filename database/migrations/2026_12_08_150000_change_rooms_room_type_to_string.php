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
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE rooms DROP CONSTRAINT IF EXISTS rooms_room_type_check;');
            DB::statement('ALTER TABLE rooms ALTER COLUMN room_type TYPE VARCHAR(100);');
            DB::statement("ALTER TABLE rooms ALTER COLUMN room_type SET DEFAULT 'lecture';");
        } else {
            Schema::table('rooms', function (Blueprint $table) {
                $table->string('room_type', 100)->default('lecture')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE rooms ALTER COLUMN room_type TYPE VARCHAR(255);');
        } else {
            Schema::table('rooms', function (Blueprint $table) {
                $table->string('room_type', 255)->default('lecture')->change();
            });
        }
    }
};
