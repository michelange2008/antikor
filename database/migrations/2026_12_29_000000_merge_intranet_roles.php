<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $admin = Role::findOrCreate('antikor', 'web');
            $guest = Role::findOrCreate('invité', 'web');
            $legacy = Role::where('guard_name', 'web')->where('name', 'webmin')->first();

            if ($legacy) {
                $admin->permissions()->syncWithoutDetaching($legacy->permissions->modelKeys());
                $admin->users()->syncWithoutDetaching($legacy->users->modelKeys());
                $legacy->delete();
            }

            $guest->users()->detach($admin->users()->get()->modelKeys());
            $guest->users()->syncWithoutDetaching(User::doesntHave('roles')->pluck('id')->all());
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        throw new RuntimeException('La fusion des rôles est irréversible sans sauvegarde des anciennes affectations.');
    }
};
