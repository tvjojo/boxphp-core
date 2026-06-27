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
 * EventDispatcher 事件分发器
 */
namespace BoxPHP\Core\Event;

use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\EventDispatcher\ListenerProviderInterface;
use Psr\EventDispatcher\StoppableEventInterface;

class EventDispatcher implements EventDispatcherInterface
{
    /** @var array<string, array<callable|ListenerInterface>> */
    protected array $listeners = [];

    /** @var array<string, int> 事件优先级 */
    protected array $priorities = [];

    /**
     * PSR-14 dispatch 方法
     */
    public function dispatch(object $event): object
    {
        $name = method_exists($event, 'getName') ? $event->getName() : get_class($event);
        
        $listeners = $this->listeners[$name] ?? [];

        foreach ($listeners as $listener) {
            if (method_exists($event, 'isPropagationStopped') && $event->isPropagationStopped()) {
                break;
            }

            $this->callListener($listener, $event);
        }

        return $event;
    }

    /**
     * 注册监听器
     * @param callable|ListenerInterface $listener
     * @param int $priority 优先级，数值越大越先执行
     */
    public function on(string $event, callable|ListenerInterface $listener, int $priority = 0): void
    {
        $this->listeners[$event][] = $listener;
        $this->priorities[$event][] = $priority;

        // 按优先级排序（稳定排序保持同优先级的插入顺序）
        $listeners = $this->listeners[$event];
        $priorities = $this->priorities[$event];
        $index = range(0, count($listeners) - 1);

        // 使用自定义排序保持稳定
        usort($index, function ($a, $b) use ($priorities) {
            return $priorities[$b] <=> $priorities[$a];
        });

        $this->listeners[$event] = array_map(fn($i) => $listeners[$i], $index);
        $this->priorities[$event] = array_map(fn($i) => $priorities[$i], $index);
    }

    /**
     * 注册一次性监听器
     */
    public function once(string $event, callable|ListenerInterface $listener, int $priority = 0): void
    {
        $wrapper = function (EventInterface $event) use ($listener, &$wrapper) {
            // 移除自身
            $this->off($event->getName(), $wrapper);
            // 执行监听器
            $this->callListener($listener, $event);
        };

        $this->on($event, $wrapper, $priority);
    }

    /**
     * 移除监听器
     */
    public function off(string $event, callable|ListenerInterface $listener): void
    {
        if (!isset($this->listeners[$event])) {
            return;
        }

        foreach ($this->listeners[$event] as $key => $registered) {
            if ($registered === $listener) {
                unset($this->listeners[$event][$key]);
                unset($this->priorities[$event][$key]);
                // 重新索引
                $this->listeners[$event] = array_values($this->listeners[$event]);
                $this->priorities[$event] = array_values($this->priorities[$event]);
                break;
            }
        }
    }

    /**
     * 触发事件
     */
    public function emit(string $event, mixed $data = null): EventInterface
    {
        $eventObj = is_string($event) ? new Event($event, $data) : $event;

        $listeners = $this->listeners[$eventObj->getName()] ?? [];

        foreach ($listeners as $listener) {
            if (method_exists($eventObj, 'isPropagationStopped') && $eventObj->isPropagationStopped()) {
                break;
            }

            $this->callListener($listener, $eventObj);
        }

        return $eventObj;
    }

    /**
     * 检查是否有监听器
     */
    public function hasListeners(string $event): bool
    {
        return !empty($this->listeners[$event]);
    }

    /**
     * 获取监听器数量
     */
    public function getListenerCount(string $event): int
    {
        return count($this->listeners[$event] ?? []);
    }

    /**
     * 获取所有事件名
     */
    public function getEventNames(): array
    {
        return array_keys($this->listeners);
    }

    /**
     * 清除所有监听器
     */
    public function clear(): void
    {
        $this->listeners = [];
        $this->priorities = [];
    }

    /**
     * 执行监听器
     */
    protected function callListener(callable|ListenerInterface $listener, EventInterface $event): void
    {
        if ($listener instanceof ListenerInterface) {
            $listener->handle($event);
        } else {
            $listener($event);
        }
    }
}