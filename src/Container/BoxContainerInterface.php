<?php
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