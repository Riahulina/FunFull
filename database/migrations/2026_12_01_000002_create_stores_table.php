<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('owner_name')->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('address')->nullable();
            $table->string('hours', 60)->nullable();
            $table->string('main_category', 60)->nullable();
            $table->text('description')->nullable();
            $table->string('logo')->nullable();
            // menunggu | aktif | ditolak | ditangguhkan
            $table->string('status', 20)->default('menunggu')->index();
            $table->string('status_reason')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->boolean('is_open')->default(true);
            $table->string('bank_name', 60)->nullable();
            $table->string('bank_account', 60)->nullable();
            $table->string('bank_holder', 120)->nullable();
            $table->json('notification_prefs')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};
