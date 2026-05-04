<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('challenge_id')->constrained('challenges')->cascadeOnDelete();
            $table->text('text');
            $table->enum('type', ['find_the_fault', 'know_your_tires', 'general'])->default('general');
            $table->string('image_url')->nullable();
            $table->json('options');
            $table->string('correct_answer');
            $table->unsignedSmallInteger('time_limit')->default(30);
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('questions');
    }
};