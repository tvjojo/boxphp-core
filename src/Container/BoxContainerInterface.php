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
 * Container 服务容器接口
 */
namespace BoxPHP\Core\Container;

use Psr\Container\ContainerInterface;

interface BoxContainerInterface extends ContainerInterface
{
    /**
     * 绑定服务
     * @param string $id 服务标识
     * @param mixed $concrete 具体实现 (类名、闭包或实例)
     * @param bool $shared 是否单例
     */
    public function bind(string $id, mixed $concrete, bool $shared = false): void;

    /**
     * 注册单例
     */
    public function singleton(string $id, mixed $concrete): void;

    /**
     * 注册实例
     */
    public function instance(string $id, mixed $instance): void;

    /**
     * 解析服务 (如果不存在则创建)
     */
    public function make(string $id): mixed;

    /**
     * 带参数解析
     */
    public function makeWith(string $id, array $parameters = []): mixed;

    /**
     * 检查服务是否已注册
     */
    public function has(string $id): bool;

    /**
     * 绑定共享实例
     */
    public function addShared(string $id, mixed $instance): void;
}