<?php

namespace App\Domain\Approval;

use App\Enums\ContentStatus as S;
use App\Enums\UserRole;
use App\Models\Content;
use App\Models\User;

/**
 * Single source of truth for the approval workflow.
 * Anything not listed here is rejected by TransitionService.
 */
final class TransitionRules
{
    /** @return list<TransitionRule> */
    public static function all(): array
    {
        static $rules = null;

        return $rules ??= [
            new TransitionRule(S::Draft, S::InReview, UserRole::AccountManager, 'submit', requiresBody: true, bumpsVersion: true),
            new TransitionRule(S::InReview, S::Approved, UserRole::Client, 'approve'),
            new TransitionRule(S::InReview, S::RevisionRequested, UserRole::Client, 'request_revision'),
            new TransitionRule(S::RevisionRequested, S::InReview, UserRole::AccountManager, 'resubmit', requiresBody: true, bumpsVersion: true),
            new TransitionRule(S::Approved, S::Published, UserRole::AccountManager, 'publish'),
        ];
    }

    public static function find(S $from, S $to): ?TransitionRule
    {
        foreach (self::all() as $rule) {
            if ($rule->from === $from && $rule->to === $to) {
                return $rule;
            }
        }

        return null;
    }

    public static function permits(TransitionRule $rule, Content $content, User $user): bool
    {
        if ($user->role !== $rule->role) {
            return false;
        }

        return ! $user->isClient() || $user->customer_id === $content->customer_id;
    }

    /** @return list<TransitionRule> */
    public static function allowedFor(Content $content, User $user): array
    {
        return array_values(array_filter(
            self::all(),
            fn (TransitionRule $rule) => $rule->from === $content->status && self::permits($rule, $content, $user),
        ));
    }
}
