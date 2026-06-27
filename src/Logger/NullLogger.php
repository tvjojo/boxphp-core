<?php
/**
 * NullLogger 空日志（用于测试）
 */
namespace BoxPHP\Core\Logger;

use Psr\Log\AbstractLogger;

class NullLogger extends AbstractLogger
{
    public function log(mixed $level, string|\Stringable $message, array $context = []): void
    {
        // 什么都不做
    }
}
