<?php

namespace App\Models\Concerns;

use App\Models\Redirect;

/**
 * Gives a model a public address and keeps old addresses working through redirects.
 */
trait HasPublicUrl
{
    /**
     * The path the record would have with this slug, or null when it has no page of its own.
     */
    abstract protected function pathForSlug(string $slug): ?string;

    /**
     * Whether visitors can open the record now.
     */
    abstract protected function isPublic(): bool;

    /**
     * Whether visitors could open the record before the change being saved.
     */
    abstract protected function wasPublic(): bool;

    /**
     * Where visitors of a deleted record are sent.
     */
    abstract protected function fallbackPath(): string;

    public static function bootHasPublicUrl(): void
    {
        static::updated(function (self $model): void {
            if ($model->wasChanged('slug') && $model->wasPublic()) {
                $from = $model->originalPublicPath();
                $to = $model->publicPath();

                if ($from !== null && $to !== null) {
                    Redirect::record($from, $to);
                }
            }
        });

        static::saved(function (self $model): void {
            $path = $model->publicPath();

            if ($path !== null && $model->isPublic()) {
                Redirect::release($path);
            }
        });

        static::deleted(function (self $model): void {
            $path = $model->originalPublicPath();

            if ($path !== null && $model->wasPublic()) {
                Redirect::record($path, $model->fallbackPath());
            }
        });
    }

    public function publicPath(): ?string
    {
        return $this->pathForSlug($this->slug);
    }

    private function originalPublicPath(): ?string
    {
        return $this->pathForSlug((string) $this->getOriginal('slug'));
    }
}
