<label class="mt-4 block">
    <span class="font-semibold">Rôle</span>
    <select wire:model="role" class="mt-1 w-full rounded-md">
        <option value="invité">invité — consultation</option>
        <option value="fevec">fevec — consultation et gestion des aliments</option>
        <option value="antikor">antikor — administration</option>
    </select>
</label>
<x-forms.input-error :messages="$errors->get('role')" class="mt-2" />
