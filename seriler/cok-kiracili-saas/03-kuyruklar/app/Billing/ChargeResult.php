<?php

namespace App\Billing;

final readonly class ChargeResult
{
    private function __construct(
        public bool $ok,
        public ?string $reference = null,
        public ?string $error = null,
    ) {}

    public static function success(string $reference): self
    {
        return new self(true, $reference);
    }

    public static function failure(string $error): self
    {
        return new self(false, error: $error);
    }
}
