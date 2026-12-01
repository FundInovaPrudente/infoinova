@props(['icon' => 'inbox'])
<div class="empty">
    <x-icon :name="$icon" />
    <div>{{ $slot }}</div>
</div>
