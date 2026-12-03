<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

#[Signature('app:sync-super-admin')]
#[Description('Sinkronkan username & password Super Admin dari env SUPER_ADMIN_USERNAME / SUPER_ADMIN_PASSWORD dan putus sesi lama')]
class SyncSuperAdmin extends Command
{
    public function handle(): int
    {
        $username = trim((string) (getenv('SUPER_ADMIN_USERNAME') ?: ($_ENV['SUPER_ADMIN_USERNAME'] ?? '')));
        $password = (string) (getenv('SUPER_ADMIN_PASSWORD') ?: ($_ENV['SUPER_ADMIN_PASSWORD'] ?? ''));

        if ($username === '' || strlen($username) > 100 || preg_match('/^[A-Za-z0-9_-]+$/', $username) !== 1) {
            $this->error('SUPER_ADMIN_USERNAME harus diisi (maks 100 karakter, hanya huruf, angka, strip, atau garis bawah).');

            return self::FAILURE;
        }

        if (strlen($password) < 8) {
            $this->error('SUPER_ADMIN_PASSWORD minimal 8 karakter.');

            return self::FAILURE;
        }

        $existing = TenantContext::withoutScope(fn () => User::where('role', User::ROLE_SUPER_ADMIN)->first());

        $conflict = TenantContext::withoutScope(function () use ($username, $existing): ?User {
            return User::whereRaw('LOWER(username) = ?', [strtolower($username)])
                ->when($existing !== null, fn ($query) => $query->whereKeyNot($existing->id))
                ->first();
        });

        if ($conflict !== null) {
            $this->error("Username @{$username} sudah digunakan akun lain.");

            return self::FAILURE;
        }

        if ($existing !== null) {
            $existing->forceFill([
                'username' => $username,
                'password' => $password,
                'remember_token' => null,
            ])->save();

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $existing->id)->delete();
            }

            $this->info("Super Admin @{$existing->username} berhasil diperbarui dan seluruh sesi lamanya diputus.");

            return self::SUCCESS;
        }

        $created = User::create([
            'name' => 'Super Admin',
            'username' => $username,
            'password' => $password,
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $this->info("Super Admin @{$created->username} berhasil dibuat.");

        return self::SUCCESS;
    }
}
