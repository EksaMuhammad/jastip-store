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
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE wallets MODIFY COLUMN owner_role ENUM('customer', 'jastiper', 'merchant', 'admin') NOT NULL");
        } elseif ($driver !== 'sqlite') {
            Schema::table('wallets', function (Blueprint $table) {
                $table->string('owner_role', 32)->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE wallets MODIFY COLUMN owner_role ENUM('customer', 'jastiper') NOT NULL");
        }
    }
};

