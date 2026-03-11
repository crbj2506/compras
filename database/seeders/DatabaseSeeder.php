<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach (RoleName::values() as $roleName) {
            Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
        }

        $admUser = User::query()->updateOrCreate(
            ['email' => 'adm@example.com'],
            ['name' => 'adm', 'password' => '12345678'],
        );
        $admUser->syncRoles(RoleName::values());

        $usuarios = [
            ['name' => 'Solicitante', 'email' => 'solicitante@example.com', 'role' => RoleName::Solicitante->value],
            ['name' => 'Assistente', 'email' => 'assistente@example.com', 'role' => RoleName::Assistente->value],
            ['name' => 'Orcamentista', 'email' => 'orcamentista@example.com', 'role' => RoleName::Orcamentista->value],
            ['name' => 'Comprador', 'email' => 'comprador@example.com', 'role' => RoleName::Comprador->value],
            ['name' => 'SSA', 'email' => 'ssa@example.com', 'role' => RoleName::SSA->value],
            ['name' => 'Almoxarifado', 'email' => 'almoxarifado@example.com', 'role' => RoleName::Almoxarifado->value],
        ];

        foreach ($usuarios as $usuarioData) {
            $user = User::query()->updateOrCreate(
                ['email' => $usuarioData['email']],
                [
                    'name' => $usuarioData['name'],
                    'password' => $usuarioData['password'] ?? 'password',
                ],
            );

            $user->syncRoles([$usuarioData['role']]);
        }
    }
}
