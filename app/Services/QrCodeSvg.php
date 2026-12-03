<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Self-contained pure-PHP ISO/IEC 18004 QR Code Version 5 (37x37), EC Level L,
 * Mask 0 SVG renderer. Keeps otpauth:// TOTP secrets completely offline.
 */
class QrCodeSvg
{
    private const VERSION_SIZE = 37;

    private const DATA_CODEWORDS = 108;

    private const EC_CODEWORDS = 26;

    private const MAX_BYTE_LENGTH = 106;

    private const FORMAT_BITS_L_MASK0 = 0x77C4;

    public static function render(string $payload, int $pixelSize = 200): string
    {
        $bytes = array_values(unpack('C*', $payload) ?: []);
        if (count($bytes) > self::MAX_BYTE_LENGTH) {
            throw new InvalidArgumentException('QR payload exceeds Version 5-L capacity (106 bytes).');
        }

        $codewords = self::encodeDataCodewords($bytes);
        $ec = self::reedSolomon($codewords, self::EC_CODEWORDS);
        $allCodewords = array_merge($codewords, $ec);

        [$matrix, $isFunction] = self::buildFunctionMatrix();
        self::placeDataBits($matrix, $isFunction, $allCodewords);
        self::writeFormatInfo($matrix, self::FORMAT_BITS_L_MASK0);

        $quiet = 4;
        $viewBoxSize = self::VERSION_SIZE + ($quiet * 2);
        $paths = [];

        for ($r = 0; $r < self::VERSION_SIZE; $r++) {
            for ($c = 0; $c < self::VERSION_SIZE; $c++) {
                if ($matrix[$r][$c]) {
                    $x = $c + $quiet;
                    $y = $r + $quiet;
                    $paths[] = "M{$x} {$y}h1v1h-1z";
                }
            }
        }

        $d = implode('', $paths);

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$viewBoxSize.' '.$viewBoxSize.'" '
            .'width="'.$pixelSize.'" height="'.$pixelSize.'" shape-rendering="crispEdges" '
            .'role="img" aria-label="QR Code Google Authenticator">'
            .'<rect width="'.$viewBoxSize.'" height="'.$viewBoxSize.'" fill="#ffffff"/>'
            .'<path d="'.$d.'" fill="#0f172a"/>'
            .'</svg>';
    }

    /**
     * @param  list<int>  $bytes
     * @return list<int>
     */
    private static function encodeDataCodewords(array $bytes): array
    {
        $bits = [];
        // Byte mode indicator (0100) + 8-bit character count for Version 5.
        self::appendBits($bits, 0b0100, 4);
        self::appendBits($bits, count($bytes), 8);

        foreach ($bytes as $byte) {
            self::appendBits($bits, $byte, 8);
        }

        $capacityBits = self::DATA_CODEWORDS * 8;
        $terminatorLen = min(4, $capacityBits - count($bits));
        self::appendBits($bits, 0, $terminatorLen);

        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $codewords = [];
        $bitCount = count($bits);
        for ($i = 0; $i < $bitCount; $i += 8) {
            $val = 0;
            for ($b = 0; $b < 8; $b++) {
                $val = ($val << 1) | $bits[$i + $b];
            }
            $codewords[] = $val;
        }

        $padToggle = true;
        while (count($codewords) < self::DATA_CODEWORDS) {
            $codewords[] = $padToggle ? 0xEC : 0x11;
            $padToggle = ! $padToggle;
        }

        return $codewords;
    }

    /**
     * @param  list<int>  $bits
     */
    private static function appendBits(array &$bits, int $value, int $length): void
    {
        for ($i = $length - 1; $i >= 0; $i--) {
            $bits[] = ($value >> $i) & 1;
        }
    }

    /**
     * @param  list<int>  $data
     * @return list<int>
     */
    private static function reedSolomon(array $data, int $ecCount): array
    {
        $generator = self::rsGenerator($ecCount);
        $remainder = array_fill(0, $ecCount, 0);

        foreach ($data as $byte) {
            $factor = $byte ^ $remainder[0];
            array_shift($remainder);
            $remainder[] = 0;

            for ($i = 0; $i < $ecCount; $i++) {
                $remainder[$i] ^= self::gfMultiply($generator[$i], $factor);
            }
        }

        return $remainder;
    }

    /**
     * @return list<int>
     */
    private static function rsGenerator(int $degree): array
    {
        $coeffs = array_fill(0, $degree, 0);
        $coeffs[$degree - 1] = 1;
        $root = 1;

        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $coeffs[$j] = self::gfMultiply($coeffs[$j], $root);
                if ($j + 1 < $degree) {
                    $coeffs[$j] ^= $coeffs[$j + 1];
                }
            }
            $root = self::gfMultiply($root, 0x02);
        }

        return $coeffs;
    }

    private static function gfMultiply(int $x, int $y): int
    {
        $z = 0;
        for ($bit = 7; $bit >= 0; $bit--) {
            $z = (($z << 1) ^ (($z >> 7) * 0x11D)) & 0xFF;
            if ((($y >> $bit) & 1) === 1) {
                $z ^= $x;
            }
        }

        return $z;
    }

    /**
     * @return array{0: list<list<bool>>, 1: list<list<bool>>}
     */
    private static function buildFunctionMatrix(): array
    {
        $n = self::VERSION_SIZE;
        $matrix = array_fill(0, $n, array_fill(0, $n, false));
        $isFunction = array_fill(0, $n, array_fill(0, $n, false));

        // Timing patterns
        for ($i = 0; $i < $n; $i++) {
            $dark = $i % 2 === 0;
            $matrix[6][$i] = $dark;
            $isFunction[6][$i] = true;
            $matrix[$i][6] = $dark;
            $isFunction[$i][6] = true;
        }

        // Finder patterns + 1-module white separators
        self::drawFinder($matrix, $isFunction, 0, 0);
        self::drawFinder($matrix, $isFunction, 0, $n - 7);
        self::drawFinder($matrix, $isFunction, $n - 7, 0);

        // Single alignment pattern at (30, 30) for Version 5
        self::drawAlignment($matrix, $isFunction, 30, 30);

        // Dark module
        $matrix[29][8] = true;
        $isFunction[29][8] = true;

        // Reserve format info areas so data bit placement skips them
        for ($i = 0; $i <= 8; $i++) {
            $isFunction[8][$i] = true;
            $isFunction[$i][8] = true;
        }
        for ($i = 0; $i < 8; $i++) {
            $isFunction[8][$n - 1 - $i] = true;
            $isFunction[$n - 1 - $i][8] = true;
        }

        return [$matrix, $isFunction];
    }

    /**
     * @param  list<list<bool>>  $matrix
     * @param  list<list<bool>>  $isFunction
     */
    private static function drawFinder(array &$matrix, array &$isFunction, int $top, int $left): void
    {
        $n = self::VERSION_SIZE;

        for ($dr = -1; $dr <= 7; $dr++) {
            for ($dc = -1; $dc <= 7; $dc++) {
                $r = $top + $dr;
                $c = $left + $dc;
                if ($r < 0 || $r >= $n || $c < 0 || $c >= $n) {
                    continue;
                }

                $dist = max(abs($dr - 3), abs($dc - 3));
                $matrix[$r][$c] = $dist !== 2 && $dist !== 4;
                $isFunction[$r][$c] = true;
            }
        }
    }

    /**
     * @param  list<list<bool>>  $matrix
     * @param  list<list<bool>>  $isFunction
     */
    private static function drawAlignment(array &$matrix, array &$isFunction, int $centerR, int $centerC): void
    {
        for ($dr = -2; $dr <= 2; $dr++) {
            for ($dc = -2; $dc <= 2; $dc++) {
                $r = $centerR + $dr;
                $c = $centerC + $dc;
                $matrix[$r][$c] = max(abs($dr), abs($dc)) !== 1;
                $isFunction[$r][$c] = true;
            }
        }
    }

    /**
     * @param  list<list<bool>>  $matrix
     * @param  list<list<bool>>  $isFunction
     * @param  list<int>  $codewords
     */
    private static function placeDataBits(array &$matrix, array $isFunction, array $codewords): void
    {
        $n = self::VERSION_SIZE;
        $bitIndex = 0;
        $totalBits = count($codewords) * 8;
        $upward = true;

        for ($right = $n - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }

            for ($step = 0; $step < $n; $step++) {
                $r = $upward ? ($n - 1 - $step) : $step;

                for ($dx = 0; $dx < 2; $dx++) {
                    $c = $right - $dx;
                    if ($isFunction[$r][$c]) {
                        continue;
                    }

                    $bit = 0;
                    if ($bitIndex < $totalBits) {
                        $byte = $codewords[intdiv($bitIndex, 8)];
                        $bit = ($byte >> (7 - ($bitIndex % 8))) & 1;
                    }
                    $bitIndex++;

                    // Mask 0: (row + col) % 2 == 0
                    $masked = $bit ^ ((($r + $c) % 2 === 0) ? 1 : 0);
                    $matrix[$r][$c] = $masked === 1;
                }
            }

            $upward = ! $upward;
        }
    }

    /**
     * @param  list<list<bool>>  $matrix
     */
    private static function writeFormatInfo(array &$matrix, int $formatBits): void
    {
        $n = self::VERSION_SIZE;

        for ($i = 0; $i <= 5; $i++) {
            $bit = (($formatBits >> (14 - $i)) & 1) === 1;
            $matrix[8][$i] = $bit;
        }
        $matrix[8][7] = (($formatBits >> 8) & 1) === 1;
        $matrix[8][8] = (($formatBits >> 7) & 1) === 1;
        $matrix[7][8] = (($formatBits >> 6) & 1) === 1;
        for ($i = 0; $i <= 5; $i++) {
            $matrix[5 - $i][8] = (($formatBits >> (5 - $i)) & 1) === 1;
        }

        for ($i = 0; $i <= 6; $i++) {
            $matrix[$n - 1 - $i][8] = (($formatBits >> (14 - $i)) & 1) === 1;
        }
        for ($i = 0; $i <= 7; $i++) {
            $matrix[8][$n - 8 + $i] = (($formatBits >> (7 - $i)) & 1) === 1;
        }
    }
}
