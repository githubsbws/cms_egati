<?php

namespace App\Helpers;

/**
 * An amount as Thai words, for example 73,470.00 is "เจ็ดหมื่นสามพันสี่ร้อยเจ็ดสิบบาทถ้วน".
 */
class ThaiBahtText
{
    private const DIGITS = ['ศูนย์', 'หนึ่ง', 'สอง', 'สาม', 'สี่', 'ห้า', 'หก', 'เจ็ด', 'แปด', 'เก้า'];

    private const PLACES = ['', 'สิบ', 'ร้อย', 'พัน', 'หมื่น', 'แสน'];

    public static function make(float|int|string $amount): string
    {
        $satang = (int) round(((float) $amount) * 100);
        $negative = $satang < 0;
        $satang = abs($satang);
        $baht = intdiv($satang, 100);
        $fraction = $satang % 100;

        $text = self::integer($baht).'บาท';
        $text .= $fraction === 0 ? 'ถ้วน' : self::integer($fraction).'สตางค์';

        return ($negative ? 'ลบ' : '').$text;
    }

    private static function integer(int $number): string
    {
        if ($number === 0) {
            return self::DIGITS[0];
        }
        // Every million starts a new group, read recursively ("ล้าน" repeats)
        if ($number >= 1000000) {
            $rest = $number % 1000000;

            return self::integer(intdiv($number, 1000000)).'ล้าน'.($rest > 0 ? self::group($rest) : '');
        }

        return self::group($number);
    }

    private static function group(int $number): string
    {
        $digits = str_split((string) $number);
        $length = count($digits);
        $text = '';
        foreach ($digits as $i => $digit) {
            $d = (int) $digit;
            $place = $length - $i - 1;
            if ($d === 0) {
                continue;
            }
            if ($place === 0 && $d === 1 && $length > 1) {
                $text .= 'เอ็ด';
            } elseif ($place === 1 && $d === 2) {
                $text .= 'ยี่'.self::PLACES[1];
            } elseif ($place === 1 && $d === 1) {
                $text .= self::PLACES[1];
            } else {
                $text .= self::DIGITS[$d].self::PLACES[$place];
            }
        }

        return $text;
    }
}
