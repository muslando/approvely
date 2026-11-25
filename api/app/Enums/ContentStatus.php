<?php

namespace App\Enums;

enum ContentStatus: string
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case RevisionRequested = 'revision_requested';
    case Approved = 'approved';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Taslak',
            self::InReview => 'Onayda',
            self::RevisionRequested => 'Revizyon istendi',
            self::Approved => 'Onaylandı',
            self::Published => 'Yayında',
        };
    }

    /** Body, title and brief may only change in these states. */
    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::RevisionRequested], true);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
