<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('equipment_damage_reports', function (Blueprint $table) {
            // Modify or add columns
            $table->dropcolumn(['status']);
            $table->dropcolumn(['incident_date']);
            $table->dropcolumn(['incident_time']);
            $table->dropcolumn(['location']);
            $table->dropcolumn(['sport_name']);
            $table->dropcolumn(['damage_details']);
            $table->dropcolumn(['images']);
            $table->dropcolumn(['damage_details']);
            $table->dropcolumn(['cb_number']);
             $table->foreignId('user_id')->constrained('Users')->onDelete('cascade');
            $table->enum('type', ['damaged', 'lost', 'maintenance'])->change();
            $table->text('description');
            $table->string('image_path')->nullable();
            $table->enum('status', ['pending', 'in_review', 'resolved'])->default('pending');
            $table->foreignId('booking_id')->constrained('bookings')->onDelete('cascade')->after('user_id');
            $table->string('set_number');
            $table->date('booking_date')->after('set_number');
            $table->string('booking_time_slot')->after('booking_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('equipment_reports', function (Blueprint $table) {
            // Add dropped columns back
            $table->enum('status', ['pending', 'in_review', 'resolved'])->default('pending');
            $table->date('incident_date')->nullable();
            $table->time('incident_time')->nullable();
            $table->string('location')->nullable();
            $table->string('sport_name')->nullable();
            $table->text('damage_details')->nullable();
            $table->json('images')->nullable();
            
            // Drop added columns
            $table->dropForeign(['booking_id']);
            $table->dropColumn('set_number');
            $table->dropColumn('booking_id');
            $table->dropColumn('booking_date');
            $table->dropColumn('booking_time_slot');
        });
    }
};
