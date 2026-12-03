<?php

namespace App\Services;

use InvalidArgumentException;

class TotpService
{
    public const PERIOD = 30;

    public const DIGITS = 6;

    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function generateSecret(int $bytes = 20): string
    {
        return self::base32Encode(random_bytes($bytes));
    }

    public static function base32Encode(string $binary): string
    {
        if ($binary === '') {
            return '';
        }

        $output = '';
        $buffer = 0;
        $bitsLeft = 0;
        $length = strlen($binary);

        for ($i = 0; $i < $length; $i++) {
            $buffer = ($buffer << 8) | ord($binary[$i]);
            $bitsLeft += 8;

            while ($bitsLeft >= 5) {
                $bitsLeft -= 5;
                $output .= self::BASE32_ALPHABET[($buffer >> $bitsLeft) & 0x1F];
            }
        }

        if ($bitsLeft > 0) {
            $output .= self::BASE32_ALPHABET[($buffer << (5 - $bitsLeft)) & 0x1F];
        }

        return $output;
    }

    public static function base32Decode(string $secret): string
    {
        $clean = strtoupper((string) preg_replace('/[\s=\-]+/', '', $secret));
        if ($clean === '') {
            return '';
        }

        $output = '';
        $buffer = 0;
        $bitsLeft = 0;
        $length = strlen($clean);

        for ($i = 0; $i < $length; $i++) {
            $pos = strpos(self::BASE32_ALPHABET, $clean[$i]);
            if ($pos === false) {
                throw new InvalidArgumentException('Invalid Base32 character in TOTP secret.');
            }

            $buffer = ($buffer << 5) | $pos;
            $bitsLeft += 5;

            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $output;
    }

    public static function codeForStep(string $secret, int $step): string
    {
        $key = self::base32Decode($secret);
        if ($key === '') {
            throw new InvalidArgumentException('TOTP secret must not be empty.');
        }

        $counter = pack('N2', ($step >> 32) & 0xFFFFFFFF, $step & 0xFFFFFFFF);
        $hash = hash_hmac('sha1', $counter, $key, true);
        $offset = ord($hash[19]) & 0x0F;

        $binary = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);

        $otp = $binary % (10 ** self::DIGITS);

        return str_pad((string) $otp, self::DIGITS, '0', STR_PAD_LEFT);
    }

    public static function currentCode(string $secret, ?int $timestamp = null): string
    {
        $step = intdiv($timestamp ?? time(), self::PERIOD);

        return self::codeForStep($secret, $step);
    }

    /**
     * Verify a 6-digit TOTP code within ±$window steps while preventing replay
     * of codes from $lastUsedStep or earlier. Returns the matched time-step on
     * success, or null when invalid.
     */
    public static function verify(
        string $secret,
        string $code,
        ?int $lastUsedStep = null,
        int $window = 1,
        ?int $timestamp = null,
    ): ?int {
        $clean = (string) preg_replace('/[\s\-]+/', '', $code);
        if (preg_match('/^\d{6}$/', $clean) !== 1) {
            return null;
        }

        $currentStep = intdiv($timestamp ?? time(), self::PERIOD);

        for ($offset = -$window; $offset <= $window; $offset++) {
            $step = $currentStep + $offset;
            if ($step < 0) {
                continue;
            }
            if ($lastUsedStep !== null && $step <= $lastUsedStep) {
                continue;
            }
            if (hash_equals(self::codeForStep($secret, $step), $clean)) {
                return $step;
            }
        }

        return null;
    }

    public static function provisioningUri(string $issuer, string $accountName, string $secret): string
    {
        $safeIssuer = trim($issuer) !== '' ? trim($issuer) : 'LPS';
        $safeAccount = substr(trim($accountName) !== '' ? trim($accountName) : 'superadmin', 0, 28);
        $label = rawurlencode("{$safeIssuer}:{$safeAccount}");

        return 'otpauth://totp/'.$label.'?secret='.strtoupper(trim($secret)).'&issuer='.rawurlencode($safeIssuer);
    }

    public static function formatSecret(string $secret): string
    {
        return trim(chunk_split(strtoupper($secret), 4, ' '));
    }
}
