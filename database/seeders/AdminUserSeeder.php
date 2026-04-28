<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Cria um tenant padrão se não existir
        $tenant = Tenant::firstOrCreate(
            ['slug' => 'clinica-principal'],
            [
                'nome' => 'Clínica Principal',
                'email' => 'contato@clinica.com',
                'telefone' => '(11) 99999-9999',
                'cor_primaria' => '#14b8a6',
                'cor_secundaria' => '#ffffff',
                'ativo' => true,
            ]
        );

        // Cria o usuário admin
        $admin = User::firstOrCreate(
            ['email' => 'admin@dentistry.com'],
            [
                'tenant_id' => $tenant->id,
                'name' => 'Administrador',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        $this->command->info('✅ Usuário admin criado com sucesso!');
        $this->command->info('');
        $this->command->info('📧 Email: admin@dentistry.com');
        $this->command->info('🔑 Senha: admin123');
        $this->command->info('');
        $this->command->warn('⚠️  IMPORTANTE: Altere a senha após o primeiro login!');
    }
}
