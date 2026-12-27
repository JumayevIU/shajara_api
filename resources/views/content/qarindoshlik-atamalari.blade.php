@extends('content.article')
@php
  // Atamalar: nom => [ta'rif, keyingi qadam => atama]. "id" — ro'yxatdagi kalit.
  $spouse = fn ($own, $x) => ['ota' => 'qaynota', 'ona' => 'qaynona', 'aka' => 'qaynoga'.$x, 'uka' => 'qayni'.$x, 'opa' => 'qaynegachi'.$x, 'singil' => 'qaynsingil'.$x];
  $kids = fn ($id) => ['ogil' => $id, 'qiz' => $id];
  $terms = [
    '' => ['', ['ota' => 'ota', 'ona' => 'ona', 'aka' => 'aka', 'uka' => 'uka', 'opa' => 'opa', 'singil' => 'singil', 'ogil' => 'ogil', 'qiz' => 'qiz', 'er' => 'er', 'xotin' => 'xotin']],
    'ota' => ["Ota", ['ota' => 'bobo', 'ona' => 'buvi', 'aka' => 'amaki', 'uka' => 'amaki', 'opa' => 'amma', 'singil' => 'amma']],
    'ona' => ["Ona", ['ota' => 'bobo', 'ona' => 'buvi', 'aka' => 'toga', 'uka' => 'toga', 'opa' => 'xola', 'singil' => 'xola']],
    'aka' => ["Aka", $kids('jiyan') + ['xotin' => 'yanga']],
    'uka' => ["Uka", $kids('jiyan') + ['xotin' => 'kelin2']],
    'opa' => ["Opa", $kids('jiyan') + ['er' => 'pochcha']],
    'singil' => ["Singil", $kids('jiyan') + ['er' => 'kuyov2']],
    'ogil' => ["O'g'il", $kids('nevara') + ['xotin' => 'kelin']],
    'qiz' => ["Qiz", $kids('nevara') + ['er' => 'kuyov']],
    'er' => ["Er", $spouse('er', '_e')],
    'xotin' => ["Xotin", $spouse('xotin', '_x')],
    'bobo' => ["Bobo", ['ota' => 'kattabobo', 'ona' => 'kattabuvi']],
    'buvi' => ["Buvi", ['ota' => 'kattabobo', 'ona' => 'kattabuvi']],
    'kattabobo' => ["Katta bobo", []],
    'kattabuvi' => ["Katta buvi", []],
    'amaki' => ["Amaki", $kids('amakivachcha')],
    'amma' => ["Amma", $kids('ammavachcha')],
    'toga' => ["Tog'a", $kids('togavachcha')],
    'xola' => ["Xola", $kids('xolavachcha')],
    'amakivachcha' => ["Amakivachcha", []],
    'ammavachcha' => ["Ammavachcha", []],
    'togavachcha' => ["Tog'avachcha", []],
    'xolavachcha' => ["Xolavachcha", []],
    'jiyan' => ["Jiyan", []],
    'nevara' => ["Nevara (nabira)", $kids('evara')],
    'evara' => ["Evara", $kids('chevara')],
    'chevara' => ["Chevara", []],
    'yanga' => ["Yanga (kelinoyi)", []],
    'pochcha' => ["Pochcha", []],
    'kelin' => ["Kelin", ['ota' => 'quda', 'ona' => 'quda']],
    'kuyov' => ["Kuyov", ['ota' => 'quda', 'ona' => 'quda']],
    'kelin2' => ["Kelin", []],
    'kuyov2' => ["Kuyov", []],
    'quda' => ["Quda", []],
    'qaynota' => ["Qaynota", []],
    'qaynona' => ["Qaynona", []],
    'qaynoga_e' => ["Qaynog'a", ['xotin' => 'ovsin']],
    'qayni_e' => ["Qayni", ['xotin' => 'ovsin']],
    'qaynegachi_e' => ["Qaynegachi", []],
    'qaynsingil_e' => ["Qaynsingil", []],
    'qaynoga_x' => ["Qaynog'a", []],
    'qayni_x' => ["Qayni", []],
    'qaynegachi_x' => ["Qaynegachi", ['er' => 'boja']],
    'qaynsingil_x' => ["Qaynsingil", ['er' => 'boja']],
    'ovsin' => ["Ovsin", []],
    'boja' => ["Boja", []],
  ];
  // Qadam: tugma, "sizning ...", "uning ..."
  $steps = [
    'ota' => ["Ota", "otangiz", "otasi"], 'ona' => ["Ona", "onangiz", "onasi"],
    'aka' => ["Aka", "akangiz", "akasi"], 'uka' => ["Uka", "ukangiz", "ukasi"],
    'opa' => ["Opa", "opangiz", "opasi"], 'singil' => ["Singil", "singlingiz", "singlisi"],
    'ogil' => ["O'g'il", "o'g'lingiz", "o'g'li"], 'qiz' => ["Qiz", "qizingiz", "qizi"],
    'er' => ["Er", "eringiz", "eri"], 'xotin' => ["Xotin", "xotiningiz", "xotini"],
  ];
  $tables = [
    "Ota tomondan" => [["Amaki", "Otaning akasi yoki ukasi"], ["Amma", "Otaning opasi yoki singlisi"], ["Amakivachcha", "Amakining farzandi"], ["Ammavachcha", "Ammaning farzandi"]],
    "Ona tomondan" => [["Tog'a", "Onaning akasi yoki ukasi"], ["Xola", "Onaning opasi yoki singlisi"], ["Tog'avachcha", "Tog'aning farzandi"], ["Xolavachcha", "Xolaning farzandi"]],
    "Aka-uka va opa-singil oilasi" => [["Jiyan", "Aka-uka yoki opa-singilning farzandi"], ["Yanga, kelinoyi", "Akaning xotini"], ["Pochcha", "Opaning eri"], ["Kelin", "Ukaning xotini"], ["Kuyov", "Singilning eri"]],
    "Farzandlar va ulardan keyin" => [["Kelin", "O'g'ilning xotini"], ["Kuyov", "Qizning eri"], ["Quda", "Kelin yoki kuyovning ota-onasi"], ["Nevara, nabira", "Farzandning farzandi"], ["Evara", "Nevaraning farzandi"], ["Chevara", "Evaraning farzandi"]],
    "Er yoki xotin tomondan" => [["Qaynota", "Er yoki xotinning otasi"], ["Qaynona", "Er yoki xotinning onasi"], ["Qaynog'a (qaynag'a)", "Er yoki xotinning akasi"], ["Qayni", "Er yoki xotinning ukasi"], ["Qaynegachi", "Er yoki xotinning opasi"], ["Qaynsingil", "Er yoki xotinning singlisi"], ["Ovsin", "Aka-ukalarning xotinlari bir-biriga"], ["Boja", "Opa-singillarning erlari bir-biriga"]],
  ];
  $js = fn (string $s) => 'T('.json_encode($s, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG).')';
@endphp
@section('content')
<p class="lead">Otaning akasi yoki ukasi — <strong>amaki</strong>, onaniki — <strong>tog'a</strong>. Aka-ukalarning xotinlari bir-biriga <strong>ovsin</strong>, opa-singillarning erlari <strong>boja</strong>. Boshqasini bilish uchun quyida tugmalarni ketma-ket bosing.</p>

<div class="tool" id="tool">
  <div id="rows"></div>
  <div class="answer" aria-live="polite"><span id="path">Kim haqida bilmoqchisiz? Avval eng yaqin odamni tanlang.</span><b id="term"></b></div>
  <noscript><p>Tugmalar ishlashi uchun JavaScript kerak. Hamma atamalar pastdagi jadvallarda ham bor.</p></noscript>
</div>

@foreach ($tables as $caption => $rows)
<h2>{{ $caption }}</h2>
<div class="scroll"><table>
<thead><tr><th>Atama</th><th>Kim</th></tr></thead>
<tbody>@foreach ($rows as [$term, $who])<tr><td><strong>{{ $term }}</strong></td><td>{{ $who }}</td></tr>@endforeach</tbody>
</table></div>
@endforeach
<p class="note">Manba: O'zbek tilining izohli lug'ati (<a href="https://izoh.uz/word/boja" rel="noopener" target="_blank">boja</a>, <a href="https://izoh.uz/word/ovsin" rel="noopener" target="_blank">ovsin</a>, <a href="https://izoh.uz/word/quda" rel="noopener" target="_blank">quda</a>, <a href="https://izoh.uz/word/qaynegachi" rel="noopener" target="_blank">qaynegachi</a> va boshqalar). Viloyatlarda ayrim qarindoshlar boshqacha ham ataladi.</p>

<h2>Qarindoshlik darajasi qanday sanaladi?</h2>
<p>O'zbekiston Oila kodeksida daraja ikki odam orasidagi tug'ilishlar soni bilan o'lchanadi:</p>
<div class="scroll"><table>
<thead><tr><th>Daraja</th><th>Kimlar</th></tr></thead>
<tbody>
<tr><td>1</td><td>Ota-ona va farzand</td></tr>
<tr><td>2</td><td>Bobo-buvi va nevara; aka-uka va opa-singil</td></tr>
<tr><td>3</td><td>Katta bobo-buvi va evara; amaki, amma, tog'a, xola va jiyan</td></tr>
<tr><td>4</td><td>Amakivachcha, ammavachcha, tog'avachcha, xolavachcha</td></tr>
</tbody></table></div>
<p class="note">Manba: <a href="https://lex.uz/docs/-104720" rel="noopener" target="_blank">O'zbekiston Respublikasining Oila kodeksi</a>, 57-modda. Huquqiy masalada yurist bilan maslahatlashing.</p>
@endsection
@push('scripts')
<script>
(function () {
  const terms = {
@foreach ($terms as $id => [$label, $next])
    "{{ $id }}": [{!! $js($label) !!}, {!! json_encode((object) $next) !!}],
@endforeach
  };
  const steps = {
@foreach ($steps as $id => [$button, $yours, $their])
    "{{ $id }}": [{!! $js($button) !!}, {!! $js($yours) !!}, {!! $js($their) !!}],
@endforeach
  };
  const rows = document.getElementById('rows'), path = document.getElementById('path'), term = document.getElementById('term');
  const intro = path.textContent;
  let chain = [];
  function draw() {
    rows.textContent = '';
    let id = '';
    for (let i = 0; i <= chain.length; i++) {
      const next = Object.keys(terms[id][1]);
      if (!next.length) break;
      const row = document.createElement('div');
      row.className = 'row';
      next.forEach(step => {
        const b = document.createElement('button');
        b.type = 'button';
        b.textContent = i ? steps[step][2] : steps[step][0];
        b.setAttribute('aria-pressed', chain[i] === step);
        b.onclick = () => { chain = chain[i] === step ? chain.slice(0, i) : [...chain.slice(0, i), step]; draw(); rows.children[i].querySelectorAll('button')[next.indexOf(step)].focus(); };
        row.append(b);
      });
      rows.append(row);
      if (chain[i]) id = terms[id][1][chain[i]];
    }
    const words = chain.map((s, i) => steps[s][i ? 2 : 1]);
    const text = words.join(T("ning") + ' ');
    path.textContent = chain.length ? text.charAt(0).toUpperCase() + text.slice(1) + ' —' : intro;
    term.textContent = chain.length ? terms[id][0] : '';
  }
  draw();
})();
</script>
@endpush
