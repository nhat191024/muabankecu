<?php

use App\Models\MenuItem;

it('deletes child items together with their parent', function () {
    $parent = MenuItem::factory()->create();
    $child = MenuItem::factory()->for($parent, 'parent')->create();

    $parent->delete();

    $this->assertModelMissing($child);
});
