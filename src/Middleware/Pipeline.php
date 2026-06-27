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
 * Pipeline 中间件管道
 */
namespace BoxPHP\Core\Middleware;

class Pipeline
{
    /** @var array<MiddlewareInterface> */
    protected array $middlewares = [];

    /**
     * 添加中间件
     */
    public function pipe(MiddlewareInterface $middleware): static
    {
        $this->middlewares[] = $middleware;
        return $this;
    }

    /**
     * 批量添加中间件
     */
    public function pipeMany(array $middlewares): static
    {
        foreach ($middlewares as $middleware) {
            $this->pipe($middleware);
        }
        return $this;
    }

    /**
     * 执行管道
     * @param mixed $request 请求对象
     * @param callable $core 核心处理函数
     * @return mixed 响应对象
     */
    public function run(mixed $request, callable $core): mixed
    {
        $pipeline = $core;

        // 反向构建管道
        foreach (array_reverse($this->middlewares) as $middleware) {
            $pipeline = function (mixed $request) use ($middleware, $pipeline) {
                return $middleware->handle($request, $pipeline);
            };
        }

        return $pipeline($request);
    }

    /**
     * 获取中间件数量
     */
    public function count(): int
    {
        return count($this->middlewares);
    }

    /**
     * 清空中间件
     */
    public function clear(): void
    {
        $this->middlewares = [];
    }
}