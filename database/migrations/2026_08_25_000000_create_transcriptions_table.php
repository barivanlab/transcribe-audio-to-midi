<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transcriptions', function (Blueprint $table) {
            $table->id();
            $table->string('original_filename');
            $table->string('audio_path');
            $table->string('midi_path')->nullable();
            $table->string('musicxml_path')->nullable();
            $table->string('pdf_path')->nullable();
            $table->string('status')->default('processing'); // processing | done | error
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transcriptions');
    }
};
