<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        Role::findOrCreate('fevec', 'web');
    }

    public function down(): void
    {
        $role = Role::findByName('fevec', 'web');
        if ($role->users()->exists()) {
            throw new RuntimeException('Réattribuez les comptes fevec avant de retirer ce rôle.');
        }

        $role->delete();
    }
};
