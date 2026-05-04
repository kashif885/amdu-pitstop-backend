<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained('participants')->cascadeOnDelete();
            $table->foreignId('challenge_id')->constrained('challenges')->cascadeOnDelete();
            $table->json('answers');
            $table->unsignedSmallInteger('score')->default(0);
            $table->decimal('time_taken', 8, 2)->default(0);
            $table->timestamps();
            $table->unique(['participant_id', 'challenge_id'], 'one_attempt_per_challenge');
        });
    }
    public function down(): void {
        Schema::dropIfExists('attempts');
    }
};