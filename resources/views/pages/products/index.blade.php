<?php

use App\Livewire\SystemPageComponent;

new class extends SystemPageComponent
{
    protected function systemPageSlug(): string
    {
        return 'san-pham';
    }
}; ?>

<div>
    <x-site.breadcrumb :items="[['label' => $page->title]]" class="mb-4" />

    <h1 class="text-2xl font-bold">{{ $page->title }}</h1>
</div>
