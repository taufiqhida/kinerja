<?php

namespace App\Http\Middleware;

use App\Models\PeriodePenilaian;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PastikanPeriodeBulanIni
{
    /**
     * Saat user yang sudah login membuka aplikasi, periode bulan berjalan
     * dibuat otomatis bila belum ada (tanpa cron).
     */
    public function handle(Request $request, Closure $next): Response
    {
        PeriodePenilaian::pastikanBulanIni();

        return $next($request);
    }
}
