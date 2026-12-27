<?php

use Illuminate\Support\Facades\Route;

// Ochiq (qidiruvda chiqadigan) sahifalar — routes/public.php. Bu yerdagilar qidiruvga chiqmaydi.
$private = fn (string $file) => response()->file(public_path($file), ['X-Robots-Tag' => 'noindex']);

// Mini app sahifasi — front va back bitta loyihada
Route::get('/app', fn () => $private('app.html'));

// Admin panel sahifasi (kirish X-Admin-Key bilan, sahifaning o'zi ochiq HTML)
Route::get('/admin', fn () => $private('admin.html'));

// PDF eksport: bir martalik yuklab olish havolasi (Telegram ichidan)
Route::get('/export/{token}', [\App\Http\Controllers\ExportController::class, 'show']);
