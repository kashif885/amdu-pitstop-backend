<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('company');
            $table->string('email')->unique();
            $table->string('password');
            $table->enum('role', ['competitor', 'admin', 'vip'])->default('competitor');
            $table->string('badge_number')->unique();
            $table->string('qr_code')->unique();
            $table->rememberToken();
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('participants');
    }
};