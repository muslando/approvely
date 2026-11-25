<?php

namespace App\Domain\Approval\Exceptions;

class BodyRequiredException extends DomainRuleException
{
    public function __construct()
    {
        parent::__construct('Onaya göndermeden önce içerik metni girilmelidir.');
    }

    public function code(): string
    {
        return 'body_required';
    }
}
