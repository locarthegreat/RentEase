<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $triggers = [
            'trg_block_if_full',
            'trg_tenant_insert',
            'after_tenant_room_change',
            'trg_tenant_update',
            'trg_tenant_delete',
        ];
        foreach ($triggers as $trigger) {
            DB::unprepared('DROP TRIGGER IF EXISTS '.$trigger);
        }

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_block_if_full
BEFORE INSERT ON tenants
FOR EACH ROW
BEGIN
    DECLARE active_count INT;
    DECLARE max_count INT;
    SELECT COUNT(*), (SELECT maximum_tenants FROM rooms WHERE room_id = NEW.room_id)
    INTO active_count, max_count
    FROM tenants
    WHERE room_id = NEW.room_id
      AND LOWER(status) = 'active';
    IF active_count >= max_count THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Room is already at maximum capacity!';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_tenant_insert
AFTER INSERT ON tenants
FOR EACH ROW
BEGIN
    UPDATE rooms r
    SET r.tenants_count = (SELECT COUNT(*) FROM tenants t WHERE t.room_id = r.room_id AND LOWER(t.status) = 'active'),
        r.availability_status = CASE
            WHEN (SELECT COUNT(*) FROM tenants t WHERE t.room_id = r.room_id AND LOWER(t.status) = 'active') >= r.maximum_tenants THEN 'FULL'
            WHEN (SELECT COUNT(*) FROM tenants t WHERE t.room_id = r.room_id AND LOWER(t.status) = 'active') > 0 THEN 'OCCUPIED'
            ELSE 'VACANT'
        END
    WHERE r.room_id = NEW.room_id;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER after_tenant_room_change
AFTER UPDATE ON tenants
FOR EACH ROW
BEGIN
    IF OLD.room_id != NEW.room_id OR LOWER(OLD.status) != LOWER(NEW.status) THEN
        UPDATE rooms r
        SET r.tenants_count = (SELECT COUNT(*) FROM tenants t WHERE t.room_id = r.room_id AND LOWER(t.status) = 'active'),
            r.availability_status = CASE
                WHEN (SELECT COUNT(*) FROM tenants t WHERE t.room_id = r.room_id AND LOWER(t.status) = 'active') >= r.maximum_tenants THEN 'FULL'
                WHEN (SELECT COUNT(*) FROM tenants t WHERE t.room_id = r.room_id AND LOWER(t.status) = 'active') > 0 THEN 'OCCUPIED'
                ELSE 'VACANT'
            END
        WHERE r.room_id = OLD.room_id OR r.room_id = NEW.room_id;
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_tenant_update
AFTER UPDATE ON tenants
FOR EACH ROW
BEGIN
    UPDATE rooms r
    SET r.tenants_count = (SELECT COUNT(*) FROM tenants t WHERE t.room_id = r.room_id AND LOWER(t.status) = 'active'),
        r.availability_status = CASE
            WHEN (SELECT COUNT(*) FROM tenants t WHERE t.room_id = r.room_id AND LOWER(t.status) = 'active') >= r.maximum_tenants THEN 'FULL'
            WHEN (SELECT COUNT(*) FROM tenants t WHERE t.room_id = r.room_id AND LOWER(t.status) = 'active') > 0 THEN 'OCCUPIED'
            ELSE 'VACANT'
        END
    WHERE r.room_id = NEW.room_id OR r.room_id = OLD.room_id;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_tenant_delete
AFTER DELETE ON tenants
FOR EACH ROW
BEGIN
    UPDATE rooms r
    SET r.tenants_count = (SELECT COUNT(*) FROM tenants t WHERE t.room_id = r.room_id AND LOWER(t.status) = 'active'),
        r.availability_status = CASE
            WHEN (SELECT COUNT(*) FROM tenants t WHERE t.room_id = r.room_id AND LOWER(t.status) = 'active') >= r.maximum_tenants THEN 'FULL'
            WHEN (SELECT COUNT(*) FROM tenants t WHERE t.room_id = r.room_id AND LOWER(t.status) = 'active') > 0 THEN 'OCCUPIED'
            ELSE 'VACANT'
        END
    WHERE r.room_id = OLD.room_id;
END
SQL);

        DB::unprepared(<<<'SQL'
UPDATE rooms r
SET r.tenants_count = (
        SELECT COUNT(*) FROM tenants t
        WHERE t.room_id = r.room_id AND LOWER(t.status) = 'active'
    ),
    r.availability_status = CASE
        WHEN (SELECT COUNT(*) FROM tenants t WHERE t.room_id = r.room_id AND LOWER(t.status) = 'active') >= r.maximum_tenants THEN 'FULL'
        WHEN (SELECT COUNT(*) FROM tenants t WHERE t.room_id = r.room_id AND LOWER(t.status) = 'active') > 0 THEN 'OCCUPIED'
        ELSE 'VACANT'
    END
SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach ([
            'trg_block_if_full',
            'trg_tenant_insert',
            'after_tenant_room_change',
            'trg_tenant_update',
            'trg_tenant_delete',
        ] as $trigger) {
            DB::unprepared('DROP TRIGGER IF EXISTS '.$trigger);
        }
    }
};
