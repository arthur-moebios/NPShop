<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\AdminGovernance;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

class SyncAdminGovernanceRoles extends Command
{
    protected $signature = 'admin:sync-governance-roles';

    protected $description = 'Cria os perfis padrao do admin e sincroniza as permissoes de cada dominio.';

    public function handle(): int
    {
        $rolesMap = [
            'admin.super' => AdminGovernance::allPermissions(),
            'admin.governance' => ['admin.governance.view', 'admin.governance.manage'],
            'admin.finance' => ['admin.finance.view', 'admin.finance.manage'],
            'admin.support' => ['admin.support.view', 'admin.support.manage'],
            'admin.catalog' => ['admin.catalog.view', 'admin.catalog.manage'],
            'admin.infra' => ['admin.infra.view', 'admin.infra.manage'],
            'admin.user_ops' => ['admin.user_ops.view', 'admin.user_ops.manage'],
            'admin.commercial' => ['admin.commercial.view', 'admin.commercial.manage'],
        ];

        foreach ($rolesMap as $roleName => $permissions) {
            $role = Role::query()->firstOrCreate(['name' => $roleName]);
            $role->syncPermissions($permissions);
            $this->line("Role sincronizada: {$roleName}");
        }

        $superAdmins = User::query()->get()->filter->isSuperAdmin();
        foreach ($superAdmins as $user) {
            if (!$user->hasRole('admin.super')) {
                $user->assignRole('admin.super');
            }
        }

        app('cache')->forget('spatie.permission.cache');

        $this->info('Roles administrativas sincronizadas com sucesso.');

        return self::SUCCESS;
    }
}
