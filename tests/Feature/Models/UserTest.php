<?php

use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

it('authenticates against the password_hash column', function () {
    $user = User::factory()->create(['password_hash' => 'secret-password']);

    expect($user->password_hash)->not->toBe('secret-password')
        ->and(Auth::attempt(['email' => $user->email, 'password' => 'wrong-password']))->toBeFalse()
        ->and(Auth::attempt(['email' => $user->email, 'password' => 'secret-password']))->toBeTrue();
});

it('keeps posts without an author when the author is deleted', function () {
    $author = User::factory()->create();
    $post = Post::factory()->for($author, 'author')->create();

    $author->delete();

    expect($post->refresh()->author_id)->toBeNull();
});
