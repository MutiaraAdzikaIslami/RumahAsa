@props([
    'name',
    'value' => null,
    'placeholder' => '0',
    'required' => false,
    'id' => null,
    'inputClass' => 'w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-forest/20 focus:border-forest text-slate-700 shadow-sm',
    'prefix' => 'Rp',
    'variant' => 'floating', // 'floating' | 'addon' | 'plain'
])

@php
    $rawParsed = \App\Support\NominalFormatter::parse($value);
    $initialRaw = ($rawParsed !== null && $rawParsed !== '') ? (string) $rawParsed : '';
    $initialDisplay = \App\Support\NominalFormatter::formatInput($value);
    $uid = $id ?: ('nominal_' . $name . '_' . uniqid());
@endphp

<div
    x-data="{
        display: @js($initialDisplay),
        raw: @js($initialRaw),
        formatFromInput(val) {
            // Sisakan hanya digit dan koma (maksimal satu koma untuk desimal)
            let cleaned = String(val || '').replace(/[^0-9,]/g, '');
            const firstComma = cleaned.indexOf(',');
            let intPart = cleaned;
            let decPart = null;

            if (firstComma !== -1) {
                intPart = cleaned.slice(0, firstComma);
                decPart = cleaned.slice(firstComma + 1).replace(/,/g, '').slice(0, 2);
            }

            // Hilangkan leading zero berlebih kecuali jika tepat 0
            intPart = intPart.replace(/^0+(?=\d)/, '');

            if (intPart === '' && decPart === null) {
                this.display = '';
                this.raw = '';
                return;
            }

            if (intPart === '' && decPart !== null) {
                intPart = '0';
            }

            const formattedInt = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            this.display = decPart !== null ? `${formattedInt},${decPart}` : formattedInt;
            this.raw = decPart !== null && decPart !== '' ? `${intPart}.${decPart}` : intPart;
        }
    }"
    class="w-full"
>
    @if ($variant === 'addon')
        <div class="flex items-center rounded-xl border border-slate-200 overflow-hidden focus-within:ring-2 focus-within:ring-forest/20 focus-within:border-forest bg-white">
            @if ($prefix)
                <span class="px-3.5 py-2.5 bg-slate-50 border-r border-slate-200 text-xs font-bold text-slate-600">{{ $prefix }}</span>
            @endif
            <input
                type="text"
                id="{{ $uid }}"
                inputmode="decimal"
                autocomplete="off"
                x-model="display"
                @input="formatFromInput($event.target.value)"
                placeholder="{{ $placeholder }}"
                {{ $required ? 'required' : '' }}
                class="{{ $inputClass }}"
            >
        </div>
    @elseif ($variant === 'plain')
        <input
            type="text"
            id="{{ $uid }}"
            inputmode="decimal"
            autocomplete="off"
            x-model="display"
            @input="formatFromInput($event.target.value)"
            placeholder="{{ $placeholder }}"
            {{ $required ? 'required' : '' }}
            class="{{ $inputClass }}"
        >
    @else
        <div class="relative">
            @if ($prefix)
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400 pointer-events-none">{{ $prefix }}</span>
            @endif
            <input
                type="text"
                id="{{ $uid }}"
                inputmode="decimal"
                autocomplete="off"
                x-model="display"
                @input="formatFromInput($event.target.value)"
                placeholder="{{ $placeholder }}"
                {{ $required ? 'required' : '' }}
                class="{{ $inputClass }}"
            >
        </div>
    @endif

    <input type="hidden" name="{{ $name }}" :value="raw">
</div>
