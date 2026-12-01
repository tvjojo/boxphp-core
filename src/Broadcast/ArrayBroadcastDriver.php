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

namespace BoxPHP\Core\Broadcast;

final class ArrayBroadcastDriver implements BroadcastDriver
{
    /** @var list<array{channel:string,payload:array}> */
    private array $events = [];

    public function publish(string $channel, array $payload): void
    {
        if (!preg_match('/^[A-Za-z0-9_.:-]{1,192}$/D', $channel)) {
            throw new \InvalidArgumentException('Broadcast channel name is invalid');
        }
        $this->events[] = ['channel' => $channel, 'payload' => $payload];
    }

    /** @return list<array{channel:string,payload:array}> */
    public function events(): array
    {
        return $this->events;
    }

    public function clear(): void
    {
        $this->events = [];
    }
}
