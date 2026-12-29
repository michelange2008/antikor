@if (session('login_code.expires', 0) > now()->timestamp)
    <form class="mb-5 space-y-3 border-b pb-5" method="POST" action="{{ route('login.code') }}">
        @csrf
        <p>Ouvrez le lien dans ce navigateur ou, si vous consultez vos e-mails sur un autre appareil, saisissez le code ici.</p>
        <div>
            <x-forms.input-label for="code" value="Code à 6 chiffres" />
            <x-forms.text-input id="code" name="code" class="mt-1 w-full text-center text-xl tracking-widest"
                type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required />
            <x-forms.input-error :messages="$errors->get('code')" class="mt-2" />
        </div>
        <x-buttons.success-button class="w-full">{{ auth()->check() ? 'Confirmer mon identité' : 'Se connecter' }}</x-buttons.success-button>
    </form>
@endif
