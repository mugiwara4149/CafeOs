<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cafes', function (Blueprint $table) {
            $table->string('upi_id', 100)->nullable()->after('contact_email');$table->string('opening_time', 5)->default('09:00')->after('upi_id');
            $table->string('closing_time', 5)->default('22:00')->after('opening_time');$table->unsignedInteger('slot_duration')->default(120)->after('closing_time');
        });
    }

    public function down(): void
    {
        Schema::table('cafes', function (Blueprint $table) {$table->dropColumn(['upi_id', 'opening_time', 'closing_time', 'slot_duration']);
        });
    }
};