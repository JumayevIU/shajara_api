@extends('content.article')
@section('content')
<p class="lead">Quyida ikki xil <strong>bo'sh shajara shakli</strong> bor: to'rt avlod uchun oila daraxti va yetti pusht jadvali. Ikkalasi A4 qog'ozga sig'adi, bepul chop etib, qo'lda to'ldirasiz.</p>
<p><button class="btn" type="button" onclick="print()">Chop etish yoki PDF saqlash</button></p>

<div class="sheet">
  <h3>Oila shajarasi: to'rt avlod</h3>
  <div class="form">
    @for ($i = 0; $i < 4; $i++)<div>Katta bobo</div><div>Katta buvi</div>@endfor
    <div class="g3">Bobo (ota tomon)</div><div class="g3">Buvi (ota tomon)</div><div class="g3">Bobo (ona tomon)</div><div class="g3">Buvi (ona tomon)</div>
    <div class="g2">Ota</div><div class="g2">Ona</div>
    <div class="g1">Men</div>
  </div>
  <p class="note">Har katakka: ism, familiya, tug'ilgan yil va joy.</p>
</div>

<div class="sheet">
  <h3>Yetti pusht jadvali</h3>
  <table>
    <thead><tr><th>Pusht</th><th style="width:36%">Ismi va familiyasi</th><th>Yillari</th><th>Yurti</th><th>Kasbi</th></tr></thead>
    <tbody>@for ($i = 1; $i <= 7; $i++)<tr><td>{{ $i }}{{ [1 => ' (ota)', 2 => ' (bobo)', 3 => ' (katta bobo)'][$i] ?? '' }}</td><td></td><td></td><td></td><td></td></tr>@endfor</tbody>
  </table>
</div>

<h2>Shaklni qanday to'ldirish kerak?</h2>
<ol>
  <li>Eng pastdagi «Men» katagidan boshlang.</li>
  <li>Keyin ota va ona, so'ng ikki tomondan bobo-buvilar.</li>
  <li>Bilmagan katakni bo'sh qoldiring va kattalardan so'rang. Tayyor savollar <a href="/shajara-tuzish">qo'llanmada</a> bor.</li>
  <li>Avval qalam bilan yozing: ism va yillar ko'pincha keyin aniqlanadi.</li>
</ol>
<p>Yetti pushtni ota tomondan yoki ona tomondan alohida varaqqa yozing. <a href="/yetti-pusht">Yetti pusht nima</a>, alohida tushuntirganmiz.</p>

<h2>To'ldirilgan shajara qanday ko'rinadi?</h2>
@include('partials.tree')
<p>Bu daraxtda aka-uka va opa-singillar ham bor. Qog'ozda bunday daraxt tez kattalashib ketadi, shuning uchun katta oilaga <a href="/">ilova</a> qulayroq: u ham PDF chiqarib beradi.</p>
@endsection
