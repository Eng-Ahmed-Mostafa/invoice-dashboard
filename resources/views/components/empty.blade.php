@props(['icon' => 'fa-regular fa-file-lines', 'title', 'text' => null])

<div class="empty-state">
    <span class="empty-state__icon"><i class="{{ $icon }}" aria-hidden="true"></i></span>
    <p class="empty-state__title">{{ $title }}</p>
    @if ($text)
        <p class="empty-state__text">{{ $text }}</p>
    @endif
    @if (trim($slot ?? '') !== '')
        <div class="mt-2">{{ $slot }}</div>
    @endif
</div>
