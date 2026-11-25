<?php

namespace App\Domain\Approval\Exceptions;

use App\Enums\ContentStatus;

class ContentLockedException extends DomainRuleException
{
    public function __construct(public readonly ContentStatus $status)
    {
        parent::__construct("İçerik “{$status->label()}” durumunda olduğu için değiştirilemez.");
    }

    public function code(): string
    {
        return 'content_locked';
    }
}
