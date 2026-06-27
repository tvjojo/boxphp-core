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
 * Config 配置仓库
 */
namespace BoxPHP\Core\Config;

class ConfigRepository implements ConfigInterface
{
    /** @var array 配置数据 */
    protected array $config = [];

    /** @var array 缓存的命名空间 */
    protected array $cache = [];

    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    /**
     * {@inheritdoc}
     */
    public function get(string $key, mixed $default = null): mixed
    {
        // 检查缓存
        if (array_key_exists($key, $this->cache)) {
            return $this->cache[$key];
        }

        // 解析点分隔的键
        $keys = explode('.', $key);
        $value = $this->config;

        foreach ($keys as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        // 缓存结果
        $this->cache[$key] = $value;

        return $value;
    }

    /**
     * {@inheritdoc}
     */
    public function set(string $key, mixed $value): void
    {
        $keys = explode('.', $key);
        $config = &$this->config;

        foreach ($keys as $i => $segment) {
            if ($i === count($keys) - 1) {
                $config[$segment] = $value;
            } else {
                if (!isset($config[$segment]) || !is_array($config[$segment])) {
                    $config[$segment] = [];
                }
                $config = &$config[$segment];
            }
        }

        // 清除缓存
        unset($this->cache[$key]);
    }

    /**
     * {@inheritdoc}
     */
    public function setMany(array $items): void
    {
        foreach ($items as $key => $value) {
            $this->set($key, $value);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function has(string $key): bool
    {
        return $this->get($key) !== null;
    }

    /**
     * {@inheritdoc}
     */
    public function all(): array
    {
        return $this->config;
    }

    /**
     * {@inheritdoc}
     */
    public function getNamespace(string $namespace): array
    {
        $result = [];
        $prefix = $namespace . '.';

        foreach ($this->config as $key => $value) {
            if (str_starts_with($key, $prefix)) {
                $result[substr($key, strlen($prefix))] = $value;
            }
        }

        // 也检查嵌套数组
        $keys = explode('.', $namespace);
        $value = $this->config;
        foreach ($keys as $segment) {
            if (!isset($value[$segment]) || !is_array($value[$segment])) {
                return $result;
            }
            $value = $value[$segment];
        }

        return array_merge($result, $value);
    }

    public function forget(string $key): void
    {
        $keys = explode('.', $key);
        $config = &$this->config;

        foreach ($keys as $i => $segment) {
            if ($i === count($keys) - 1) {
                unset($config[$segment]);
            } else {
                if (!isset($config[$segment]) || !is_array($config[$segment])) {
                    return;
                }
                $config = &$config[$segment];
            }
        }

        unset($this->cache[$key]);
    }

    public function merge(array $data): void
    {
        $this->config = array_replace_recursive($this->config, $data);
        $this->cache = [];
    }

    /**
     * 从文件加载配置
     */
    public function loadFile(string $file): void
    {
        if (!file_exists($file)) {
            throw new \RuntimeException("Config file not found: {$file}");
        }

        $config = require $file;
        if (is_array($config)) {
            $this->config = array_replace_recursive($this->config, $config);
            $this->cache = [];
        }
    }

    /**
     * 从目录加载配置
     */
    public function loadDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $files = glob($directory . '/*.php');
        foreach ($files as $file) {
            $this->loadFile($file);
        }
    }

    /**
     * 从环境变量加载配置
     */
    public function loadEnv(string $prefix = 'BOX_'): void
    {
        foreach ($_ENV as $key => $value) {
            if (str_starts_with($key, $prefix)) {
                $configKey = strtolower(str_replace($prefix, '', $key));
                $this->set($configKey, $value);
            }
        }
    }
}