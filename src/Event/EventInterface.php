<?php
/**
 * Event 事件接口
 */
namespace BoxPHP\Core\Event;

interface EventInterface
{
    /**
     * 事件名称
     */
    public function getName(): string;

    /**
     * 获取事件数据
     */
    public function getData(): mixed;

    /**
     * 设置事件数据
     */
    public function setData(mixed $data): void;

    /**
     * 阻止后续监听器
     */
    public function stopPropagation(): void;

    /**
     * 是否已停止传播
     */
    public function isPropagationStopped(): bool;
}