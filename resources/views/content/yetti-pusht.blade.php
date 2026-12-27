@extends('content.article')
@section('content')
<p class="lead"><strong>Yetti pusht</strong> — yetti avlod: otangiz, bobongiz, uning otasi va shu tartibda yettinchi ajdodgacha. Ota va ona tomonni birga sanasangiz, yetti avlodda <strong>254 ajdod</strong> bo'ladi, faqat ota tomondan sanasangiz — 7 kishi.</p>

<h2>Har avlodda nechta ajdod bor?</h2>
<p>Har bir odamning ikki ota-onasi bor, shuning uchun son har avlodda ikki baravar oshadi:</p>
<div class="scroll"><table>
<thead><tr><th>Avlod</th><th>Kim</th><th class="n">Shu avlodda</th><th class="n">Jami</th></tr></thead>
<tbody>
@php($total = 0)
@foreach (['Ota-ona', 'Bobo-buvilar', 'Katta bobo va katta buvilar', 'Ularning ota-onasi', 'Beshinchi avlod', 'Oltinchi avlod', 'Yettinchi avlod'] as $i => $who)
@php($total += 2 ** ($i + 1))
<tr><td>{{ $i + 1 }}</td><td>{{ $who }}</td><td class="n">{{ 2 ** ($i + 1) }}</td><td class="n">{{ $total }}</td></tr>
@endforeach
</tbody></table></div>
<p class="note">Bu eng ko'p bo'lishi mumkin bo'lgan son. Uzoq qarindoshlar turmush qurgan bo'lsa, bitta ajdod daraxtda ikki marta uchraydi va haqiqiy son kamroq chiqadi.</p>

<h2>Yetti pusht necha yilni qamraydi?</h2>
<p>Ota bilan farzand orasini 25–30 yil deb olsak, yetti avlod taxminan <strong>175–210 yil</strong>. Hozir 30 yoshda bo'lsangiz, yettinchi ajdodingiz taxminan XVIII asr oxiri yoki XIX asr boshida tug'ilgan.</p>

<h2>O'zimizdan sanaymizmi yoki otadan?</h2>
<p>Bu sahifada otadan sanadik. Ayrim oilalarda birinchi pusht deb odamning o'zi olinadi. Shajarangizda qaysi usulni tanlaganingizni yozib qo'ying, shunda keyingi avlod adashmaydi.</p>

<h2>Pastga qarab avlodlar qanday ataladi?</h2>
<div class="scroll"><table>
<thead><tr><th>Atama</th><th>Kim</th></tr></thead>
<tbody>
<tr><td>Farzand</td><td>O'g'il yoki qiz</td></tr>
<tr><td>Nevara (nabira)</td><td>Farzandning farzandi</td></tr>
<tr><td>Evara (abira)</td><td>Nevaraning farzandi</td></tr>
<tr><td>Chevara</td><td>Evaraning farzandi</td></tr>
</tbody></table></div>
<p>Chevaradan keyingi avlodlar uchun turli manbalarda turli nomlar uchraydi, shuning uchun ularni bu yerga yozmadik. Oilangizda aytiladigan nom bo'lsa, o'shani ishlating.</p>
<p class="note">Manba: O'zbek tilining izohli lug'ati — <a href="https://izoh.uz/word/evara" rel="noopener" target="_blank">evara</a>, <a href="https://izoh.uz/word/chevara" rel="noopener" target="_blank">chevara</a>, <a href="https://izoh.uz/word/pusht" rel="noopener" target="_blank">pusht</a>. Ajdodlar soni va yillar — bizning hisobimiz.</p>

<h2>Yetti pushtni qanday to'plash mumkin?</h2>
<ol>
  <li>Avval ota tomondan bitta chiziqni yozing: otangiz, bobongiz, uning otasi.</li>
  <li>Bilmagan joyingizda to'xtab, eng katta yoshdagi qarindoshdan so'rang.</li>
  <li>Keyin ona tomonni ham xuddi shunday yozing: u ko'pincha unutiladi.</li>
  <li>Har bir ism yoniga yurti va kasbini qo'shing: bir xil ismlar ko'p uchraydi.</li>
</ol>
<p>Qog'ozda yozish uchun <a href="/shajara-namunasi">yetti pusht jadvalini</a> chop eting. Savollar ro'yxati <a href="/shajara-tuzish">shajara tuzish</a> sahifasida.</p>
@endsection
