<?php
/**
 * LoggerInterface 日志接口
 */
namespace BoxPHP\Core\Logger;

use Psr\Log\LoggerInterface as PsrLoggerInterface;

interface LoggerInterface extends PsrLoggerInterface
{
    public function channel(string $name): static;
    public function getChannels(): array;
}
