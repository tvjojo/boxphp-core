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

final class SendmailTransport implements MailTransport
{
    public function __construct(
        private string $fromAddress,
        private string $fromName = 'BoxPHP'
    ) {
        if (filter_var($this->fromAddress, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException('Sendmail from address is invalid');
        }
    }

    public function send(MailMessage $message): void
    {
        $from = sprintf('%s <%s>', $this->quoteName($this->fromName), $this->fromAddress);
        $headers = [
            'From' => $from,
            'Reply-To' => $message->replyTo,
            'MIME-Version' => '1.0',
        ];

        if ($message->htmlBody !== null) {
            $boundary = 'boxphp-' . bin2hex(random_bytes(12));
            $headers['Content-Type'] = "multipart/alternative; boundary=\"{$boundary}\"";
            $body = "--{$boundary}\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n"
                . $message->textBody . "\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n"
                . $message->htmlBody . "\r\n"
                . "--{$boundary}--\r\n";
        } else {
            $headers['Content-Type'] = 'text/plain; charset=UTF-8';
            $body = $message->textBody;
        }

        $headerLines = '';
        foreach ($headers as $name => $value) {
            if ($value !== '') {
                $headerLines .= $name . ': ' . $value . "\r\n";
            }
        }

        if (!@mail($message->to, $message->subject, $body, rtrim($headerLines, "\r\n"))) {
            throw new \RuntimeException('Mail transport rejected the message');
        }
    }

    private function quoteName(string $name): string
    {
        return '"' . str_replace(['\\', '"'], ['\\\\', '\"'], $name) . '"';
    }
}
