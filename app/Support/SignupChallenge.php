<?php

namespace App\Support;

class SignupChallenge
{
    public const SESSION_ANSWER = 'signup_challenge_answer';

    public const SESSION_STARTED = 'signup_form_started_at';

    public const SESSION_QUESTION = 'signup_challenge_question';

    public static function issue(): array
    {
        $left = random_int(2, 9);
        $right = random_int(2, 9);

        session([
            self::SESSION_ANSWER => $left + $right,
            self::SESSION_QUESTION => $left.' + '.$right,
            self::SESSION_STARTED => now()->timestamp,
        ]);

        return [
            'question' => session(self::SESSION_QUESTION),
        ];
    }

    public static function question(): string
    {
        if (! session()->has(self::SESSION_ANSWER) || ! session()->has(self::SESSION_QUESTION)) {
            return self::issue()['question'];
        }

        return (string) session(self::SESSION_QUESTION);
    }

    public static function matches(mixed $answer): bool
    {
        if (! session()->has(self::SESSION_ANSWER)) {
            return false;
        }

        $expected = (int) session(self::SESSION_ANSWER);
        session()->forget([self::SESSION_ANSWER, self::SESSION_QUESTION]);

        return is_numeric($answer) && (int) $answer === $expected;
    }

    public static function startedTooSoon(): bool
    {
        $started = (int) session(self::SESSION_STARTED, 0);
        $minimum = max(0, (int) config('registration.min_form_seconds', 3));

        if ($started <= 0) {
            return true;
        }

        return (now()->timestamp - $started) < $minimum;
    }
}
