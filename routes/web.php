<?php

use Livewire\Volt\Volt;

Volt::route('/', 'home')->name('home');
Volt::route('/san-pham', 'products.index')->name('products.index');
Volt::route('/san-pham/{slug}', 'products.show')->name('products.show');
Volt::route('/danh-muc/{slug}', 'categories.show')->name('categories.show');
Volt::route('/tin-tuc', 'posts.index')->name('posts.index');
Volt::route('/tin-tuc/{slug}', 'posts.show')->name('posts.show');
Volt::route('/lien-he', 'contact')->name('contact');

// Keep last: it takes any other single-word address.
Volt::route('/{slug}', 'pages.show')->where('slug', '[a-z0-9-]+')->name('pages.show');
