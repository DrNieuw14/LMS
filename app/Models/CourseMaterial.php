<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseMaterial extends Model
{
    public const TYPES = ['lesson', 'file', 'video', 'presentation'];

    protected $fillable = [
        'course_id', 'course_module_id', 'title', 'type', 'description', 'file_path', 'file_type',
        'external_url', 'section_label', 'sort_order', 'uploaded_by',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
