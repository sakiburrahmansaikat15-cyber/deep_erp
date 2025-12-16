<?php

namespace App\Console\Commands;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;

class RbacBootstrap extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'nexaerp:rbac:bootstrap {--user= : User email or UUID to assign the super-admin role to}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Bootstrap RBAC: create super-admin role/permission and optionally assign to a user.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $superAdminSlug = config('nexaerp.rbac.super_admin_role', 'super-admin');

        $permission = Permission::query()->updateOrCreate(
            ['slug' => '*'],
            [
                'name' => 'All permissions',
                'group' => 'system',
                'description' => 'Grants access to everything.',
                'is_active' => true,
            ],
        );

        $role = Role::query()->updateOrCreate(
            ['company_id' => null, 'slug' => $superAdminSlug],
            [
                'name' => 'Super Admin',
                'description' => 'Full access to the ERP.',
                'is_system' => true,
                'is_active' => true,
            ],
        );

        $role->permissions()->syncWithoutDetaching([$permission->id]);

        $this->info("RBAC bootstrapped. Role: {$role->slug}, Permission: {$permission->slug}");

        $identifier = $this->option('user');
        if (! $identifier) {
            return self::SUCCESS;
        }

        $user = User::query()
            ->where('email', $identifier)
            ->orWhere('id', $identifier)
            ->first();

        if (! $user) {
            $this->error('User not found (expected email or UUID).');
            return self::FAILURE;
        }

        $user->roles()->syncWithoutDetaching([
            $role->id => [
                'company_id' => null,
                'branch_id' => null,
                'department_id' => null,
                'assigned_by' => null,
            ],
        ]);

        $this->info("Assigned role {$role->slug} to user {$user->email}.");

        return self::SUCCESS;
    }
}
