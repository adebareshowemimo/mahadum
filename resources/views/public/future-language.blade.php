@extends('public.layout')
@section('content')
<div class="panel" style="max-width:720px;margin:2rem auto">
    <p><a href="/vote">← Back to language voting</a></p>
    <h1>{{ $language }}: one-month subscription</h1>
    <p class="intro">₦5,000, paid once. Your month begins immediately when payment is confirmed.</p>
    <p><strong>{{ $language }} lessons are not available yet.</strong> If {{ $language }} launches during your paid month, its lessons become available for the rest of that month. This purchase does not unlock other languages and does not renew automatically. The month ends one month after payment even if {{ $language }} has not launched. Your confirmed payment counts as your account’s one vote for {{ $language }}.</p>
    <p>Only pay if you understand that the language may not launch during your paid month.</p>
    <div id="future-auth" hidden>
        <a class="cta" href="/login?return_to={{ rawurlencode('/future-languages/'.$slug) }}">Sign in to pay</a>
        <a class="cta secondary" href="/register?vote={{ rawurlencode($language) }}&amp;return_to={{ rawurlencode('/future-languages/'.$slug) }}">Create an account</a>
    </div>
    <button id="future-pay" class="cta" type="button" data-slug="{{ $slug }}" hidden>Continue to secure ₦5,000 checkout</button>
    <p id="future-status" role="status" aria-live="polite"></p>
</div>
<script src="/future-language.js" defer></script>
@endsection
