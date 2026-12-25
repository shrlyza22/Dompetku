@props(['mood' => 'senang'])

{{-- Kocek, maskot Dompetku. mood: senang, cemas, boncos, tidur --}}
<svg viewBox="0 0 240 226" fill="none" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->merge(['class' => 'maskot']) }}>
    <ellipse cx="121" cy="214" rx="72" ry="6" class="fill-stone-900/10 dark:fill-white/10"/>

    {{-- Kaki dan tangan --}}
    <g class="stroke-[#6E3722] dark:stroke-[#EDAD8F]" stroke-width="6">
        <path d="M94 178 C93 190 95 199 93 208 L82 210"/>
        <path d="M147 178 C149 190 146 199 148 208 L160 209"/>
        @if ($mood === 'senang')
            <path d="M54 134 C42 140 35 148 34 160"/>
            <path class="maskot-lambai" d="M187 126 C201 119 207 106 207 90 M207 90 L200 82 M207 90 L215 83"/>
        @elseif ($mood === 'cemas')
            <path d="M54 142 C42 150 48 163 66 157"/>
            <path d="M187 140 C199 149 193 162 175 157"/>
        @elseif ($mood === 'boncos')
            <path d="M54 134 C37 131 31 118 27 107 M27 107 L18 104 M27 107 L30 97"/>
            <path d="M187 132 C203 130 210 117 214 106 M214 106 L211 96 M214 106 L224 103"/>
        @else
            <path d="M54 142 C46 151 45 161 48 170"/>
            <path d="M187 140 C195 150 196 160 193 169"/>
        @endif
    </g>

    {{-- Isi dompet --}}
    @if ($mood === 'senang')
        <g stroke="#4F5D38" stroke-width="4">
            <path d="M82 76 L74 30 L130 20 L139 74 Z" fill="#B7C393"/>
            <path d="M112 76 L120 27 L176 37 L167 82 Z" fill="#D2D9BA"/>
            <circle cx="146" cy="55" r="9" fill="#F5F6F0"/>
            <path d="M86 43 L95 41"/>
        </g>
    @elseif ($mood === 'cemas')
        <path d="M102 78 L106 45 L151 50 L147 80 Z" fill="#D2D9BA" stroke="#4F5D38" stroke-width="4"/>
        <circle cx="127" cy="62" r="6" fill="#F5F6F0" stroke="#4F5D38" stroke-width="3.5"/>
    @elseif ($mood === 'boncos')
        {{-- Tutupnya terbuka, isinya cuma ngengat --}}
        <path d="M59 84 C61 60 68 47 80 45 L164 42 C176 43 182 58 184 82 Z" fill="#6E3722" stroke="#4A2618" stroke-width="5"/>
        <g class="maskot-terbang">
            <path d="M129 37 C126 28 121 24 116 21 M124 13 C117 4 104 5 106 14 C107 21 116 22 124 18 M126 13 C131 3 144 2 144 11 C144 19 135 21 127 18" stroke="#8A7F76" stroke-width="3.5" fill="#E7E0D6"/>
            <path d="M125 11 L125 22" stroke="#57534E" stroke-width="5"/>
        </g>
        <path d="M96 33 L93 26 M152 30 L157 24" class="stroke-stone-400" stroke-width="3.5"/>
    @endif

    {{-- Badan --}}
    <path d="M56 92 C56 80 64 73 76 73 L168 71 C180 71 187 79 187 91 L189 163 C189 175 181 182 169 182 L73 184 C61 184 54 176 54 164 Z" fill="#CC6B45" stroke="#4A2618" stroke-width="5"/>
    <path d="M65 94 C65 86 70 82 78 82 L166 80 C174 80 178 85 178 93" stroke="#F5CDBC" stroke-width="3" stroke-dasharray="7 7"/>
    <path d="M189 113 L170 114 C161 114 156 120 156 128 C156 136 162 141 170 141 L189 140" fill="#AD5636" stroke="#4A2618" stroke-width="5"/>
    <circle cx="172" cy="127.5" r="4.5" fill="#F0C467"/>

    {{-- Wajah --}}
    <g stroke="#3B1D12" stroke-width="5">
        @if ($mood === 'senang')
            <g class="maskot-kedip" fill="#3B1D12" stroke="none"><ellipse cx="87" cy="121" rx="5.5" ry="7"/><ellipse cx="129" cy="120" rx="5.5" ry="7"/><circle cx="89" cy="118" r="2" fill="#fff"/><circle cx="131" cy="117" r="2" fill="#fff"/></g>
            <path d="M95 136 C99 150 117 150 121 135 Z" fill="#7A2B2B"/>
        @elseif ($mood === 'cemas')
            <g fill="#3B1D12" stroke="none"><ellipse cx="87" cy="124" rx="5" ry="6"/><ellipse cx="129" cy="123" rx="5" ry="6"/></g>
            <path d="M77 110 L91 105 M125 104 L139 109" stroke-width="4"/>
            <path d="M95 145 C99 139 103 149 108 143 C112 138 116 148 121 142" stroke-width="4.5"/>
            <path d="M201 76 C194 86 192 92 196 97 C200 101 207 99 208 93 C208 88 205 82 201 76 Z" fill="#A9C8CC" stroke="#4F7C82" stroke-width="3.5"/>
        @elseif ($mood === 'boncos')
            <g fill="#fff" stroke-width="4"><circle cx="86" cy="121" r="11"/><circle cx="130" cy="120" r="11"/></g>
            <g fill="#3B1D12" stroke="none"><circle cx="87" cy="122" r="3.5"/><circle cx="129" cy="121" r="3.5"/></g>
            <ellipse cx="108" cy="150" rx="9" ry="11" fill="#7A2B2B"/>
        @else
            <path d="M78 122 C82 128 91 128 95 121 M121 121 C125 127 134 127 138 120"/>
            <ellipse cx="108" cy="142" rx="5" ry="4.5" fill="#7A2B2B" stroke-width="4"/>
        @endif
    </g>
    @if ($mood !== 'boncos')
        <g fill="#EFA58F"><ellipse cx="72" cy="137" rx="7" ry="4.5"/><ellipse cx="143" cy="136" rx="7" ry="4.5"/></g>
    @endif
    @if ($mood === 'tidur')
        <path d="M158 58 L172 57 L159 70 L174 69 M184 30 L203 28 L186 46 L206 44" class="stroke-stone-400 dark:stroke-stone-500" stroke-width="5"/>
    @elseif ($mood === 'senang')
        <g stroke="#8A5A14" stroke-width="4"><circle cx="34" cy="180" r="15" fill="#F0C467"/><path d="M34 173 L34 187"/><ellipse cx="205" cy="204" rx="16" ry="6" fill="#F0C467"/><ellipse cx="206" cy="195" rx="16" ry="6" fill="#F0C467"/></g>
    @endif
</svg>
