<?php

namespace App\Services;

use App\Models\Holiday;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HolidaySyncService
{
    public function syncYear(int $year): void
    {
        $cacheKey = "holiday_api_synced_{$year}";

        // Tidak perlu request berulang selama 24 jam.
        if (Cache::has($cacheKey)) {
            return;
        }

        try {
            // API gratis GlianaAI.
            $response = Http::acceptJson()
                ->timeout(30)
                ->get(
                    'https://api.glianalabs.com/v1/tools/hari-libur',
                    ['year' => $year]
                );

            if (!$response->successful()) {
                Log::warning('Gagal mengambil data hari libur.', [
                    'year' => $year,
                    'http_status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return;
            }

            $data = $response->json();

            // Struktur API:
            // tahun, jumlah, libur_nasional, cuti_bersama.
            if (
                !is_array($data) ||
                !isset($data['libur_nasional']) ||
                !is_array($data['libur_nasional']) ||
                !isset($data['cuti_bersama']) ||
                !is_array($data['cuti_bersama'])
            ) {
                Log::warning('Format respons API tidak sesuai.', [
                    'year' => $year,
                    'response' => $data,
                ]);

                return;
            }

            $saved = 0;

            // Simpan libur nasional.
            foreach ($data['libur_nasional'] as $item) {
                if (
                    empty($item['tanggal']) ||
                    empty($item['keterangan'])
                ) {
                    continue;
                }

                $date = Carbon::parse($item['tanggal']);

                if ($date->year !== $year) {
                    continue;
                }

                Holiday::updateOrCreate(
                    [
                        'date' => $date->toDateString(),
                        'type' => 'nasional',
                    ],
                    [
                        'name' => $item['keterangan'],
                        'description' => 'Libur nasional berdasarkan API GlianaAI',
                        'is_active' => true,
                    ]
                );

                $saved++;
            }

            // Simpan cuti bersama.
            foreach ($data['cuti_bersama'] as $item) {
                if (
                    empty($item['tanggal']) ||
                    empty($item['keterangan'])
                ) {
                    continue;
                }

                $date = Carbon::parse($item['tanggal']);

                if ($date->year !== $year) {
                    continue;
                }

                Holiday::updateOrCreate(
                    [
                        'date' => $date->toDateString(),
                        'type' => 'cuti_bersama',
                    ],
                    [
                        'name' => $item['keterangan'],
                        'description' => 'Cuti bersama berdasarkan API GlianaAI',
                        'is_active' => true,
                    ]
                );

                $saved++;
            }

            if ($saved === 0) {
                Log::warning('Tidak ada data hari libur yang disimpan.', [
                    'year' => $year,
                ]);

                return;
            }

            // Cache hanya dibuat setelah penyimpanan berhasil.
            Cache::put(
                $cacheKey,
                true,
                now()->addHours(24)
            );

            Log::info('Sinkronisasi hari libur berhasil.', [
                'year' => $year,
                'saved_count' => $saved,
            ]);

        } catch (\Throwable $e) {
            Log::error('Kesalahan sinkronisasi hari libur.', [
                'year' => $year,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
