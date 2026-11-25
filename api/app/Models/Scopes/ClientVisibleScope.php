<?php

namespace App\Models\Scopes;

use App\Enums\ContentStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Client approvers only ever see their own customer's contents, and never drafts.
 * Applied to every Content query; ContentPolicy checks single records again.
 */
class ClientVisibleScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = Auth::user();

        if ($user instanceof User && $user->isClient()) {
            $builder->where($model->qualifyColumn('customer_id'), $user->customer_id)
                ->where($model->qualifyColumn('status'), '<>', ContentStatus::Draft->value);
        }
    }
}
