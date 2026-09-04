<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssignmentAttachment extends Model
{
    protected $fillable = ['assignment_id', 'uploaded_by', 'title', 'file_path', 'size'];

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function humanSize(): string
    {
        if (! $this->size) {
            return '';
        }

        return $this->size >= 1048576
            ? round($this->size / 1048576, 1).' MB'
            : round($this->size / 1024).' KB';
    }
}
