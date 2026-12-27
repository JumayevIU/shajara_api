<h2>Ko'p so'raladigan savollar</h2>
@foreach ($page['faq'] as $item)
  <h3>{{ $item['q'] }}</h3>
  <p>{{ $item['a'] }}</p>
@endforeach
