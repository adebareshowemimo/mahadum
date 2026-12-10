@extends('public.layout')
@section('content')
<p>Help and guidance</p>
<h1>{{ $siteDocument?->heading ?: 'Frequently asked questions' }}</h1>
<p class="intro">{{ $siteDocument?->intro ?: 'Answers to common questions about learning with Mahadum360.' }}</p>
@forelse($faqs as $faq)
<details><summary>{{ $faq->question }}</summary><p>{{ $faq->answer }}</p></details>
@empty
<p>Questions and answers are being prepared. <a href="/contact">Contact us</a> if you need help.</p>
@endforelse
<p><a class="cta secondary" href="/guides">Watch learning guides</a><a class="cta secondary" href="/contact">Contact support</a></p>
@endsection
