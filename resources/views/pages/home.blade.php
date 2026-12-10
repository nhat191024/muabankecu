<?php

use App\Livewire\SystemPageComponent;

new class extends SystemPageComponent
{
    protected function systemPageSlug(): string
    {
        return 'home';
    }
}; ?>

<div>
    <h1 class="text-2xl font-bold">{{ $page->title }}</h1>
</div>
