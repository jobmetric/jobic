<?php

use Illuminate\Support\Facades\Route;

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
Route::get('preview-fonts/iransans/{weight}.woff2', \App\Http\Controllers\Site\PreviewFontController::class)
    ->whereIn('weight', ['regular', 'medium', 'bold'])->name('site.preview-font');
Route::get('content/{type}/{post}/{path}', \App\Http\Controllers\Site\ContentController::class)
    ->whereNumber('post')->where('path', '.+')->name('site.content');
Route::post('site/language', [\App\Http\Controllers\Site\HomeController::class, 'language'])
    ->middleware('throttle:30,1')->name('site.language');

require __DIR__.'/auth.php';
Route::get('editor-assets/{key}/{kind}', \App\Http\Controllers\Editor\EditorAssetController::class)
    ->where('key', '[a-z][a-zA-Z0-9_-]*')->where('kind', 'module|style')->name('editor.assets');
require __DIR__.'/admin.php';
require __DIR__.'/vuero.php';
