<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $name = config('recapp.admin.name');
        $username = config('recapp.admin.username');
        $email = config('recapp.admin.email');
        $password = config('recapp.admin.password');

        if (! is_string($name) || trim($name) === ''
            || ! is_string($username) || trim($username) === ''
            || ! is_string($email) || trim($email) === ''
            || ! is_string($password) || trim($password) === '') {
            throw new RuntimeException('Configurazione account Admin incompleta in config/recapp.php.');
        }

        if (app()->isProduction() && $password === 'ChangeMeRecApp2026!') {
            throw new RuntimeException('Scegli una password per RECAPP_ADMIN_PASSWORD: quella di esempio la conosce chiunque abbia il codice.');
        }

        User::query()->firstOrCreate(
            ['email' => strtolower(trim($email))],
            [
                'name' => trim($name),
                'username' => trim($username),
                'password' => $password,
                'role' => UserRole::Admin,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );
    }
}
