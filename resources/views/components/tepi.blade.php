@props(['balik' => false])

{{-- Tepi bukit di antara dua bagian. Warnanya mengikuti text-*, yaitu warna
     bagian di bawahnya. --}}
<svg viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true" {{ $attributes->merge(['class' => 'tepi block h-10 w-full md:h-20 '.($balik ? '-scale-x-100' : '')]) }}><path fill="currentColor" d="M0 62C130 30 240 18 380 40S640 88 800 64 1060 6 1210 22 1380 52 1440 40V91H0Z"/><path fill="currentColor" opacity=".45" d="M0 40C160 4 300 6 440 26S700 70 860 42 1120 0 1260 10 1400 30 1440 22V91H0Z"/></svg>
