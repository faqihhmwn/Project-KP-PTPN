<?php

use App\Exceptions\OperasiDitolakException;
use App\Http\Middleware\PastikanAdmin;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['admin' => PastikanAdmin::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Dua orang menyimpan data yang sama bersamaan: tampilkan pesan, bukan error 500.
        // Pesan asli tidak ditulis ke log karena memuat isi data yang disimpan.
        $exceptions->report(function (UniqueConstraintViolationException $e) {
            Log::warning('Penyimpanan ditolak karena data ganda.', ['kode' => $e->getCode()]);
        })->stop();
        $exceptions->render(fn (UniqueConstraintViolationException $e, Request $request) => (new OperasiDitolakException(
            'Data yang sama baru saja disimpan. Muat ulang halaman, lalu periksa kembali.'
        ))->render($request));
    })->create();
