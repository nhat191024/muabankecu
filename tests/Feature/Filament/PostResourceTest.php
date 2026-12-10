<?php

use App\Enums\PublishStatus;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Posts\PostResource;
use App\Models\Category;
use App\Models\Post;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/**
 * @return array<int, int> sort_order keyed by product id, in the order the post lists them
 */
function relatedProductOrder(Post $post): array
{
    return $post->products()->get()->mapWithKeys(fn (Product $product) => [$product->id => (int) $product->pivot->sort_order])->all();
}

it('keeps accounts without permission out', function () {
    $this->actingAs(userWithPermissions())
        ->get(PostResource::getUrl('index'))
        ->assertForbidden();
});

it('lets a role that may view posts open the list but not create one', function () {
    $this->actingAs(userWithPermissions('ViewAny:Post'));

    $this->get(PostResource::getUrl('index'))->assertOk();
    $this->get(PostResource::getUrl('create'))->assertForbidden();
});

it('makes the writer the author and keeps them when someone else edits', function () {
    $author = superAdmin();
    $this->actingAs($author);

    Livewire::test(CreatePost::class)
        ->fillForm(['title' => 'Kệ cũ nên mua'])
        ->call('create')
        ->assertHasNoFormErrors();

    $post = Post::sole();
    expect($post->slug)->toBe('ke-cu-nen-mua')
        ->and($post->author_id)->toBe($author->getKey())
        ->and($post->category_id)->toBeNull()
        ->and($post->published_at)->toBeNull();

    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(EditPost::class, ['record' => $post->getKey()])
        ->fillForm(['title' => 'Tên mới'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($post->refresh()->title)->toBe('Tên mới')
        ->and($post->author_id)->toBe($author->getKey());
});

it('rejects a category for products', function () {
    $this->actingAs(superAdmin());

    Livewire::test(CreatePost::class)
        ->fillForm(['title' => 'Bài viết', 'category_id' => Category::factory()->create()->getKey()])
        ->call('create')
        ->assertHasFormErrors(['category_id']);

    expect(Post::count())->toBe(0);
});

it('publishes with a cover on the public disk', function () {
    Storage::fake('public');
    $this->actingAs(superAdmin());

    Livewire::test(CreatePost::class)
        ->fillForm([
            'title' => 'Bài có ảnh',
            'category_id' => Category::factory()->post()->create()->getKey(),
            'status' => PublishStatus::Published,
            'cover' => [UploadedFile::fake()->image('cover.jpg')],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $post = Post::sole();
    $cover = $post->getFirstMedia('cover');
    expect($post->published_at)->not->toBeNull()
        ->and($cover?->disk)->toBe('public');
    Storage::disk('public')->assertExists($cover->getPathRelativeToRoot('thumb'));
});

it('saves related products in the chosen order without ever deleting one', function () {
    $this->actingAs(superAdmin());
    [$a, $b, $c] = collect(['A', 'B', 'C'])->map(fn (string $name) => Product::factory()->create(['name' => $name]))->all();

    Livewire::test(CreatePost::class)
        ->fillForm(['title' => 'Bài viết', 'products' => [$c->getKey(), $a->getKey(), $b->getKey()]])
        ->call('create')
        ->assertHasNoFormErrors();

    $post = Post::sole();
    expect(relatedProductOrder($post))->toBe([$c->id => 0, $a->id => 1, $b->id => 2]);

    Livewire::test(EditPost::class, ['record' => $post->getKey()])
        ->assertSet('data.products', [(string) $c->id, (string) $a->id, (string) $b->id])
        ->fillForm(['products' => [$b->getKey(), $c->getKey()]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(relatedProductOrder($post))->toBe([$b->id => 0, $c->id => 1]);
    $this->assertModelExists($a);
});

it('offers every product by name or code, marking the ones visitors cannot see', function () {
    $this->actingAs(superAdmin());
    $shelf = Product::factory()->published()->create(['code' => 'KE-01', 'name' => 'Kệ sắt']);
    $table = Product::factory()->create(['code' => 'BAN-02', 'name' => 'Bàn gỗ']);
    $post = Post::factory()->create();
    $post->products()->attach($shelf, ['sort_order' => 0]);

    Livewire::test(EditPost::class, ['record' => $post->getKey()])
        ->assertFormFieldExists('products', function (Select $field) use ($shelf, $table): bool {
            expect($field->getOptions())->toBe([$table->id => 'BAN-02 - Bàn gỗ (Nháp)', $shelf->id => 'KE-01 - Kệ sắt'])
                ->and($field->getSearchResults('BAN-02'))->toBe([$table->id => 'BAN-02 - Bàn gỗ (Nháp)'])
                ->and($field->getSearchResults('sắt'))->toBe([$shelf->id => 'KE-01 - Kệ sắt']);

            return true;
        });
});

it('redirects the address of a deleted published post to the news list', function () {
    $this->actingAs(superAdmin());
    $post = Post::factory()->published()->create(['slug' => 'bai-cu']);

    Livewire::test(EditPost::class, ['record' => $post->getKey()])
        ->callAction(DeleteAction::class);

    $this->assertModelMissing($post);
    expect(Redirect::sole()->only(['from_path', 'to_path']))->toBe(['from_path' => '/tin-tuc/bai-cu', 'to_path' => '/tin-tuc']);
});

it('searches by title and filters by category and status', function () {
    $this->actingAs(superAdmin());
    $published = Post::factory()->published()->create(['title' => 'Chọn kệ sắt']);
    $draft = Post::factory()->create(['title' => 'Bảo quản bàn gỗ']);

    Livewire::test(ListPosts::class)
        ->searchTable('Chọn kệ')
        ->assertCanSeeTableRecords([$published])
        ->assertCanNotSeeTableRecords([$draft])
        ->searchTable('')
        ->filterTable('category_id', $draft->category_id)
        ->assertCanSeeTableRecords([$draft])
        ->assertCanNotSeeTableRecords([$published])
        ->resetTableFilters()
        ->filterTable('status', PublishStatus::Published->value)
        ->assertCanSeeTableRecords([$published])
        ->assertCanNotSeeTableRecords([$draft]);
});

it('still lists other products when one is linked to many posts', function () {
    $this->actingAs(superAdmin());
    $popular = Product::factory()->create(['name' => 'A']);
    $other = Product::factory()->create(['name' => 'B']);
    // More links than the list holds, each at a different position.
    $posts = Post::factory()->count(51)->create(['category_id' => null, 'author_id' => null]);
    $posts->each(fn (Post $post, int $position) => $post->products()->attach($popular, ['sort_order' => $position]));

    Livewire::test(CreatePost::class)
        ->assertFormFieldExists('products', function (Select $field) use ($popular, $other): bool {
            expect(array_keys($field->getOptions()))->toBe([$popular->id, $other->id]);

            return true;
        });
});
