<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cron_manager_crons', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('position')->default(0);
            $table->string('schedule');
            $table->text('command');
            $table->string('comment')->nullable();
            $table->timestamps();

            $table->index('position');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cron_manager_crons');
    }
};