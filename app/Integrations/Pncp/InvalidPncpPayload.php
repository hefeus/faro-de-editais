<?php

namespace App\Integrations\Pncp;

use InvalidArgumentException;

final class InvalidPncpPayload extends InvalidArgumentException
{
    public static function missing(string $field): self
    {
        return new self("PNCP payload is missing the required field [{$field}].");
    }
}
