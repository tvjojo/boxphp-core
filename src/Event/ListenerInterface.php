<?php
/**
 * Listener 监听器接口
 */
namespace BoxPHP\Core\Event;

interface ListenerInterface
{
    /**
     * 处理事件
     */
    public function handle(EventInterface $event): void;
}