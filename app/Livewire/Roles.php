<?php

namespace App\Livewire;

use App\Traits\RequiresAntikor;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class Roles extends Component
{
    use RequiresAntikor;

    public function render()
    {
        return view('livewire.roles', [
            'roles' => Role::with('users')->where('guard_name', 'web')->orderBy('name')->get(),
        ]);
    }
}
