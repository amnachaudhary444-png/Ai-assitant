<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assistants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('system_prompt')->nullable();
            $table->string('tone')->default('friendly');
            $table->decimal('temperature', 3, 2)->default(1.00);
            $table->unsignedInteger('max_tokens')->default(1024);
            $table->string('effort')->default('medium');
            $table->string('model')->nullable();
            $table->string('status')->default('draft');
            $table->json('published_config')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assistants');
    }
};
