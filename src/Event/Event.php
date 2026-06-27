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

/**
 * Event 事件类
 */
namespace BoxPHP\Core\Event;

class Event implements EventInterface
{
    protected string $name;
    protected mixed $data;
    protected bool $propagationStopped = false;
    protected array $params = [];

    public function __construct(string $name, mixed $data = null)
    {
        $this->name = $name;
        $this->data = $data;
    }

    public function getName(): string { return $this->name; }
    public function getData(): mixed { return $this->data; }
    public function setData(mixed $data): void { $this->data = $data; }
    public function stopPropagation(): void { $this->propagationStopped = true; }
    public function isPropagationStopped(): bool { return $this->propagationStopped; }

    public function setParam(string $key, mixed $value): void
    {
        $this->params[$key] = $value;
    }

    public function getParam(string $key, mixed $default = null): mixed
    {
        return $this->params[$key] ?? $default;
    }

    public function setParams(array $params): void
    {
        $this->params = array_merge($this->params, $params);
    }

    public static function create(string $name, mixed $data = null): static
    {
        return new static($name, $data);
    }
}