@extends('content.layout')
@section('main')
<h1>Oilangiz shajarasini tuzing</h1>
<p class="lead">Shajara — ota-ona, bobo-buvi, farzand va qarindoshlarni bitta daraxtda ko'rsatadigan <strong>bepul ilova</strong>. O'zingizdan boshlaysiz, qarindoshlarga havola yuborasiz, qolganini birga to'ldirasiz.</p>
<p>
  <a class="btn" href="{{ config('content.telegram') }}">Telegram'da ochish</a>
  <a class="btn ghost" href="/app" rel="nofollow" id="try">Brauzerda sinab ko'rish</a>
</p>
@include('partials.tree')

<h2>Shajarani qanday tuzasiz?</h2>
<ol>
  <li><strong>O'zingizni yozing.</strong> Ism va tug'ilgan yil yetadi.</li>
  <li><strong>Yaqinlarni qo'shing.</strong> Kartani bosib ota, ona, turmush o'rtoq, farzand, aka-uka yoki opa-singil qo'shasiz. Chiziqlarni ilova o'zi chizadi.</li>
  <li><strong>Qarindoshlarga havola yuboring.</strong> Ular o'zi biladigan odamlarni qo'shadi.</li>
</ol>
<p>Nimadan boshlashni bilmasangiz, <a href="/shajara-tuzish">shajara tuzish qo'llanmasini</a> o'qing. U yerda kattalarga beriladigan savollar ham bor.</p>

<h2>Ilovada nimalar bor?</h2>
<ul class="cards">
  <li><h3>Butun daraxt bitta ekranda</h3><p>Suring, kattalashtiring, kerakli odamni ismi bilan toping.</p></li>
  <li><h3>Kim sizga kim bo'ladi</h3><p>Karta ochilganda yozib turadi: amakingiz, xolavachchangiz, jiyaningiz.</p></li>
  <li><h3>Surat va tarjimai hol</h3><p>Tug'ilgan joyi, kasbi, suratlari va u haqdagi xotiralar saqlanadi.</p></li>
  <li><h3>Birga to'ldirish</h3><p>Kim tahrirlaydi, kim faqat ko'radi — daraxt egasi belgilaydi.</p></li>
  <li><h3>PDF</h3><p>Tayyor shajarani yuklab olib, chop etish yoki sovg'a qilish mumkin.</p></li>
  <li><h3>Yopiq daraxt</h3><p>Shajarani faqat unga qo'shilganlar ko'radi. <a href="/haqida">Maxfiylik haqida</a></p></li>
</ul>

<h2>Foydali sahifalar</h2>
<ul>
  <li><a href="/qarindoshlik-atamalari">Kim kimga kim bo'ladi?</a> Boja, ovsin, qaynegachi va boshqa atamalar.</li>
  <li><a href="/yetti-pusht">Yetti pusht</a>: nechta ajdod va necha yil.</li>
  <li><a href="/shajara-namunasi">Shajara namunasi</a>: chop etib, qo'lda to'ldiriladigan bo'sh shakl.</li>
</ul>
@include('partials.faq')
@endsection
@push('scripts')
<script>
  // Shu brauzerda daraxt boshlagan bo'lsa, davom ettirishni taklif qilamiz
  try { if (localStorage.getItem('shajara_v1')) document.getElementById('try').textContent = T("Daraxtingizni davom ettirish"); } catch (e) {}
</script>
@endpush
