@php
  $boxes = [[10, 10, "Bobo"], [170, 10, "Buvi"], [370, 10, "Bobo"], [530, 10, "Buvi"], [90, 130, "Ota"], [450, 130, "Ona"], [90, 250, "Opa"], [270, 250, "Siz"], [450, 250, "Uka"]];
@endphp
<svg class="tree" viewBox="0 0 680 316" role="img" aria-label="Shajara misoli: bobo-buvilar, ota-ona, siz va aka-uka, opa-singillar">
  <path d="M150 38h20M160 38v60M160 98v32M510 38h20M520 38v60M520 98v32M230 158h220M340 158v60M160 250v-32h360v32M340 218v32"/>
  @foreach ($boxes as [$x, $y, $label])
  <rect x="{{ $x }}" y="{{ $y }}" width="140" height="56" rx="14"@if ($label === 'Siz') class="me"@endif/><text x="{{ $x + 70 }}" y="{{ $y + 34 }}"@if ($label === 'Siz') class="w"@endif>{{ $label }}</text>
  @endforeach
</svg>
