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
 * Container 服务容器
 */
namespace BoxPHP\Core\Container;

class Container implements BoxContainerInterface, \ArrayAccess
{
    /** @var array 服务定义 */
    protected array $bindings = [];

    /** @var array 单例实例 */
    protected array $instances = [];

    /** @var array 已解析的服务 */
    protected array $resolved = [];

    /** @var array 解析栈 (检测循环依赖) */
    protected array $buildStack = [];

    /**
     * PSR-11 get 方法
     */
    public function get(string $id): mixed
    {
        return $this->make($id);
    }

    /**
     * PSR-11 has 方法
     */
    public function has(string $id): bool
    {
        return isset($this->bindings[$id]) || isset($this->instances[$id]);
    }

    /**
     * {@inheritdoc}
     */
    public function bind(string $id, mixed $concrete, bool $shared = false): void
    {
        $this->bindings[$id] = [
            'concrete' => $concrete,
            'shared'   => $shared,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function singleton(string $id, mixed $concrete): void
    {
        $this->bind($id, $concrete, true);
    }

    /**
     * {@inheritdoc}
     */
    public function instance(string $id, mixed $instance): void
    {
        $this->instances[$id] = $instance;
        $this->resolved[$id] = true;
    }

    /**
     * {@inheritdoc}
     */
    public function make(string $id): mixed
    {
        return $this->resolve($id);
    }

    /**
     * {@inheritdoc}
     */
    public function makeWith(string $id, array $parameters = []): mixed
    {
        return $this->resolve($id, $parameters);
    }

    /**
     * {@inheritdoc}
     */
    public function addShared(string $id, mixed $instance): void
    {
        $this->instances[$id] = $instance;
        $this->resolved[$id] = true;
    }

    /**
     * 解析服务
     */
    protected function resolve(string $id, array $parameters = []): mixed
    {
        // 已有实例
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }

        // 单例已解析
        if (isset($this->resolved[$id]) && $this->isShared($id)) {
            return $this->resolved[$id];
        }

        // 循环依赖检测
        if (in_array($id, $this->buildStack)) {
            throw new \RuntimeException("Circular dependency detected: {$id}");
        }

        $this->buildStack[] = $id;

        try {
            $concrete = $this->getConcrete($id);
            $result = $this->build($concrete, $parameters);

            // 单例缓存
            if ($this->isShared($id)) {
                $this->instances[$id] = $result;
            }

            $this->resolved[$id] = true;

            array_pop($this->buildStack);

            return $result;
        } catch (\Throwable $e) {
            array_pop($this->buildStack);
            throw $e;
        }
    }

    /**
     * 获取具体实现
     */
    protected function getConcrete(string $id): mixed
    {
        if (!isset($this->bindings[$id])) {
            // 没有绑定，直接返回类名
            return $id;
        }

        return $this->bindings[$id]['concrete'];
    }

    /**
     * 检查是否是单例
     */
    protected function isShared(string $id): bool
    {
        return isset($this->bindings[$id]['shared']) && $this->bindings[$id]['shared'];
    }

    /**
     * 构建实例
     */
    protected function build(mixed $concrete, array $parameters = []): mixed
    {
        // 如果是闭包，执行（必须在 is_object 之前，因为 Closure 也是 object）
        if ($concrete instanceof \Closure) {
            return $concrete($this, $parameters);
        }

        // 如果是实例，直接返回
        if (is_object($concrete)) {
            return $concrete;
        }

        // 如果是类名，反射创建
        if (is_string($concrete) && class_exists($concrete)) {
            return $this->buildClass($concrete, $parameters);
        }

        throw new \RuntimeException("Cannot resolve: " . (is_string($concrete) ? $concrete : gettype($concrete)));
    }

    /**
     * 通过反射构建类
     */
    protected function buildClass(string $className, array $parameters = []): object
    {
        $reflector = new \ReflectionClass($className);

        if (!$reflector->isInstantiable()) {
            throw new \RuntimeException("Class {$className} is not instantiable");
        }

        $constructor = $reflector->getConstructor();

        if ($constructor === null) {
            return new $className();
        }

        $dependencies = $constructor->getParameters();
        $resolved = [];

        foreach ($dependencies as $param) {
            $name = $param->getName();

            // 优先使用传入的参数
            if (array_key_exists($name, $parameters)) {
                $resolved[] = $parameters[$name];
                continue;
            }

            // 检查类型提示
            $type = $param->getType();
            if ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
                $resolved[] = $this->make($type->getName());
                continue;
            }

            // 有默认值
            if ($param->isDefaultValueAvailable()) {
                $resolved[] = $param->getDefaultValue();
                continue;
            }

            throw new \RuntimeException("Cannot resolve parameter \${$name} of {$className}");
        }

        return $reflector->newInstanceArgs($resolved);
    }

    /**
     * 注册服务提供者
     */
    public function register(ServiceProviderInterface $provider): void
    {
        $provider->register($this);
    }

    /**
     * 批量注册服务提供者
     */
    public function registerAll(array $providers): void
    {
        foreach ($providers as $provider) {
            $this->register($provider);
        }
    }

    /**
     * 删除绑定
     */
    public function forget(string $id): void
    {
        unset($this->bindings[$id], $this->instances[$id], $this->resolved[$id]);
    }

    // ===== ArrayAccess =====

    public function offsetExists(mixed $offset): bool
    {
        return $this->has($offset);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->make($offset);
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->bind($offset, $value);
    }

    public function offsetUnset(mixed $offset): void
    {
        $this->forget($offset);
    }
}