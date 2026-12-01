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

final class Schedule
{
    /** @var array<string, array{expression:CronExpression, callback:callable}> */
    private array $jobs = [];

    public function add(string $name, string $expression, callable $callback): void
    {
        if (preg_match('/^[a-z][a-z0-9_.:-]{1,99}$/D', $name) !== 1) {
            throw new \InvalidArgumentException('Schedule job name is invalid');
        }
        if (isset($this->jobs[$name])) {
            throw new \InvalidArgumentException("Duplicate schedule job: {$name}");
        }

        $this->jobs[$name] = [
            'expression' => new CronExpression($expression),
            'callback' => $callback,
        ];
    }

    public function everyMinute(string $name, callable $callback): void
    {
        $this->add($name, '* * * * *', $callback);
    }

    public function daily(string $name, callable $callback, int $hour = 0, int $minute = 0): void
    {
        if ($hour < 0 || $hour > 23 || $minute < 0 || $minute > 59) {
            throw new \InvalidArgumentException('Daily schedule time is outside the supported range');
        }
        $this->add($name, "{$minute} {$hour} * * *", $callback);
    }

    /** @return list<string> */
    public function dueNames(\DateTimeInterface $now): array
    {
        $due = [];
        foreach ($this->jobs as $name => $job) {
            if ($job['expression']->isDue($now)) {
                $due[] = $name;
            }
        }
        return $due;
    }

    /** @return int number of executed jobs */
    public function run(\DateTimeInterface $now, ?ScheduleLockStore $locks = null): int
    {
        $locks ??= new NullScheduleLockStore();
        $executed = 0;

        foreach ($this->dueNames($now) as $name) {
            $lock = $name . ':' . $now->format('YmdHi');
            if (!$locks->acquire($lock, 300)) {
                continue;
            }

            try {
                ($this->jobs[$name]['callback'])($now);
                $executed++;
            } finally {
                $locks->release($lock);
            }
        }

        return $executed;
    }
}
