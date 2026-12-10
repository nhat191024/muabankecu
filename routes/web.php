<?php

use Livewire\Volt\Volt;

Volt::route('/', 'home')->name('home');
Volt::route('/san-pham', 'products.index')->name('products.index');
Volt::route('/tin-tuc', 'posts.index')->name('posts.index');
Volt::route('/lien-he', 'contact')->name('contact');
