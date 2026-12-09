<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Site\SitemapController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', \App\Http\Controllers\Site\HomeController::class)->name('home');
Route::get('blog', \App\Http\Controllers\Site\BlogController::class)->name('site.blog');
Route::post('comments/{post}', \App\Http\Controllers\Comments\PublicCommentController::class)
    ->whereNumber('post')->middleware(['auth', 'throttle:5,1'])->name('site.comments.store');
Route::controller(SitemapController::class)->name('site.sitemap.')->group(function () {
    Route::get('sitemap.xml', 'index')->name('index');
    Route::get('sitemap-static.xml', 'fixed')->name('fixed');
    Route::get('sitemap-{source}-{page}.xml', 'show')
        ->where(['source' => '[a-z][a-z0-9-]{0,63}', 'page' => '[1-9][0-9]{0,4}'])->name('page');
    Route::get('sitemap.xsl', 'stylesheet')->name('stylesheet');
    Route::get('sitemap', 'index')->name('html');
    Route::get('sitemap/{source}/{page}', 'show')
        ->where(['source' => '[a-z][a-z0-9-]{0,63}', 'page' => '[1-9][0-9]{0,4}'])->name('html.page');
    Route::get('robots.txt', 'robots')->name('robots');
});
Route::get('blog/{slug}', [\App\Http\Controllers\Site\ContentController::class, 'article'])->name('site.blog.article');
Route::get('preview-fonts/iransans/{weight}.woff2', \App\Http\Controllers\Site\PreviewFontController::class)
    ->whereIn('weight', ['regular', 'medium', 'bold'])->name('site.preview-font');
Route::get('content/{type}/{post}/{path}', \App\Http\Controllers\Site\ContentController::class)
    ->whereNumber('post')->where('path', '.+')->name('site.content');
Route::get('{slug}', [\App\Http\Controllers\Site\ContentController::class, 'page'])
    ->whereIn('slug', \App\Support\PublicContentUrl::PAGE_SLUGS)->name('site.page');
Route::post('site/language', [\App\Http\Controllers\Site\HomeController::class, 'language'])
    ->middleware('throttle:30,1')->name('site.language');

require __DIR__.'/auth.php';
Route::get('editor-assets/{key}/{kind}', \App\Http\Controllers\Editor\EditorAssetController::class)
    ->where('key', '[a-z][a-zA-Z0-9_-]*')->where('kind', 'module|style')->name('editor.assets');
require __DIR__.'/admin.php';
require __DIR__.'/vuero.php';
