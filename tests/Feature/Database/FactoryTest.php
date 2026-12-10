<?php

use App\Models\Banner;
use App\Models\ContactMessage;
use App\Models\Page;
use App\Models\Redirect;

it('creates a record that can be read back', function (string $model) {
    $record = $model::factory()->create();

    $this->assertModelExists($record->refresh());
})->with([Banner::class, ContactMessage::class, Page::class, Redirect::class]);
