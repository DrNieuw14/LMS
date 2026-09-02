<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Hybrid Search and Recommendation Algorithm (HSRA).
 *
 * Combines two signals into one ranked list of courses a student isn't
 * enrolled in yet:
 *
 * - Content-based: Jaccard similarity between the words in a candidate
 *   course's title/description and the words across all courses the
 *   student is already enrolled in.
 * - Collaborative: how many of the student's "peers" (other students who
 *   share at least one enrolled course with them) are enrolled in the
 *   candidate course, normalized against the peer group's most-taken
 *   candidate.
 *
 * Both scores are 0..1; the final score is a weighted average. A course
 * only surfaces if it has at least one of the two signals — no signal at
 * all means nothing to recommend it on, so it's left out rather than
 * padded in with a 0 score to fill the list.
 */
class CourseRecommendationService
{
    private const CONTENT_WEIGHT = 0.5;

    private const COLLABORATIVE_WEIGHT = 0.5;

    /** @var string[] */
    private const STOPWORDS = [
        'the', 'a', 'an', 'and', 'or', 'of', 'to', 'in', 'on', 'for', 'with',
        'is', 'are', 'this', 'that', 'course', 'introduction', 'students',
        'will', 'their', 'its', 'as', 'by', 'be', 'an',
    ];

    public function recommend(User $student, int $limit = 5): Collection
    {
        $enrolledCourseIds = $student->coursesEnrolled()->pluck('courses.id');

        if ($enrolledCourseIds->isEmpty()) {
            return collect();
        }

        $candidates = Course::where('status', 'active')
            ->whereNotIn('id', $enrolledCourseIds)
            ->get();

        if ($candidates->isEmpty()) {
            return collect();
        }

        $enrolledCourses = Course::whereIn('id', $enrolledCourseIds)->get();
        $enrolledTokens = $this->tokenize(
            $enrolledCourses->pluck('title')->concat($enrolledCourses->pluck('description'))->implode(' ')
        );

        $peerIds = Enrollment::where('status', 'enrolled')
            ->whereIn('course_id', $enrolledCourseIds)
            ->where('student_id', '!=', $student->id)
            ->pluck('student_id')
            ->unique();

        $peerCourseCounts = $peerIds->isEmpty()
            ? collect()
            : Enrollment::where('status', 'enrolled')
                ->whereIn('student_id', $peerIds)
                ->whereIn('course_id', $candidates->pluck('id'))
                ->selectRaw('course_id, COUNT(*) as cnt')
                ->groupBy('course_id')
                ->pluck('cnt', 'course_id');

        $maxPeerCount = $peerCourseCounts->max() ?: 1;

        return $candidates
            ->map(function (Course $course) use ($enrolledTokens, $peerCourseCounts, $maxPeerCount) {
                $courseTokens = $this->tokenize($course->title.' '.$course->description);
                $contentScore = $this->jaccard($enrolledTokens, $courseTokens);

                $peerCount = (int) $peerCourseCounts->get($course->id, 0);
                $collaborativeScore = $peerCount / $maxPeerCount;

                return (object) [
                    'course' => $course,
                    'content_score' => round($contentScore, 3),
                    'collaborative_score' => round($collaborativeScore, 3),
                    'peer_count' => $peerCount,
                    'score' => round(self::CONTENT_WEIGHT * $contentScore + self::COLLABORATIVE_WEIGHT * $collaborativeScore, 3),
                ];
            })
            ->filter(fn ($result) => $result->score > 0)
            ->sortByDesc('score')
            ->take($limit)
            ->values();
    }

    /**
     * @return string[]
     */
    private function tokenize(string $text): array
    {
        $words = preg_split('/[^a-z0-9]+/i', strtolower($text)) ?: [];

        $words = array_filter($words, fn ($word) => strlen($word) > 2 && ! in_array($word, self::STOPWORDS, true));

        return array_values(array_unique($words));
    }

    /**
     * @param  string[]  $a
     * @param  string[]  $b
     */
    private function jaccard(array $a, array $b): float
    {
        if (empty($a) || empty($b)) {
            return 0.0;
        }

        $intersection = count(array_intersect($a, $b));
        $union = count(array_unique(array_merge($a, $b)));

        return $union > 0 ? $intersection / $union : 0.0;
    }
}
