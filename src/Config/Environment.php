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
 * Environment 环境变量管理
 */
namespace BoxPHP\Core\Config;

class Environment
{
    protected string $root;
    protected array $env = [];

    public function __construct(string $root, array $env = [])
    {
        $this->root = $root;
        $this->env = array_merge($env, $_ENV);
    }

    /**
     * 获取环境变量
     */
    public function get(string $key, mixed $default = null, bool $cast = false): mixed
    {
        $value = null;
        $found = false;

        if (array_key_exists($key, $this->env)) {
            $value = $this->env[$key];
            $found = true;
        } elseif (($envValue = getenv($key)) !== false) {
            $value = $envValue;
            $found = true;
        }

        if (!$found) {
            return $default;
        }

        if ($cast) {
            if (is_numeric($value)) {
                return $value + 0;
            }
            if (strtolower($value) === 'true') return true;
            if (strtolower($value) === 'false') return false;
            if ($value === 'null') return null;
        }

        return $value;
    }

    /**
     * 设置环境变量
     */
    public function set(string $key, mixed $value): void
    {
        $this->env[$key] = $value;
    }

    /**
     * 检查环境变量是否存在
     */
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->env) || getenv($key) !== false;
    }

    /**
     * 获取根目录
     */
    public function rootPath(): string
    {
        return $this->root;
    }

    /**
     * 获取运行环境
     */
    public function getEnvironment(): string
    {
        return $this->get('APP_ENV', 'production');
    }

    /**
     * 是否是开发环境
     */
    public function isDevelopment(): bool
    {
        return $this->getEnvironment() === 'development';
    }

    /**
     * 是否是生产环境
     */
    public function isProduction(): bool
    {
        return $this->getEnvironment() === 'production';
    }

    /**
     * 是否开启调试
     */
    public function isDebug(): bool
    {
        return $this->get('APP_DEBUG', $this->isDevelopment());
    }

    /**
     * 加载 .env 文件
     */
    public function loadDotEnv(?string $file = null): void
    {
        $file = $file ?? $this->root . '/.env';

        if (!file_exists($file)) {
            return;
        }

        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach ($lines as $line) {
            // 跳过注释
            if (str_starts_with(trim($line), '#')) {
                continue;
            }

            // 解析 KEY=VALUE
            if (str_contains($line, '=')) {
                [$key, $value] = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);

                // 移除引号
                $value = trim($value, '"\'');

                if (!array_key_exists($key, $this->env)) {
                    $this->env[$key] = $value;
                }
            }
        }
    }
}