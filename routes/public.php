<?php

/*
| Ochiq sahifalar. "public" guruhi: sessiya va cookie yo'q, javob keshlanadi —
| shuning uchun bu yerga foydalanuvchiga bog'liq sahifa qo'shilmaydi.
*/

use App\Http\Controllers\ContentController;
use Illuminate\Support\Facades\Route;

Route::controller(ContentController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/kr', 'homeCyrillic')->name('home.kr');

    Route::get('/sitemap.xml', 'sitemap')->name('sitemap');
    Route::get('/robots.txt', 'robots')->name('robots');

    // Ro'yxati config/content.php da
    $pages = array_keys(config('content.pages'));
    Route::get('/kr/{page}', 'showCyrillic')->whereIn('page', $pages)->name('content.kr');
    Route::get('/{page}', 'show')->whereIn('page', $pages)->name('content');
});
