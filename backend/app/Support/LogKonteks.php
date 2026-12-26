<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use PDOException;

/**
 * Penyusun konteks log terstruktur: siapa, aksi apa, dan sebabnya.
 *
 * Aturan: hanya mencatat ID pengguna dan nama field. Password, token,
 * email, alamat IP, dan nilai input TIDAK PERNAH ikut dicatat.
 */
class LogKonteks
{
    /** Kode galat MySQL yang berarti basis data tidak bisa dihubungi/dipakai. */
    private const GALAT_KONEKSI = [
        2002 => 'server basis data tidak dapat dihubungi',
        2003 => 'server basis data tidak dapat dihubungi',
        2006 => 'koneksi ke basis data terputus',
        2013 => 'koneksi ke basis data terputus',
        1045 => 'akses ke basis data ditolak',
        1049 => 'basis data tidak ditemukan',
    ];

    public static function buat(string $aksi, string $sebab, array $tambahan = [], ?string $siapa = null): array
    {
        return [
            'siapa' => $siapa ?? self::siapa(),
            'aksi' => $aksi,
            'sebab' => $sebab,
        ] + $tambahan;
    }

    /** Dipakai saat gagal menghubungi basis data maupun saat query gagal. */
    public static function galatDatabase(PDOException $e, string $aksi, ?string $siapa = null): void
    {
        $kode = self::kodeGalat($e);

        // Pesan asli tidak dicatat karena bisa memuat isi query (mis. email).
        Log::error('Operasi basis data gagal', self::buat(
            aksi: $aksi,
            sebab: self::GALAT_KONEKSI[$kode] ?? 'query basis data gagal dijalankan',
            tambahan: [
                'kode_galat' => $kode,
                'host' => config('database.connections.'.config('database.default').'.host'),
            ],
            siapa: $siapa,
        ));
    }

    public static function galatKoneksi(PDOException $e): bool
    {
        return isset(self::GALAT_KONEKSI[self::kodeGalat($e)]);
    }

    private static function kodeGalat(PDOException $e): int
    {
        return (int) ($e->errorInfo[1] ?? $e->getCode());
    }

    private static function siapa(): string
    {
        // hasUser() tidak menjalankan query, jadi aman saat basis data mati.
        $guard = Auth::guard('sanctum');

        return $guard->hasUser() ? 'user:'.$guard->user()->getAuthIdentifier() : 'tamu';
    }
}