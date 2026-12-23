{{-- Kunang-kunang di pinggir sungai. Hiasan, jadi disembunyikan dari pembaca
     layar, dan hanya terbang kalau gerak diizinkan (.gerak di <html>). --}}
<div aria-hidden="true" class="kunang">
    @foreach ([[62, 24, 0, 11], [71, 62, 2.4, 13], [79, 34, 5.1, 10], [86, 70, 1.2, 14], [92, 20, 3.8, 12], [55, 78, 6.3, 12], [97, 48, 7.5, 11]] as [$x, $y, $jeda, $lama])
        <i style="left:{{ $x }}%;top:{{ $y }}%;animation-delay:-{{ $jeda }}s;animation-duration:{{ $lama }}s"></i>
    @endforeach
</div>
