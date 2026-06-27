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
 * Config 接口
 */
namespace BoxPHP\Core\Config;

interface ConfigInterface
{
    /**
     * 获取配置项
     * @param string $key 点分隔的键名 (如 'database.host')
     * @param mixed $default 默认值
     */
    public function get(string $key, mixed $default = null): mixed;

    /**
     * 设置配置项
     */
    public function set(string $key, mixed $value): void;

    /**
     * 批量设置
     */
    public function setMany(array $items): void;

    /**
     * 检查配置是否存在
     */
    public function has(string $key): bool;

    /**
     * 获取所有配置
     */
    public function all(): array;

    /**
     * 获取配置命名空间
     */
    public function getNamespace(string $namespace): array;
}