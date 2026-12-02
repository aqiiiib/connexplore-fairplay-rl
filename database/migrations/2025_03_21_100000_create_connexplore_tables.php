<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Clean, single migration for all ConneXplore tables.
 *
 * It replaces the original step-by-step migrations (kept in database/migrations_old),
 * which could not run on a fresh database: some edited tables that did not exist
 * yet, created the same table twice, or dropped columns that were never added.
 * The columns below match what the models and controllers actually use.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Extra columns on the default users table
        Schema::table('users', function (Blueprint $table) {
            $table->text('bio')->nullable();
            $table->text('interests')->nullable();
            $table->string('otp')->nullable();
            $table->timestamp('otp_verified_at')->nullable();
        });

        Schema::create('approved_emails', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->timestamps();
        });

        Schema::create('email_verifications', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('otp');
            $table->timestamp('expires_at');
            $table->timestamps();
        });

        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('bio')->nullable();
            $table->text('interests')->nullable();
            $table->timestamps();
        });

        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('branch');
            $table->timestamps();
        });

        Schema::create('sports', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('max_players');
            $table->string('min_players');
            $table->string('image')->nullable();
            $table->foreignId('location_id')->constrained('locations')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('sport_id')->constrained('sports')->cascadeOnDelete();
            $table->foreignId('location_id')->constrained('locations')->cascadeOnDelete();
            $table->integer('set');
            $table->string('image')->nullable();
            $table->string('availability_status')->default('new');
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('user_name')->nullable();
            $table->string('cbnumber');
            $table->foreignId('sport_id')->constrained('sports')->cascadeOnDelete();
            $table->string('sport_name')->nullable();
            $table->foreignId('location_id')->constrained('locations')->cascadeOnDelete();
            $table->string('location_name')->nullable();
            $table->date('date');
            $table->string('time_slot');
            $table->integer('set_number')->nullable();
            $table->timestamps();
        });

        Schema::create('reserved_equipment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->integer('set');
            $table->string('time_slot');
            $table->date('date');
            $table->timestamps();
            $table->unique(['equipment_id', 'time_slot', 'booking_id', 'set']);
        });

        Schema::create('equipment_damage_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $table->string('set_number');
            $table->date('booking_date');
            $table->string('booking_time_slot');
            $table->string('type')->default('damaged');
            $table->text('description');
            $table->string('image_path')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('user_equipment_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('user_name');
            $table->string('cb_number');
            $table->date('incident_date');
            $table->time('incident_time');
            $table->date('reported_on');
            $table->string('location');
            $table->string('sport_name');
            $table->string('equipment_name');
            $table->text('loss_description');
            $table->string('image')->nullable();
            $table->timestamps();
        });

        Schema::create('gameplays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('creator_id')->constrained('users');
            $table->integer('max_players');
            $table->integer('current_players')->default(1);
            $table->string('status')->default('open'); // open, full, completed, cancelled
            $table->timestamps();
        });

        Schema::create('gameplay_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gameplay_id')->constrained('gameplays')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamps();
            $table->unique(['gameplay_id', 'user_id']);
        });

        Schema::create('booking_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('rating'); // 1-5 stars
            $table->text('comments')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'booking_feedback', 'gameplay_participants', 'gameplays', 'user_equipment_reports',
            'equipment_damage_reports', 'reserved_equipment', 'bookings', 'equipment', 'sports',
            'locations', 'user_profiles', 'email_verifications', 'approved_emails',
        ] as $name) {
            Schema::dropIfExists($name);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['bio', 'interests', 'otp', 'otp_verified_at']);
        });
    }
};
