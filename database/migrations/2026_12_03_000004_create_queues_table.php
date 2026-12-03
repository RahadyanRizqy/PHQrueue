<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->unique()->constrained('parents')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->unsignedInteger('queue_number');
            $table->string('formatted_number', 10);
            $table->string('ticket_image_path')->nullable();
            $table->timestamp('scanned_at');
            $table->timestamps();

            $table->unique(['class_id', 'queue_number'], 'queues_class_number_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queues');
    }
};
