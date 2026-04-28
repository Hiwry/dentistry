<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdminUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user:create-admin 
                            {--name= : Nome do usuário}
                            {--email= : Email do usuário}
                            {--password= : Senha do usuário}
                            {--tenant= : ID do tenant (opcional)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cria um novo usuário administrador';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🦷 Criando usuário administrador...');
        $this->newLine();

        // Coleta os dados
        $name = $this->option('name') ?: $this->ask('Nome do administrador');
        $email = $this->option('email') ?: $this->ask('Email');
        $password = $this->option('password') ?: $this->secret('Senha (mínimo 6 caracteres)');

        // Valida os dados
        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
        ]);

        if ($validator->fails()) {
            $this->error('❌ Erro na validação:');
            foreach ($validator->errors()->all() as $error) {
                $this->error('  • ' . $error);
            }
            return 1;
        }

        // Verifica ou cria tenant
        $tenantId = $this->option('tenant');
        
        if (!$tenantId) {
            $tenant = Tenant::first();
            
            if (!$tenant) {
                $this->warn('⚠️  Nenhum tenant encontrado. Criando tenant padrão...');
                $tenant = Tenant::create([
                    'nome' => 'Clínica Principal',
                    'slug' => 'clinica-principal',
                    'email' => $email,
                    'cor_primaria' => '#14b8a6',
                    'cor_secundaria' => '#ffffff',
                    'ativo' => true,
                ]);
                $this->info('✅ Tenant criado: ' . $tenant->nome);
            }
            
            $tenantId = $tenant->id;
        }

        // Cria o usuário
        $user = User::create([
            'tenant_id' => $tenantId,
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $this->newLine();
        $this->info('✅ Usuário administrador criado com sucesso!');
        $this->newLine();
        $this->table(
            ['Campo', 'Valor'],
            [
                ['ID', $user->id],
                ['Nome', $user->name],
                ['Email', $user->email],
                ['Role', $user->role],
                ['Tenant ID', $user->tenant_id],
            ]
        );
        $this->newLine();
        $this->info('🔐 Você pode fazer login em: ' . url('/login'));

        return 0;
    }
}
