<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Change column to string first to remove enum constraint
        DB::statement("ALTER TABLE agencies MODIFY COLUMN status VARCHAR(20) NOT NULL DEFAULT 'in_progress'");

        // Update existing values
        DB::statement("UPDATE agencies SET status = 'in_progress' WHERE status IN ('pending', 'active')");
        DB::statement("UPDATE agencies SET status = 'completed' WHERE status = 'inactive'");

        // Change back to enum with new values
        DB::statement("ALTER TABLE agencies MODIFY COLUMN status ENUM('in_progress','completed') NOT NULL DEFAULT 'in_progress'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE agencies MODIFY COLUMN status VARCHAR(20) NOT NULL DEFAULT 'pending'");
        DB::statement("UPDATE agencies SET status = 'pending' WHERE status = 'in_progress'");
        DB::statement("UPDATE agencies SET status = 'inactive' WHERE status = 'completed'");
        DB::statement("ALTER TABLE agencies MODIFY COLUMN status ENUM('active','inactive','pending') NOT NULL DEFAULT 'pending'");
    }
};
