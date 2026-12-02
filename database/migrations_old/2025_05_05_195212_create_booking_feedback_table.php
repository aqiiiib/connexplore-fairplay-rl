<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('booking_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->integer('rating')->unsigned(); // Stores 1-5 star rating
            $table->text('comments')->nullable(); // Optional feedback text
            $table->timestamps();
            
            // Ensure one feedback per booking
            $table->unique(['booking_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('booking_feedback');
    }
};