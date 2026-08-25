<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transcription extends Model
{
    protected $fillable = [
        'original_filename',
        'audio_path',
        'midi_path',
        'musicxml_path',
        'pdf_path',
        'status',
        'error_message',
    ];

    public function getIsReadyAttribute(): bool
    {
        return $this->status === 'done';
    }

    public function getHasErrorAttribute(): bool
    {
        return $this->status === 'error';
    }
}
