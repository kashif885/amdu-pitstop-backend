<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('leaderboards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained('participants')->cascadeOnDelete();
            $table->foreignId('challenge_id')->constrained('challenges')->cascadeOnDelete();
            $table->unsignedSmallInteger('score')->default(0);
            $table->decimal('total_time', 8, 2)->default(0);
            $table->unsignedSmallInteger('rank')->nullable();
            $table->timestamps();
            $table->unique(['participant_id', 'challenge_id'], 'one_entry_per_challenge');
        });
    }
    public function down(): void {
        Schema::dropIfExists('leaderboards');
    }
};