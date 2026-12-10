<?php

namespace App\Filament\Resources\Redirects\Pages;

use App\Filament\Resources\Redirects\RedirectResource;
use App\Models\Redirect;
use Filament\Resources\Pages\CreateRecord;

/**
 * @method Redirect getRecord()
 */
class CreateRedirect extends CreateRecord
{
    protected static string $resource = RedirectResource::class;

    protected function afterCreate(): void
    {
        $this->getRecord()->repointIncoming();
    }
}
