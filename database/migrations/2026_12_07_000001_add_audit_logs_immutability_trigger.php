<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Enforce database-level immutability on audit_logs (AGENTS.md Section 5.2 & 6.2):
     * - Unconditionally block UPDATE on audit_logs.
     * - Block DELETE for records newer than 90 days so stic:prune-audit-logs can prune expired logs.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
                CREATE OR REPLACE FUNCTION prevent_audit_logs_mutation()
                RETURNS trigger
                LANGUAGE plpgsql
                AS $$
                BEGIN
                    IF TG_OP = 'UPDATE' THEN
                        RAISE EXCEPTION 'audit_logs is immutable: UPDATE operations are prohibited.';
                    END IF;

                    IF TG_OP = 'DELETE' THEN
                        IF OLD.created_at >= (NOW() - INTERVAL '90 days') THEN
                            RAISE EXCEPTION 'audit_logs retention policy: records younger than 90 days cannot be deleted.';
                        END IF;
                        RETURN OLD;
                    END IF;

                    RETURN NULL;
                END;
                $$;

                DROP TRIGGER IF EXISTS trg_prevent_audit_logs_mutation ON audit_logs;
                CREATE TRIGGER trg_prevent_audit_logs_mutation
                BEFORE UPDATE OR DELETE ON audit_logs
                FOR EACH ROW
                EXECUTE FUNCTION prevent_audit_logs_mutation();
            SQL);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
                DROP TRIGGER IF EXISTS trg_prevent_audit_logs_mutation ON audit_logs;
                DROP FUNCTION IF EXISTS prevent_audit_logs_mutation();
            SQL);
        }
    }
};
