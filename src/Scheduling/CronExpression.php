<?php
/**
 * BoxPHP Framework
 *
 * Copyright 2026 BoxPHP
 * By tvjojo, asterhuang, 黄波涛; 5viv.com
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *     http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */

namespace BoxPHP\Core\Scheduling;

final class CronExpression
{
    private array $minutes;
    private array $hours;
    private array $daysOfMonth;
    private array $months;
    private array $daysOfWeek;
    private bool $dayOfMonthRestricted;
    private bool $dayOfWeekRestricted;

    public function __construct(string $expression)
    {
        $fields = preg_split('/\s+/', trim($expression), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($fields) !== 5) {
            throw new \InvalidArgumentException('Cron expression must contain five fields');
        }

        $this->minutes = $this->parseField($fields[0], 0, 59);
        $this->hours = $this->parseField($fields[1], 0, 23);
        $this->daysOfMonth = $this->parseField($fields[2], 1, 31);
        $this->months = $this->parseField($fields[3], 1, 12);
        $this->daysOfWeek = array_map(
            static fn(int $day): int => $day === 7 ? 0 : $day,
            $this->parseField($fields[4], 0, 7)
        );
        $this->dayOfMonthRestricted = $fields[2] !== '*';
        $this->dayOfWeekRestricted = $fields[4] !== '*';
    }

    public function isDue(\DateTimeInterface $time): bool
    {
        $dayMatches = $this->matchesDay($time);

        return in_array((int)$time->format('i'), $this->minutes, true)
            && in_array((int)$time->format('G'), $this->hours, true)
            && in_array((int)$time->format('n'), $this->months, true)
            && $dayMatches;
    }

    private function matchesDay(\DateTimeInterface $time): bool
    {
        $dom = in_array((int)$time->format('j'), $this->daysOfMonth, true);
        $dow = in_array((int)$time->format('w'), $this->daysOfWeek, true);

        if ($this->dayOfMonthRestricted && $this->dayOfWeekRestricted) {
            return $dom || $dow;
        }
        if ($this->dayOfMonthRestricted) {
            return $dom;
        }
        if ($this->dayOfWeekRestricted) {
            return $dow;
        }
        return true;
    }

    private function parseField(string $field, int $min, int $max): array
    {
        $values = [];
        foreach (explode(',', $field) as $part) {
            if ($part === '') {
                throw new \InvalidArgumentException('Cron field contains an empty entry');
            }

            [$range, $step] = array_pad(explode('/', $part, 2), 2, '1');
            if (!ctype_digit($step) || (int)$step < 1) {
                throw new \InvalidArgumentException('Cron step must be a positive integer');
            }

            if ($range === '*') {
                $start = $min;
                $end = $max;
            } else {
                [$start, $end] = array_pad(explode('-', $range, 2), 2, $range);
                if (!ctype_digit($start) || !ctype_digit($end)) {
                    throw new \InvalidArgumentException('Cron range values must be integers');
                }
                $start = (int)$start;
                $end = (int)$end;
            }

            if ($start < $min || $end > $max || $start > $end) {
                throw new \InvalidArgumentException('Cron value is outside the supported range');
            }

            for ($value = $start; $value <= $end; $value += (int)$step) {
                $values[$value] = true;
            }
        }

        return array_keys($values);
    }
}
