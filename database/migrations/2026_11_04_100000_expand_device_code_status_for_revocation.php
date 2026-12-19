<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();
        if (!in_array($driver, ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('This migration currently requires MySQL or MariaDB.');
        }

        DB::statement("ALTER TABLE `device_codes` MODIFY `status` VARCHAR(32) NOT NULL DEFAULT 'pending'");

        // Older rows were written as MySQL's invalid ENUM value (empty string)
        // when application code tried to persist a revoked status.
        DB::table('device_codes')
            ->where('status', '')
            ->whereNotNull('revoked_at')
            ->update(['status' => 'revoked']);

        DB::table('device_codes')
            ->where('status', '')
            ->update(['status' => 'pending']);
    }

    public function down(): void
    {
        $unsupportedStatusesExist = DB::table('device_codes')
            ->whereNotIn('status', ['pending', 'approved', 'denied'])
            ->exists();

        if ($unsupportedStatusesExist) {
            throw new RuntimeException('Cannot restore the old status enum while revoked or active device states exist.');
        }

        DB::statement("ALTER TABLE `device_codes` MODIFY `status` ENUM('pending','approved','denied') NOT NULL DEFAULT 'pending'");
    }
};
