@props(['value'])
<time {{ $attributes }}>{{ $value ? $value->copy()->utc()->format('Y-m-d H:i') : '—' }}</time>
