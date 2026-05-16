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
        Schema::create('monitors', function (Blueprint $table) {
            $table->id();
            $table->string('url', 2048)->unique();
            $table->unsignedTinyInteger('check_interval')->default(5);
            $table->unsignedTinyInteger('threshold')->default(3);
            $table->string('status')->default('pending')->index();
            $table->unsignedInteger('consecutive_failures')->default(0);
            $table->timestamp('last_checked_at')->nullable()->index();
            $table->decimal('uptime_percentage', 5, 2)->nullable();
            $table->timestamps();
            $table->index(['status', 'last_checked_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monitors');
    }
};