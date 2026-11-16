@props(['on' => false])
<button type="button" role="switch" aria-checked="{{ $on ? 'true' : 'false' }}" {{ $attributes->merge(['class' => 'a-switch']) }}><span></span></button>
