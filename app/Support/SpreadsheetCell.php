<?php

namespace App\Support;

class SpreadsheetCell
{
    /**
     * Excel menjalankan teks yang diawali tanda ini sebagai rumus, padahal nama dan sekolah diketik bebas oleh siswa.
     */
    public static function text(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^\s*[=+\-@\t\r]/u', $value) ? "'".$value : $value;
    }
}
