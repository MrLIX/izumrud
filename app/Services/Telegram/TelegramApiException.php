<?php

namespace App\Services\Telegram;

use RuntimeException;

class TelegramApiException extends RuntimeException
{
    public function __construct(string $message, public readonly int $httpStatus = 0, public readonly ?int $retryAfter = null)
    {
        parent::__construct($message, $httpStatus);
    }

    /** 4xx кроме 429 — повтор не поможет (неверный chat_id, бот заблокирован и т.п.). */
    public function isPermanent(): bool
    {
        return $this->httpStatus >= 400 && $this->httpStatus < 500 && $this->httpStatus !== 429;
    }
}
