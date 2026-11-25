<?php

namespace App\Domain\Approval\Exceptions;

use App\Enums\ContentStatus;

class InvalidTransitionException extends DomainRuleException
{
    public function __construct(public readonly ContentStatus $from, public readonly ContentStatus $to)
    {
        parent::__construct("“{$from->label()}” durumundan “{$to->label()}” durumuna geçiş yapılamaz.");
    }

    public function code(): string
    {
        return 'invalid_transition';
    }
}
