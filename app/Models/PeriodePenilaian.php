<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PeriodePenilaian extends Model
{
    protected $table = 'periode_penilaian';

    protected $fillable = [
        'nama_periode',
        'tahun',
        'tanggal_mulai',
        'tanggal_selesai',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function indikatorKinerja(): HasMany
    {
        return $this->hasMany(IndikatorKinerja::class, 'periode_id');
    }

    public function penilaianPerilaku(): HasMany
    {
        return $this->hasMany(PenilaianPerilaku::class, 'periode_id');
    }

    /**
     * Buat periode bulan berjalan (mis. "Desember 2026") jika belum ada
     * periode apa pun yang mencakup hari ini. Periode buatan admin dihormati,
     * baik aktif maupun tidak. Indikator disalin oleh PeriodePenilaianObserver.
     */
    public static function pastikanBulanIni(): void
    {
        $today = now()->toDateString();

        $sudahAda = fn (): bool => static::whereDate('tanggal_mulai', '<=', $today)
            ->whereDate('tanggal_selesai', '>=', $today)
            ->exists();

        if ($sudahAda()) {
            return;
        }

        // Kunci agar dua request bersamaan tidak membuat periode ganda
        Cache::lock('buat-periode-bulanan', 30)->get(function () use ($sudahAda) {
            if ($sudahAda()) {
                return;
            }

            DB::transaction(fn () => static::create([
                'nama_periode'    => now()->locale('id')->translatedFormat('F Y'),
                'tahun'           => now()->year,
                'tanggal_mulai'   => now()->startOfMonth()->toDateString(),
                'tanggal_selesai' => now()->endOfMonth()->toDateString(),
                'is_active'       => true,
            ]));
        });
    }

    /**
     * Get the currently active period.
     * Prioritaskan periode yang tanggalnya mencakup hari ini.
     * Jika tidak ada, ambil periode aktif dengan tanggal mulai terbaru.
     * Beberapa periode boleh aktif bersamaan.
     */
    public static function getActive(): ?self
    {
        $today = now()->toDateString();

        // Cari periode aktif yang mencakup hari ini
        $periodeHariIni = static::where('is_active', true)
            ->whereDate('tanggal_mulai', '<=', $today)
            ->whereDate('tanggal_selesai', '>=', $today)
            ->orderBy('tanggal_mulai', 'desc')
            ->first();

        if ($periodeHariIni) {
            return $periodeHariIni;
        }

        // Fallback: periode aktif dengan tanggal mulai paling baru
        return static::where('is_active', true)
            ->orderBy('tanggal_mulai', 'desc')
            ->first()
            ?? static::orderBy('tanggal_mulai', 'desc')->first();
    }
}
