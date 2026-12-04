@props(['animated' => true])

<svg xmlns="http://www.w3.org/2000/svg"
     viewBox="0 0 1024 1024"
     role="img"
     aria-label="Logo LPS"
     {{ $attributes->class(['lps-logo-animated' => $animated])->merge(['class' => 'bg-white p-2 overflow-visible']) }}>
    <g class="lps-blade-1">
        <g class="lps-blade-enter">
            <g class="lps-blade-float">
                <g class="lps-blade-hover">
                    <path class="lps-rim" fill="#DFE23D" d="M 148 12 H 166 A 201 201 0 0 1 367 213 V 706 H 352 A 204 204 0 0 1 148 502 Z" />
                    <path fill="#2A363F" d="M 164 34 A 203 203 0 0 1 367 237 V 698 A 203 203 0 0 1 164 495 Z" />
                </g>
            </g>
        </g>
    </g>

    <g class="lps-blade-2">
        <g class="lps-blade-enter">
            <g class="lps-blade-float">
                <g class="lps-blade-hover">
                    <path class="lps-rim" fill="#DFE23D" d="M 625 329 V 811 A 212 212 0 0 1 413 1023 V 541 A 212 212 0 0 1 625 329 Z" />
                    <path fill="#2A363F" d="M 621 337 V 798 A 203 203 0 0 1 418 1001 V 540 A 203 203 0 0 1 621 337 Z" />
                </g>
            </g>
        </g>
    </g>

    <g class="lps-blade-3">
        <g class="lps-blade-enter">
            <g class="lps-blade-float">
                <g class="lps-blade-hover">
                    <path class="lps-rim" fill="#DFE23D" d="M 664 329 A 206 206 0 0 1 664 741 Z" />
                    <path fill="#2A363F" d="M 664 337 A 196 196 0 0 1 664 729 Z" />
                </g>
            </g>
        </g>
    </g>
</svg>
