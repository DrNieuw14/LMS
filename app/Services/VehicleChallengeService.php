<?php

namespace App\Services;

use Illuminate\Support\Facades\Session;

/**
 * A small self-hosted image challenge shown after the Google reCAPTCHA
 * checkbox, so registration doesn't rely solely on Google's (currently
 * test-key) verification. Deliberately simple: pick every tile matching
 * the target vehicle type out of a shuffled grid. The answer lives only
 * in the session — never sent to the client — and is single-use, so a
 * failed or successful attempt always forces a fresh challenge next time.
 */
class VehicleChallengeService
{
    private const SESSION_KEY = 'vehicle_challenge';

    private const TARGET_TYPES = ['car', 'bus'];

    private const ALL_TYPES = ['car', 'bus', 'bicycle', 'motorcycle', 'airplane', 'boat', 'train'];

    private const GRID_SIZE = 6;

    private const CORRECT_COUNT = 2;

    /**
     * @return array{target: string, tiles: array<int, string>}
     */
    public function generate(): array
    {
        $target = self::TARGET_TYPES[array_rand(self::TARGET_TYPES)];

        $distractorPool = array_values(array_diff(self::ALL_TYPES, [$target]));
        shuffle($distractorPool);
        $distractors = array_slice($distractorPool, 0, self::GRID_SIZE - self::CORRECT_COUNT);

        $tiles = array_merge(array_fill(0, self::CORRECT_COUNT, $target), $distractors);
        shuffle($tiles);

        Session::put(self::SESSION_KEY, ['target' => $target, 'tiles' => $tiles]);

        return ['target' => $target, 'tiles' => $tiles];
    }

    /**
     * @param  array<int, int|string>  $selected  Tile indices the user clicked.
     */
    public function verify(array $selected): bool
    {
        $challenge = Session::pull(self::SESSION_KEY);

        if (! $challenge) {
            return false;
        }

        $correct = [];
        foreach ($challenge['tiles'] as $index => $type) {
            if ($type === $challenge['target']) {
                $correct[] = $index;
            }
        }

        $selected = array_map('intval', $selected);
        sort($selected);
        sort($correct);

        return $selected === $correct;
    }
}
