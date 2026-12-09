<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Cria o administrador inicial. Em produção defina ADMIN_EMAIL e ADMIN_PASSWORD
     * no .env antes de rodar `php artisan db:seed`, ou troque a senha no primeiro acesso.
     */
    public function run(): void
    {
        $this->call([SettingSeeder::class, CatalogSeeder::class, SlideSeeder::class, BlogSeeder::class]);

        $email = env('ADMIN_EMAIL', 'admin@exemplo.com.br');
        $password = env('ADMIN_PASSWORD') ?: ($this->isLocal() ? 'password' : Str::password(16));

        if (User::where('email', $email)->exists()) {
            return;
        }

        (new User)
            ->fill(['name' => 'Administrador', 'email' => $email, 'password' => $password, 'role' => UserRole::Admin, 'active' => true])
            ->forceFill(['email_verified_at' => now()])
            ->save();

        $this->command?->info("Administrador criado: {$email}");

        if (! env('ADMIN_PASSWORD')) {
            $this->command?->warn("Senha: {$password} (troque após o primeiro acesso)");
        }
    }

    private function isLocal(): bool
    {
        return app()->environment(['local', 'testing']);
    }
}
