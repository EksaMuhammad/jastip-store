<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE `jastiper` MODIFY COLUMN `verification_status` ENUM('belum', 'menunggu', 'pending', 'approved', 'rejected') NOT NULL DEFAULT 'menunggu'");
        } elseif ($driver !== 'sqlite') {
            Schema::table('jastiper', function (Blueprint $table) {
                $table->string('verification_status', 32)->default('menunggu')->change();
            });
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE `jastiper` MODIFY COLUMN `verification_status` ENUM('belum', 'menunggu', 'approved', 'rejected') NOT NULL DEFAULT 'belum'");
        } elseif ($driver !== 'sqlite') {
            Schema::table('jastiper', function (Blueprint $table) {
                $table->string('verification_status', 32)->default('belum')->change();
            });
        }
    }
};
