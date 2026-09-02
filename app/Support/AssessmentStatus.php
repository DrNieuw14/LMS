<?php

namespace App\Support;

/**
 * The lifecycle every Assignment and Quiz/Exam moves through. 'draft' and
 * 'archived' are the only states stored/set manually (Assignment::status,
 * Quiz::status) — everything in between is computed from dates and
 * submission/grading state by each model's own lifecycleStatus(), since the
 * two models have different fields to compute it from.
 */
class AssessmentStatus
{
    public const META = [
        'draft' => ['icon' => '⚪', 'label' => 'Draft', 'badge' => 'bg-gray-100 text-gray-600'],
        'scheduled' => ['icon' => '🕒', 'label' => 'Scheduled', 'badge' => 'bg-amber-100 text-amber-700'],
        'ongoing' => ['icon' => '🟢', 'label' => 'Ongoing', 'badge' => 'bg-green-100 text-green-700'],
        'closed' => ['icon' => '⚫', 'label' => 'Closed', 'badge' => 'bg-gray-200 text-gray-700'],
        'grading' => ['icon' => '🟠', 'label' => 'Grading', 'badge' => 'bg-orange-100 text-orange-700'],
        'completed' => ['icon' => '✅', 'label' => 'Completed', 'badge' => 'bg-blue-100 text-blue-700'],
        'archived' => ['icon' => '📦', 'label' => 'Archived', 'badge' => 'bg-gray-100 text-gray-500'],
    ];

    public static function meta(string $status): array
    {
        return self::META[$status] ?? self::META['ongoing'];
    }
}
