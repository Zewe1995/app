<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;




// Migration 4: bot_commands table
return new class extends Migration {
    public function up(): void
    {
        Schema::create('bot_commands', function (Blueprint $table) {
            $table->id();
            $table->string('command');
            $table->string('handler_class');
            $table->text('description');
            $table->json('parameters')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('usage_count')->default(0);
            $table->timestamps();

            $table->unique('command');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_commands');
    }
};





