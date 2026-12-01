@php
    // Bootstrap 5: contextual badge classes are bg-* (Bootstrap 3/4 used badge-*).
    $badgeClass = trim(str_replace(
        ['badge-default', 'badge-'],
        ['bg-secondary', 'bg-'],
        preg_replace('/(^|\s)badge(\s|$)/', ' ', (string) $badge->getClass())
    ));
@endphp
<span class="right badge {{ $badgeClass }}">{{ $badge->getValue() }}</span>
