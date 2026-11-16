@props(['status'])
@php $status = $status instanceof \App\Enums\OrderStatus ? $status : \App\Enums\OrderStatus::from($status); @endphp
<span {{ $attributes->merge(['class' => 'a-pill '.$status->badgeClasses()]) }}>{{ $status->label() }}</span>
