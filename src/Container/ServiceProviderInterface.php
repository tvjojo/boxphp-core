<?php
/**
 * ServiceProvider 服务提供者接口
 */
namespace BoxPHP\Core\Container;

interface ServiceProviderInterface
{
    /**
     * 注册服务
     */
    public function register(BoxContainerInterface $container): void;
}