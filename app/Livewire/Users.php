<?php

namespace App\Livewire;

use App\Models\User;
use App\Traits\RequiresAntikor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Illuminate\Support\Str;

class Users extends Component
{
    use RequiresAntikor;

    public $users;
    public User $user;

    public $name = '';
    public $email = '';
    public string $role = 'invité';

    public $updateMode = false;

    function mount()
    {
        $this->users = User::with('roles')->get();
    }

    function edit(User $user)
    {
        $this->user = $user;
        $this->updateMode = true;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->getRoleNames()->first() ?? 'invité';
    }

    function create()
    {
        $this->validate([
            'role' => ['required', Rule::in(User::INTRANET_ROLES)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:'.User::class],
        ]);
        DB::transaction(function () {
            $user = User::create([
                'name' => $this->name,
                'email' => $this->email,
                // Colonne obligatoire et empreinte utilisée par le cookie Laravel.
                'password' => Hash::make(Str::random(64)),
            ]);
            $user->syncRoles($this->role);
        });
        $this->maj();
    }

    function update()
    {
        $this->validate([
            'role' => ['required', Rule::in(User::INTRANET_ROLES)],
            'name' => ['required', 'string', 'max:255'],
        ]);
        if ($this->role !== 'antikor' && $this->user->isLastAdministrator()) {
            $this->addError('role', 'Attribuez d’abord le rôle antikor à un autre compte.');

            return;
        }

        DB::transaction(function () {
            $this->user->update(['name' => $this->name]);
            $this->user->syncRoles($this->role);
        });
        $this->maj();
    }

    function cancel()
    {
        $this->maj();
    }

    function delete(User $user)
    {
        if ($user->isLastAdministrator()) {
            $this->addError('delete', 'Le dernier administrateur ne peut pas être supprimé.');

            return;
        }

        $user->delete();
        $this->maj();
    }

    function maj()
    {
        $this->name='';
        $this->email = '';
        $this->updateMode = false;
        $this->role = 'invité';
        $this->users = User::with('roles')->get();
    }

    public function render()
    {
        return view('livewire.users');
    }
}
