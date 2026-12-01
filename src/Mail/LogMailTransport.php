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

namespace BoxPHP\Core\Mail;

use Psr\Log\LoggerInterface;

final class LogMailTransport implements MailTransport
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    public function send(MailMessage $message): void
    {
        // 日志只记录投递元数据，绝不记录正文、链接或重置令牌。
        $this->logger->info('mail_queued', [
            'transport' => 'log',
            'recipient_hash' => hash('sha256', strtolower($message->to)),
            'subject' => $message->subject,
        ]);
    }
}
