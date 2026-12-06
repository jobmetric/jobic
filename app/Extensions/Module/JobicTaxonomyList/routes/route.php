<?php

use App\Extensions\Module\JobicTaxonomyList\TopicArchive;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->get('topics/{type}/{slug}', TopicArchive::class)
    ->whereIn('type', ['category', 'tag'])->name('jobic.taxonomy-list.archive');
