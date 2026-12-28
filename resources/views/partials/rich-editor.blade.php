{{-- Visual editor for a whole HTML page. The page is edited inside a frame that keeps its own
     <head> and styles; scripts do not run while editing. The textarea is what gets saved.
     Parameters: $name (field name), $value (the HTML). --}}
<div class="cs-editor border border-gray-700/50 rounded-xl overflow-hidden bg-gray-950">
    <div class="flex flex-wrap items-center gap-1 p-2 border-b border-gray-800 bg-gray-900">
        <div class="flex rounded-lg border border-gray-700 overflow-hidden mr-2 text-xs font-bold">
            <button type="button" data-mode="visual" class="px-3 py-1.5">{{ __('Visual') }}</button>
            <button type="button" data-mode="html" class="px-3 py-1.5">HTML</button>
        </div>
        <div data-tools class="flex flex-wrap items-center gap-1">
            <select data-block class="bg-gray-950 border border-gray-700 text-gray-300 rounded-lg text-xs py-1.5 pl-2 pr-7">
                <option value="">{{ __('Style') }}</option>
                <option value="p">{{ __('Paragraph') }}</option>
                <option value="h1">{{ __('Heading') }} 1</option>
                <option value="h2">{{ __('Heading') }} 2</option>
                <option value="h3">{{ __('Heading') }} 3</option>
            </select>
            @foreach([
                ['bold', 'fa-bold', 'Bold'], ['italic', 'fa-italic', 'Italic'], ['underline', 'fa-underline', 'Underline'], ['strikeThrough', 'fa-strikethrough', 'Strikethrough'],
                ['insertUnorderedList', 'fa-list-ul', 'Bulleted list'], ['insertOrderedList', 'fa-list-ol', 'Numbered list'],
                ['justifyLeft', 'fa-align-left', 'Align left'], ['justifyCenter', 'fa-align-center', 'Center'], ['justifyRight', 'fa-align-right', 'Align right'],
                ['createLink', 'fa-link', 'Add link'], ['unlink', 'fa-link-slash', 'Remove link'], ['insertImage', 'fa-image', 'Add image'],
                ['removeFormat', 'fa-text-slash', 'Clear formatting'], ['undo', 'fa-rotate-left', 'Undo'], ['redo', 'fa-rotate-right', 'Redo'],
            ] as [$command, $icon, $label])
                <button type="button" data-command="{{ $command }}" title="{{ __($label) }}" class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-800 hover:text-white">
                    <i class="fa-solid {{ $icon }} text-xs"></i>
                </button>
            @endforeach
            <label title="{{ __('Text colour') }}" class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-800 cursor-pointer">
                <i class="fa-solid fa-palette text-xs"></i>
                <input type="color" data-color value="#3b82f6" class="sr-only">
            </label>
        </div>
    </div>
    <iframe sandbox="allow-same-origin" title="{{ __('Visual') }}" class="w-full block bg-white" style="height: 520px"></iframe>
    <textarea name="{{ $name }}" spellcheck="false" class="hidden w-full bg-gray-950 border-0 text-gray-300 px-5 py-4 text-xs font-mono leading-relaxed focus:ring-0" style="height: 520px">{{ $value }}</textarea>
</div>

@once
@push('scripts')
<script>
document.querySelectorAll('.cs-editor').forEach(function (box) {
    const frame = box.querySelector('iframe'), source = box.querySelector('textarea'), tools = box.querySelector('[data-tools]');
    const doc = () => frame.contentDocument;

    // written back only after a change in the visual view, so untouched HTML stays byte for byte
    const sync = () => { source.value = '<!DOCTYPE html>\n' + doc().documentElement.outerHTML; };

    const run = (command, value) => {
        frame.contentWindow.focus();
        doc().execCommand(command, false, value);
        sync();
    };

    // the page being edited has its own scrollbar; this style is never part of the saved HTML
    const paintScrollbar = () => {
        if (!doc() || !('adoptedStyleSheets' in doc())) return;
        const theme = getComputedStyle(document.documentElement);
        const sheet = new frame.contentWindow.CSSStyleSheet();
        sheet.replaceSync('html { scrollbar-width: thin; scrollbar-color: ' + theme.getPropertyValue('--cs-scroll') + ' ' + theme.getPropertyValue('--cs-scroll-track') + '; }');
        doc().adoptedStyleSheets = [sheet];
    };
    new MutationObserver(paintScrollbar).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });

    frame.addEventListener('load', () => {
        paintScrollbar();
        doc().designMode = 'on';
        doc().addEventListener('input', sync);
    });

    const show = mode => {
        const visual = mode === 'visual';
        if (visual) frame.srcdoc = source.value;
        frame.classList.toggle('hidden', !visual);
        source.classList.toggle('hidden', visual);
        tools.classList.toggle('invisible', !visual);
        box.querySelectorAll('[data-mode]').forEach(b => {
            const on = b.dataset.mode === mode;
            b.classList.toggle('bg-blue-600', on);
            b.classList.toggle('text-white', on);
            b.classList.toggle('text-gray-400', !on);
        });
    };

    box.querySelectorAll('[data-mode]').forEach(b => b.addEventListener('click', () => show(b.dataset.mode)));
    box.querySelectorAll('[data-command]').forEach(b => {
        b.addEventListener('mousedown', e => e.preventDefault()); // keep the selection in the page
        b.addEventListener('click', () => {
            const command = b.dataset.command;
            if (command === 'createLink' || command === 'insertImage') {
                const url = prompt(command === 'createLink' ? @json(__('Link address')) : @json(__('Image address')), 'https://');
                if (url && url !== 'https://') run(command, url);
                return;
            }
            run(command);
        });
    });
    box.querySelector('[data-block]').addEventListener('change', e => { if (e.target.value) run('formatBlock', e.target.value); e.target.value = ''; });
    box.querySelector('[data-color]').addEventListener('input', e => run('foreColor', e.target.value));

    show('visual');
});
</script>
@endpush
@endonce
