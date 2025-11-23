<?php

declare(strict_types=1);

namespace App\Domain\Service;

interface NotificationServiceInterface
{
    public function notify(string $recipient, string $subject, string $message): void;
}

