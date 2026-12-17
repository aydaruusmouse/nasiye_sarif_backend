@props(['at' => null, 'format' => 'j M Y', 'relative' => false, 'empty' => ''])
{{-- A date the table search can find and range-filter (reads datetime). --}}
@if($at)<time datetime="{{ $at->format('Y-m-d\TH:i') }}" title="{{ $at->format('j M Y H:i') }}" {{ $attributes }}>{{ $relative ? $at->diffForHumans() : $at->format($format) }}</time>@else{{ $empty }}@endif
