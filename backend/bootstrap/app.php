<?php

use App\Http\Controllers\HealthController;
use App\Support\LogKonteks;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Di luar grup "web" karena session memakai basis data: kalau db mati,
        // /health akan gagal duluan sebelum sempat memeriksa apa pun.
        then: fn () => Route::get('/health', HealthController::class),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Backend hanya bisa dicapai lewat Nginx, jadi alamat IP pengguna
        // diambil dari X-Forwarded-For. Dipakai oleh pembatas permintaan.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_FOR);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $aksi = fn (Request $request): string => $request->method().' /'.($request->route()?->uri() ?? '(tidak dikenal)');

        // Validasi gagal: catat nama field dan aturannya saja, bukan nilainya.
        $exceptions->render(function (ValidationException $e, Request $request) use ($aksi) {
            Log::warning('Validasi input gagal', LogKonteks::buat(
                aksi: $aksi($request),
                sebab: 'input tidak memenuhi aturan validasi',
                tambahan: ['field_gagal' => array_map('array_keys', $e->validator->failed())],
            ));

            return null; // lanjut ke balasan 422 bawaan Laravel
        });

        // Gagal menghubungi basis data. stop() mencegah log bawaan Laravel
        // yang ikut menuliskan isi query beserta datanya (mis. email).
        $exceptions->report(function (PDOException $e) use ($aksi) {
            LogKonteks::galatDatabase($e, app()->runningInConsole() ? 'perintah artisan' : $aksi(request()));
        })->stop();

        $exceptions->render(function (PDOException $e, Request $request) {
            if ($request->is('api/*') && LogKonteks::galatKoneksi($e)) {
                return response()->json(['message' => 'Layanan basis data sedang tidak tersedia.'], 503);
            }
        });
    })->create();