<?php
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