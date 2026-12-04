@props([
    'mode' => 'platform',
    'institution' => null,
    'onlyOnReload' => false,
])

@php
    $accentColor = $mode === 'institution' && $institution
        ? ($institution->accent_color ?: '#059669')
        : '#10B981';
    $hasInstitutionLogo = $mode === 'institution' && $institution?->logo_path && $institution->imageUrl('logo_path');
@endphp

<div id="lps-intro-preloader"
     class="lps-reveal"
     aria-hidden="true"
     style="--reveal-accent: {{ $accentColor }};"
     @if($onlyOnReload) data-only-on-reload="1" @endif>
    <div class="lps-reveal-glow"></div>

    <div class="lps-reveal-lockup">
        <div class="lps-reveal-mark">
            @if($mode === 'institution' && $institution)
                @if($hasInstitutionLogo)
                    <img src="{{ $institution->imageUrl('logo_path') }}"
                         alt="{{ $institution->name }}"
                         class="w-full h-full object-contain mix-blend-multiply lps-reveal-school-mark">
                @else
                    <div class="w-full h-full rounded-[22px] flex items-center justify-center font-bold text-white text-3xl sm:text-4xl shadow-lg lps-reveal-school-mark"
                         style="background-color: {{ $accentColor }};">
                        {{ mb_substr($institution->name, 0, 1) }}
                    </div>
                @endif
            @else
                <svg viewBox="0 0 1024 1024" class="lps-reveal-piece lps-reveal-piece-1" aria-hidden="true">
                    <path fill="#DFE23D" d="M 148 12 H 166 A 201 201 0 0 1 367 213 V 706 H 352 A 204 204 0 0 1 148 502 Z" />
                    <path fill="#2A363F" d="M 164 34 A 203 203 0 0 1 367 237 V 698 A 203 203 0 0 1 164 495 Z" />
                </svg>
                <svg viewBox="0 0 1024 1024" class="lps-reveal-piece lps-reveal-piece-2" aria-hidden="true">
                    <path fill="#DFE23D" d="M 625 329 V 811 A 212 212 0 0 1 413 1023 V 541 A 212 212 0 0 1 625 329 Z" />
                    <path fill="#2A363F" d="M 621 337 V 798 A 203 203 0 0 1 418 1001 V 540 A 203 203 0 0 1 621 337 Z" />
                </svg>
                <svg viewBox="0 0 1024 1024" class="lps-reveal-piece lps-reveal-piece-3" aria-hidden="true">
                    <path fill="#DFE23D" d="M 664 329 A 206 206 0 0 1 664 741 Z" />
                    <path fill="#2A363F" d="M 664 337 A 196 196 0 0 1 664 729 Z" />
                </svg>
            @endif
        </div>

        <div class="lps-reveal-wordmark-slot">
            <div class="lps-reveal-wordmark">
                @if($mode === 'institution' && $institution)
                    <span class="text-xl sm:text-3xl font-extrabold tracking-tight text-slate-900 leading-tight truncate max-w-[60vw] sm:max-w-[440px]">
                        {{ $institution->name }}
                    </span>
                    <span class="text-xs sm:text-sm font-medium text-slate-500 mt-0.5 truncate max-w-[60vw] sm:max-w-[440px]">
                        {{ filled($institution->sub_title) ? $institution->sub_title : 'Portal Laporan Pembelajaran' }}
                    </span>
                @else
                    <span class="text-2xl sm:text-4xl font-extrabold tracking-tight text-slate-900 leading-none">
                        LPS
                    </span>
                    <span class="text-xs sm:text-base font-medium text-slate-600 mt-1">
                        Laporan Pembelajaran Siswa
                    </span>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        var el = document.getElementById('lps-intro-preloader');
        if (!el) return;

        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            el.remove();
            return;
        }

        if (el.getAttribute('data-only-on-reload') === '1') {
            var navType = '';
            try {
                var navEntries = performance.getEntriesByType ? performance.getEntriesByType('navigation') : [];
                navType = navEntries.length ? navEntries[0].type : '';
                if (!navType && performance.navigation) {
                    navType = performance.navigation.type === 1 ? 'reload' : 'navigate';
                }
            } catch (e) {}

            if (navType !== 'reload') {
                el.remove();
                return;
            }
        }

        var finished = false;
        var closeReveal = function () {
            if (finished) return;
            finished = true;
            el.classList.add('exit');
            setTimeout(function () { el.remove(); }, 700);
        };

        el.addEventListener('click', closeReveal);

        var runIntro = function () {
            requestAnimationFrame(function () {
                requestAnimationFrame(function () {
                    el.classList.add('stage-assemble');
                });
            });

            setTimeout(function () { el.classList.add('stage-expand'); }, 780);
            setTimeout(closeReveal, 2150);
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', runIntro, { once: true });
        } else {
            runIntro();
        }
    })();
</script>
