<div style="display: inline-flex; align-items: center; gap: 0.625rem; max-width: 100%; height: 2.25rem; line-height: 1.2;">
    @if ($logoUrl)
        <img
            src="{{ $logoUrl }}"
            alt="{{ $name }}"
            style="height: 2.25rem; width: auto; max-width: 3rem; object-fit: contain; display: block; flex-shrink: 0; border-radius: 0.25rem;"
        />
    @endif
    <span style="font-size: 1rem; font-weight: 700; letter-spacing: -0.01em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
        {{ $name }}
    </span>
</div>
