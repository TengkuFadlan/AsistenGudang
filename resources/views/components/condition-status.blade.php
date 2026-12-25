@php
    use App\Enums\ItemCondition;
@endphp

@props([
    'condition',
])

@if (! $condition->isException())
    <span {{ $attributes->merge(['class' => 'text-sm text-zinc-700']) }}>
        {{ $condition->label() }}
    </span>
@else
    @php
        $badgeClasses = match ($condition) {
            ItemCondition::MinorDamage => 'border-amber-200 bg-amber-50 text-amber-800',
            ItemCondition::MajorDamage => 'border-orange-200 bg-orange-50 text-orange-800',
            ItemCondition::TotalDamage => 'border-red-200 bg-red-50 text-red-700',
            default => 'border-zinc-200 bg-zinc-100 text-zinc-700',
        };
    @endphp
    <span {{ $attributes->merge(['class' => 'inline-flex items-center rounded border px-2 py-0.5 text-xs font-medium '.$badgeClasses]) }}>
        {{ $condition->label() }}
    </span>
@endif
