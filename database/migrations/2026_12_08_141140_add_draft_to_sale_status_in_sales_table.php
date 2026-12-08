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
        DB::statement("ALTER TABLE sales MODIFY COLUMN sale_status ENUM('draft', 'booked', 'posted', 'cancelled', 'returned') NOT NULL DEFAULT 'booked'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("UPDATE sales SET sale_status = 'booked' WHERE sale_status = 'draft'");
        DB::statement("ALTER TABLE sales MODIFY COLUMN sale_status ENUM('booked', 'posted', 'cancelled', 'returned') NOT NULL DEFAULT 'booked'");
    }
};
