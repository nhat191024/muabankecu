<?php

namespace App\Models\Concerns;

use App\Enums\PublishStatus;

trait SetsPublishedAt
{
    /**
     * Remember when the record was first published. A date already there is kept.
     */
    public static function bootSetsPublishedAt(): void
    {
        static::saving(function (self $model): void {
            if ($model->status === PublishStatus::Published && $model->published_at === null) {
                $model->published_at = now();
            }
        });
    }
}
