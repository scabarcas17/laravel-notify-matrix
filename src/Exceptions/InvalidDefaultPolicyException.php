<?php

declare(strict_types=1);

namespace Scabarcas\LaravelNotifyMatrix\Exceptions;

use InvalidArgumentException;

class InvalidDefaultPolicyException extends InvalidArgumentException
{
    public static function forGroup(string $group, mixed $policy): self
    {
        return new self(sprintf(
            'Invalid default_policy [%s] for the notification group [%s]. Use "enabled" to send until the user turns the channel off, or "disabled" to wait until the user turns it on. The "opt_in" and "opt_out" values of 0.1 were removed: "opt_in" sent by default and "opt_out" did not.',
            is_string($policy) ? $policy : get_debug_type($policy),
            $group,
        ));
    }
}
