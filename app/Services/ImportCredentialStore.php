<?php

namespace App\Services;

use App\Models\Institution;

class ImportCredentialStore
{
    public const SESSION_KEY = 'import_credentials_batch';

    /**
     * Store newly generated account credentials in the current session for one-time download/sharing.
     *
     * @param  list<array{role_label: string, name: string, context: string, username: string, password: string, phone: ?string}>  $credentials
     */
    public static function put(array $credentials): void
    {
        if ($credentials === []) {
            return;
        }

        $institution = Institution::current();
        $institutionId = TenantContext::getTenantId() ?? $institution->id;
        $token = $institution->token ?? 'LPS';

        session()->put(self::SESSION_KEY, [
            'institution_id' => $institutionId,
            'institution_name' => $institution->name,
            'institution_token' => $token,
            'portal_url' => route('gateway.direct', $token),
            'created_at' => now()->toIso8601String(),
            'items' => array_values($credentials),
        ]);
    }

    /**
     * Retrieve stored credentials if they belong to the active institution.
     *
     * @return array{
     *     institution_id: int|null,
     *     institution_name: string,
     *     institution_token: string,
     *     portal_url: string,
     *     created_at: string,
     *     items: list<array{role_label: string, name: string, context: string, username: string, password: string, phone: ?string}>
     * }|null
     */
    public static function get(): ?array
    {
        $data = session(self::SESSION_KEY);
        if (! is_array($data) || empty($data['items'])) {
            return null;
        }

        if (($data['institution_id'] ?? null) !== TenantContext::getTenantId()) {
            return null;
        }

        return $data;
    }

    public static function has(): bool
    {
        return self::get() !== null;
    }

    public static function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    /**
     * Build a pre-filled WhatsApp click-to-chat URL for distributing initial login credentials.
     *
     * @param  array{role_label: string, name: string, context: string, username: string, password: string, phone: ?string}  $item
     */
    public static function whatsappShareUrl(array $item, string $institutionName, string $portalUrl): string
    {
        $wa = ParentAccountProvisioner::toWaMeNumber($item['phone'] ?? null);
        if ($wa === '') {
            return '';
        }

        $message = "Assalamu'alaikum {$item['name']},\n\n"
            ."Akun LPS ({$item['role_label']}) Anda di {$institutionName} telah aktif.\n"
            ."Username: {$item['username']}\n"
            ."Kata Sandi Sementara: {$item['password']}\n\n"
            ."Masuk melalui: {$portalUrl}\n"
            .'Demi keamanan, segera ganti kata sandi melalui menu "Ubah Kata Sandi" setelah login pertama.';

        return "https://wa.me/{$wa}?text=".rawurlencode($message);
    }
}
