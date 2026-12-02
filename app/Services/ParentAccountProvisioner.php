<?php

namespace App\Services;

use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Str;

class ParentAccountProvisioner
{
    /**
     * Normalize an Indonesian WhatsApp / phone number into local 08... digits.
     */
    public static function normalizeWhatsapp(?string $raw): string
    {
        $digits = preg_replace('/\D+/', '', trim((string) $raw));
        if ($digits === '' || $digits === null) {
            return '';
        }

        if (str_starts_with($digits, '62') && strlen($digits) >= 10) {
            return '0'.substr($digits, 2);
        }

        if (str_starts_with($digits, '8') && strlen($digits) >= 9) {
            return '0'.$digits;
        }

        return $digits;
    }

    /**
     * Convert a phone number into an international 62... format for wa.me links.
     */
    public static function toWaMeNumber(?string $phone): string
    {
        $normalized = self::normalizeWhatsapp($phone);
        if ($normalized === '') {
            return '';
        }

        if (str_starts_with($normalized, '0')) {
            return '62'.substr($normalized, 1);
        }

        return $normalized;
    }

    /**
     * Find an existing parent account in the active institution by WhatsApp number
     * (auto-merging siblings) or provision a new unique wali_murid account.
     *
     * @return array{parent: User, created: bool, password: ?string}
     */
    public static function findOrCreateForStudent(Student $student, ?string $rawPhone, ?string $rawName = null): array
    {
        $phone = self::normalizeWhatsapp($rawPhone);

        if ($phone !== '') {
            $existing = User::where('role', User::ROLE_WALI_MURID)
                ->where(function ($query) use ($phone): void {
                    $query->where('phone', $phone)->orWhere('username', $phone);
                })
                ->first();

            if ($existing) {
                if (blank($existing->phone)) {
                    $existing->update(['phone' => $phone]);
                }

                $student->parents()->syncWithoutDetaching([$existing->id]);

                return [
                    'parent' => $existing,
                    'created' => false,
                    'password' => null,
                ];
            }
        }

        $displayName = filled($rawName) ? trim($rawName) : "Wali {$student->name}";
        $baseUsername = $phone !== '' ? $phone : self::slugBaseUsername($displayName);

        $username = $baseUsername;
        $suffix = 2;
        while (TenantContext::withoutScope(fn () => User::whereRaw('LOWER(username) = ?', [strtolower($username)])->exists())) {
            $username = "{$baseUsername}_{$suffix}";
            $suffix++;
        }

        $temporaryPassword = Str::password(10, symbols: false);
        $parent = User::create([
            'name' => $displayName,
            'username' => $username,
            'phone' => $phone !== '' ? $phone : null,
            'password' => $temporaryPassword,
            'role' => User::ROLE_WALI_MURID,
        ]);

        $student->parents()->syncWithoutDetaching([$parent->id]);

        return [
            'parent' => $parent,
            'created' => true,
            'password' => $temporaryPassword,
        ];
    }

    private static function slugBaseUsername(string $name): string
    {
        $slug = substr(Str::slug($name, '_'), 0, 40);

        return $slug !== '' ? "wali_{$slug}" : 'wali_murid';
    }
}
