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

final class MailMessage
{
    public function __construct(
        public readonly string $to,
        public readonly string $subject,
        public readonly string $textBody,
        public readonly ?string $htmlBody = null,
        public readonly string $replyTo = ''
    ) {
        if (filter_var($this->to, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException('Mail recipient is invalid');
        }
        if (trim($this->subject) === '' || mb_strlen($this->subject) > 200) {
            throw new \InvalidArgumentException('Mail subject must contain 1 to 200 characters');
        }
        if ($this->textBody === '') {
            throw new \InvalidArgumentException('Mail text body is required');
        }
        if ($this->replyTo !== '' && filter_var($this->replyTo, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException('Mail reply-to address is invalid');
        }
        if (preg_match('/[\r\n]/', $this->to . $this->subject . $this->replyTo) === 1) {
            throw new \InvalidArgumentException('Mail headers must not contain line breaks');
        }
    }
}
