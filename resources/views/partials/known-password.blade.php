{{-- a password that the panel does not know yet, written by whoever has it; nothing changes on the server --}}
<form method="POST" action="{{ route('admin.subscriptions.password', $subscription) }}" x-data="{ open: false }" class="mt-4">
    @csrf
    <input type="hidden" name="known" value="{{ $of }}">
    <button type="button" x-show="!open" @click="open = true; $nextTick(() => ($refs.name || $refs.word).focus())" class="text-sm font-semibold text-blue-400 hover:text-blue-300">{{ ($login ?? false) ? __('Write the login here') : __('I know the password') }}</button>
    <div x-show="open" x-cloak class="flex flex-wrap items-center gap-2">
        @if($login ?? false)
        <input type="text" name="panel_user" x-ref="name" required maxlength="64" autocomplete="off" placeholder="{{ __('Username') }}" aria-label="{{ __('Username') }}" class="bg-gray-950 border border-gray-700 text-white font-mono text-sm rounded-lg px-3 py-2 flex-1" style="min-width:12rem">
        @endif
        <input type="text" name="new_password" placeholder="{{ __('Password') }}" x-ref="word" required maxlength="200" autocomplete="off" aria-label="{{ __('Password') }}" class="bg-gray-950 border border-gray-700 text-white font-mono text-sm rounded-lg px-3 py-2 flex-1" style="min-width:12rem">
        <button class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">{{ __('Save') }}</button>
        <button type="button" @click="open = false" class="text-gray-400 text-sm px-2 py-2">{{ __('Cancel') }}</button>
        <p class="text-xs text-gray-400 w-full">{{ __('It is only saved here: nothing changes on the server.') }}</p>
    </div>
</form>
