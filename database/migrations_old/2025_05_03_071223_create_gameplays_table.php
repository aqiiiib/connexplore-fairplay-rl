<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('gameplays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('creator_id')->constrained('users');
            $table->integer('max_players');
            $table->integer('current_players')->default(1); // Starts with 1 (creator)
            $table->enum('status', ['open', 'full', 'completed', 'cancelled'])->default('open');
            $table->timestamps();
        });

        Schema::create('gameplay_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gameplay_id')->constrained('gameplays')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('name')->constrained('users');
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamps();
            
            // Ensure a user can't join the same gameplay multiple times
            $table->unique(['gameplay_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        Schema::dropIfExists('gameplay_participants');
        Schema::dropIfExists('gameplays');
    }
};
