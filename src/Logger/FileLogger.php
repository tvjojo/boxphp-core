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
 * FileLogger 文件日志
 */
namespace BoxPHP\Core\Logger;

use Psr\Log\AbstractLogger;
use Psr\Log\LogLevel;

class FileLogger extends AbstractLogger implements LoggerInterface
{
    protected string $directory;
    protected string $channel;
    protected int $level;

    protected array $levels = [
        'debug' => 0,
        'info' => 1,
        'notice' => 2,
        'warning' => 3,
        'error' => 4,
        'critical' => 5,
        'alert' => 6,
        'emergency' => 7,
    ];

    public function __construct(string $directory, string $channel = 'app', string $level = 'debug')
    {
        $this->directory = rtrim($directory, '/\\');
        $this->channel = $channel;
        $level = strtolower($level);
        $this->level = $this->levels[$level] ?? 0;

        if (!is_dir($this->directory)) {
            mkdir($this->directory, 0755, true);
        }
    }

    public function log(mixed $level, string|\Stringable $message, array $context = []): void
    {
        $level = strtolower((string)$level);
        $levelNum = $this->levels[$level] ?? 0;

        if ($levelNum < $this->level) {
            return;
        }

        $message = $this->interpolate($message, $context);
        $timestamp = date('Y-m-d H:i:s');
        $extra = !empty($context) ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';
        $line = "[{$timestamp}] [{$level}] [{$this->channel}] {$message}{$extra}" . PHP_EOL;

        $filename = $this->getFilename();
        file_put_contents($filename, $line, FILE_APPEND | LOCK_EX);
    }

    public function channel(string $name): static
    {
        return new static($this->directory, $name, array_search($this->level, $this->levels) ?: 'debug');
    }

    public function getChannels(): array
    {
        $channels = [];
        $files = glob($this->directory . '/*.log');
        foreach ($files as $file) {
            $channels[] = basename($file, '.log');
        }
        return $channels;
    }

    protected function getFilename(): string
    {
        $date = date('Y-m-d');
        return "{$this->directory}/{$this->channel}-{$date}.log";
    }

    protected function interpolate(string $message, array $context): string
    {
        $replace = [];
        foreach ($context as $key => $val) {
            if (is_string($val) || (is_object($val) && method_exists($val, '__toString'))) {
                $replace["{{$key}}"] = (string)$val;
            }
        }
        return strtr($message, $replace);
    }
}
