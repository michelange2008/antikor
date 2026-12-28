<x-passkey-origin />
<button type="button" class="btn btn-success w-full disabled:opacity-60" hidden
    data-passkey-verify>
    <i class="fa-solid fa-key" aria-hidden="true"></i> {{ $slot }}
</button>
<p class="text-sm text-red-800" role="alert" data-passkey-error></p>
