<?php

namespace App\Http\Controllers;

use App\Support\LogKonteks;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PDOException;
use RuntimeException;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->periksaDatabase(),
            'cache' => $this->periksaCache(),
        ];

        $bermasalah = array_keys(array_filter($checks, fn ($c) => $c['status'] !== 'ok'));
        $sehat = $bermasalah === [];

        return response()->json([
            'status' => $sehat ? 'healthy' : 'unhealthy',
            'bermasalah' => $bermasalah,
            'checks' => $checks,
        ], $sehat ? 200 : 503);
    }

    /** Benar-benar menjalankan query ke basis data. */
    private function periksaDatabase(): array
    {
        try {
            DB::select('SELECT 1');

            return ['status' => 'ok'];
        } catch (PDOException $e) {
            LogKonteks::galatDatabase($e, 'health check: memeriksa basis data', 'sistem');

            return ['status' => 'gagal', 'pesan' => 'Basis data tidak dapat dihubungi'];
        }
    }

    /** Benar-benar menulis, membaca kembali, lalu menghapus satu nilai cache. */
    private function periksaCache(): array
    {
        $kunci = 'health:'.Str::random(16);

        try {
            Cache::put($kunci, $kunci, 10);

            if (Cache::get($kunci) !== $kunci) {
                throw new RuntimeException('Nilai cache tidak sesuai');
            }

            Cache::forget($kunci);

            return ['status' => 'ok'];
        } catch (Throwable $e) {
            Log::error('Pemeriksaan cache gagal', LogKonteks::buat(
                aksi: 'health check: memeriksa cache',
                sebab: 'cache tidak dapat ditulis atau dibaca',
                tambahan: ['store' => config('cache.default'), 'jenis_galat' => $e::class],
                siapa: 'sistem',
            ));

            return ['status' => 'gagal', 'pesan' => 'Cache tidak dapat ditulis atau dibaca'];
        }
    }
}