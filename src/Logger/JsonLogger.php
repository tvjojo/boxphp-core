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

namespace BoxPHP\Core\Logger;

use Psr\Log\AbstractLogger;

class JsonLogger extends AbstractLogger implements LoggerInterface
{
    private const SENSITIVE_KEYS = [
        'password', 'passwd', 'secret', 'token', 'authorization',
        'api_key', 'apikey', 'access_key', 'private_key',
    ];

    public function __construct(
        private string $directory,
        private string $channel = 'app',
        private string $level = 'debug',
        private string $application = 'boxphp'
    ) {
        $this->directory = rtrim($directory, '/\\');
        $this->level = strtolower($this->level);
        if (!is_dir($this->directory) && !mkdir($this->directory, 0750, true) && !is_dir($this->directory)) {
            throw new \RuntimeException('Unable to create log directory');
        }
    }

    public function log(mixed $level, string|\Stringable $message, array $context = []): void
    {
        $level = strtolower((string)$level);
        if (!$this->enabled($level)) {
            return;
        }

        $message = $this->interpolate((string)$message, $context);
        $payload = [
            'timestamp' => date('c'),
            'level' => $level,
            'channel' => $this->channel,
            'application' => $this->application,
            'message' => $message,
        ];
        $sanitized = $this->sanitize($context);
        if ($sanitized !== []) {
            $payload['context'] = $sanitized;
        }

        $line = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL;
        if (file_put_contents($this->filename(), $line, FILE_APPEND | LOCK_EX) === false) {
            throw new \RuntimeException('Unable to write log entry');
        }
    }

    public function channel(string $name): static
    {
        return new static($this->directory, $name, $this->level, $this->application);
    }

    public function getChannels(): array
    {
        return array_map(
            static fn(string $file): string => str_replace('-' . date('Y-m-d') . '.jsonl', '', basename($file)),
            glob($this->directory . '/*.jsonl') ?: []
        );
    }

    private function enabled(string $level): bool
    {
        $order = ['debug' => 0, 'info' => 1, 'notice' => 2, 'warning' => 3, 'error' => 4, 'critical' => 5, 'alert' => 6, 'emergency' => 7];
        return ($order[$level] ?? 0) >= ($order[$this->level] ?? 0);
    }

    private function filename(): string
    {
        return "{$this->directory}/{$this->channel}-" . date('Y-m-d') . '.jsonl';
    }

    private function interpolate(string $message, array $context): string
    {
        foreach ($context as $key => $value) {
            if (is_scalar($value) || $value instanceof \Stringable) {
                $message = str_replace('{' . $key . '}', (string)$value, $message);
            }
        }
        return $message;
    }

    private function sanitize(array $value): array
    {
        foreach ($value as $key => $item) {
            $normalizedKey = strtolower(preg_replace('/[^A-Za-z0-9]/', '_', (string)$key) ?? '');
            foreach (self::SENSITIVE_KEYS as $sensitiveKey) {
                if ($normalizedKey === $sensitiveKey || str_contains($normalizedKey, $sensitiveKey . '_') || str_contains($normalizedKey, '_' . $sensitiveKey)) {
                    $value[$key] = '[REDACTED]';
                    break;
                }
            }
            if (is_array($item)) {
                $value[$key] = $this->sanitize($item);
            }
        }

        return $value;
    }
}
