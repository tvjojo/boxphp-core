<?php
/**
 * Config 接口
 */
namespace BoxPHP\Core\Config;

interface ConfigInterface
{
    /**
     * 获取配置项
     * @param string $key 点分隔的键名 (如 'database.host')
     * @param mixed $default 默认值
     */
    public function get(string $key, mixed $default = null): mixed;

    /**
     * 设置配置项
     */
    public function set(string $key, mixed $value): void;

    /**
     * 批量设置
     */
    public function setMany(array $items): void;

    /**
     * 检查配置是否存在
     */
    public function has(string $key): bool;

    /**
     * 获取所有配置
     */
    public function all(): array;

    /**
     * 获取配置命名空间
     */
    public function getNamespace(string $namespace): array;
}