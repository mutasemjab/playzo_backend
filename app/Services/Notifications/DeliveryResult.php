<?php

namespace App\Services\Notifications;

final class DeliveryResult
{
    public function __construct(
        public readonly string $status,
        public readonly ?string $reason = null,
        public readonly int $delay = 0,
        public readonly bool $pause = false,
    ) {
    }
}
