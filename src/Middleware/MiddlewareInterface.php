<?php
/**
 * Middleware 接口
 */
namespace BoxPHP\Core\Middleware;

interface MiddlewareInterface
{
    /**
     * 处理请求
     * @param mixed $request 请求对象
     * @param callable $next 下一个中间件
     * @return mixed 响应对象
     */
    public function handle(mixed $request, callable $next): mixed;
}