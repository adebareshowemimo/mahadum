@extends('public.layout')
@section('content')
<p>English learning · Families and individual learners</p>
<h1>{{ $siteDocument?->heading ?: 'Learn English with Mahadum360' }}</h1>
<p class="intro">{{ $siteDocument?->intro ?: 'Build confidence with short English lessons you can fit into your day.' }}</p>
@if($course)
<a class="cta" href="/register?lang=english">Start English free</a>
<a class="cta secondary" href="/pricing">Compare plans</a>
<h2>Start with Level 0</h2>
<p>Level 0 is free. Choose your learner profile and begin with the published lessons in {{ $course->title }}.</p>
<div class="grid">@foreach($course->levels as $level)<article class="panel"><h3>{{ $level->title }}</h3><p>{{ $level->lessons->count() }} published lessons</p><ul>@foreach($level->lessons->take(3) as $lesson)<li>{{ $lesson->title }}</li>@endforeach</ul></article>@endforeach</div>
@else
<p>English lessons are being prepared. Explore our other available languages while you wait.</p>
@endif
<h2>Explore more</h2>
<nav aria-label="Related pages"><a class="cta secondary" href="/languages">All languages</a><a class="cta secondary" href="/guides">Learning guides</a><a class="cta secondary" href="/faq">Frequently asked questions</a></nav>
@endsection
