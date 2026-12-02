<?php

class Format
{
    private const DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    private const MONTHS = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public static function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    public static function rupiah($amount): string
    {
        return 'Rp' . number_format((float) $amount, 0, ',', '.');
    }

    /** Rp1,2 jt / Rp850 rb — untuk label grafik yang ruangnya sempit. */
    public static function rupiahShort($amount): string
    {
        $amount = (float) $amount;
        if ($amount >= 1000000) {
            return 'Rp' . rtrim(rtrim(number_format($amount / 1000000, 1, ',', '.'), '0'), ',') . ' jt';
        }
        if ($amount >= 1000) {
            return 'Rp' . number_format($amount / 1000, 0, ',', '.') . ' rb';
        }

        return 'Rp' . number_format($amount, 0, ',', '.');
    }

    /** Rabu, 2 Desember 2026 */
    public static function tanggalPanjang(string $date): string
    {
        $time = strtotime($date);

        return self::DAYS[(int) date('w', $time)] . ', '
            . (int) date('j', $time) . ' '
            . self::MONTHS[(int) date('n', $time)] . ' '
            . date('Y', $time);
    }

    /** 2 Des 2026 */
    public static function tanggalPendek(string $date): string
    {
        $time = strtotime($date);

        return (int) date('j', $time) . ' '
            . substr(self::MONTHS[(int) date('n', $time)], 0, 3) . ' '
            . date('Y', $time);
    }

    /** Sen, Sel, ... untuk sumbu grafik. */
    public static function hariSingkat(string $date): string
    {
        return substr(self::DAYS[(int) date('w', strtotime($date))], 0, 3);
    }

    public static function jam(string $time): string
    {
        return substr($time, 0, 5);
    }

    public static function metodeBayar(string $method): string
    {
        return [
            'transfer' => 'Transfer bank',
            'qris' => 'QRIS',
            'ewallet' => 'E-wallet',
            'tunai' => 'Tunai',
        ][$method] ?? ucfirst($method);
    }
}
