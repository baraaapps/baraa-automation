<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * Minimal cron parser — supports *, lists, ranges and steps
 * (e.g. every 15 minutes) for minute/hour/day-of-month/month/day-of-week.
 * nextRun() searches forward minute-by-minute (cap 366 days).
 * Pure and unit-testable.
 */
class CronParser
{
    public function nextRun(string $cron, string $timezone = 'Asia/Riyadh', ?DateTimeImmutable $from = null): DateTimeImmutable
    {
        $parts = preg_split('/\s+/', trim($cron));

        if (count($parts) !== 5) {
            throw new InvalidArgumentException("Invalid cron expression: expected 5 fields, got ".count($parts).".");
        }

        [$minute, $hour, $dom, $month, $dow] = array_map(
            fn (string $field, int $min, int $max) => $this->parseField($field, $min, $max),
            $parts,
            [0, 0, 1, 1, 0],
            [59, 23, 31, 12, 7],
        );

        // Cron DOW 7 == Sunday (0).
        if (in_array(7, $dow, true)) {
            $dow[] = 0;
            $dow = array_values(array_unique($dow));
        }

        $tz = new DateTimeZone($timezone);
        $base = ($from ?? new DateTimeImmutable('now', $tz))->setTimezone($tz);

        // Start strictly after $from, aligned to the next whole minute.
        $next = $base->modify('+1 minute');
        $cursor = $next->setTime((int) $next->format('H'), (int) $next->format('i'), 0);

        $limit = 366 * 24 * 60;

        for ($i = 0; $i < $limit; $i++) {
            $m = (int) $cursor->format('i');
            $h = (int) $cursor->format('H');
            $d = (int) $cursor->format('j');
            $mo = (int) $cursor->format('n');
            $w = (int) $cursor->format('w');

            $domMatch = in_array($d, $dom, true);
            $dowMatch = in_array($w, $dow, true);

            // Classic cron semantics: DOM and DOW are OR-ed when both are
            // restricted; when one is "*", the other decides alone.
            $domRestricted = count($dom) < 31;
            $dowRestricted = count($dow) < 7;
            $dayMatch = $domRestricted && $dowRestricted
                ? ($domMatch || $dowMatch)
                : ($domMatch && $dowMatch);

            if (in_array($m, $minute, true)
                && in_array($h, $hour, true)
                && in_array($mo, $month, true)
                && $dayMatch
            ) {
                return $cursor;
            }

            $cursor = $cursor->modify('+1 minute');
        }

        throw new InvalidArgumentException('No next run found within 366 days for cron: '.$cron);
    }

    /** Parse one cron field into the sorted list of allowed values. */
    protected function parseField(string $field, int $min, int $max): array
    {
        $values = [];

        foreach (explode(',', $field) as $segment) {
            $segment = trim($segment);

            if ($segment === '') {
                throw new InvalidArgumentException("Invalid cron field: empty segment in '{$field}'.");
            }

            $step = 1;

            if (str_contains($segment, '/')) {
                [$segment, $stepPart] = explode('/', $segment, 2);

                if (! ctype_digit($stepPart) || (int) $stepPart < 1) {
                    throw new InvalidArgumentException("Invalid cron step in '{$field}'.");
                }

                $step = (int) $stepPart;
            }

            if ($segment === '*') {
                $rangeStart = $min;
                $rangeEnd = $max;
            } elseif (str_contains($segment, '-')) {
                [$rangeStart, $rangeEnd] = explode('-', $segment, 2);

                if (! ctype_digit($rangeStart) || ! ctype_digit($rangeEnd)) {
                    throw new InvalidArgumentException("Invalid cron range in '{$field}'.");
                }

                $rangeStart = (int) $rangeStart;
                $rangeEnd = (int) $rangeEnd;
            } elseif (ctype_digit($segment)) {
                $rangeStart = $rangeEnd = (int) $segment;
            } else {
                throw new InvalidArgumentException("Invalid cron field value: '{$field}'.");
            }

            if ($rangeStart < $min || $rangeEnd > $max || $rangeStart > $rangeEnd) {
                throw new InvalidArgumentException("Cron field '{$field}' out of range {$min}-{$max}.");
            }

            for ($v = $rangeStart; $v <= $rangeEnd; $v += $step) {
                $values[] = $v;
            }
        }

        $values = array_values(array_unique($values));
        sort($values);

        return $values;
    }
}
