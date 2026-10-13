<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Indonesian date + month helpers.
 */
final class Tanggal
{
    /** @var array<int, string> */
    private const BULAN = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    /** @var array<int, string> */
    private const BULAN_PENDEK = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];

    /** @var array<int, string> */
    private const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    public static function panjang(?CarbonInterface $date): string
    {
        return $date === null
            ? '-'
            : $date->day.' '.self::BULAN[$date->month].' '.$date->year;
    }

    public static function pendek(?CarbonInterface $date): string
    {
        return $date === null
            ? '-'
            : $date->day.' '.self::BULAN_PENDEK[$date->month].' '.$date->year;
    }

    public static function bulan(?CarbonInterface $date): string
    {
        return $date === null ? '-' : self::BULAN[$date->month].' '.$date->year;
    }

    public static function hari(?CarbonInterface $date): string
    {
        return $date === null ? '-' : self::HARI[$date->dayOfWeek];
    }

    /**
     * Rolling list of months for the dashboard filter (newest first).
     *
     * @return list<array{value: string, label: string}>
     */
    public static function pilihanBulan(int $jumlah = 12, ?CarbonInterface $referensi = null): array
    {
        $referensi = ($referensi ?? CarbonImmutable::now())->startOfMonth();
        $hasil = [];

        for ($i = 0; $i < $jumlah; $i++) {
            $date = $referensi->subMonths($i);
            $hasil[] = [
                'value' => $date->format('Y-m'),
                'label' => self::bulan($date),
            ];
        }

        return $hasil;
    }
}
