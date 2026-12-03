<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class UserSeeder extends Seeder
{
    /**
     * Membuat akun admin dan owner dari config/seeding.php.
     */
    public function run(): void
    {
        foreach ([UserRole::Admin, UserRole::Owner] as $role) {
            $account = config("seeding.{$role->value}");

            if (app()->isProduction() && $account['password'] === 'password') {
                throw new RuntimeException('Isi SEED_'.strtoupper($role->value).'_PASSWORD di .env sebelum seeding production.');
            }

            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'role' => $role,
                    'password' => $account['password'],
                ],
            );
        }
    }
}
