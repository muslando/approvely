<?php

namespace App\Domain\Approval;

use App\Enums\ContentStatus;
use App\Enums\UserRole;

final readonly class TransitionRule
{
    public function __construct(
        public ContentStatus $from,
        public ContentStatus $to,
        public UserRole $role,
        public string $action,
        public bool $requiresBody = false,
        public bool $bumpsVersion = false,
    ) {}
}
