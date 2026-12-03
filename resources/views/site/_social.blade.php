@php
$glyphs = [
    'facebook' => '<path d="M14 8.5h2V5.5h-2.3C11.1 5.5 10 7 10 9v1.5H8V13h2v6h3v-6h2.2l.3-2.5H13V9.3c0-.6.2-.8.9-.8Z"/>',
    'x' => '<path d="M6 6l5.3 7-5.5 5h1.8l4.5-4.1L15.4 18H18l-5.5-7.2L17.7 6H16l-4 3.7L9.3 6H6Z"/>',
    'instagram' => '<rect x="6" y="6" width="12" height="12" rx="4" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="15.6" cy="8.4" r="1" fill="currentColor"/>',
    'linkedin' => '<path d="M7 10h2.3v7H7v-7Zm1.1-3.4a1.3 1.3 0 1 0 0 2.6 1.3 1.3 0 0 0 0-2.6ZM11 10h2.2v1c.3-.6 1.1-1.2 2.3-1.2 2 0 2.5 1.3 2.5 3.1V17h-2.3v-3.6c0-.9-.3-1.4-1-1.4s-1.2.5-1.2 1.5V17H11v-7Z"/>',
    'youtube' => '<path d="M19.5 9.2a2 2 0 0 0-1.4-1.4C16.9 7.5 12 7.5 12 7.5s-4.9 0-6.1.3A2 2 0 0 0 4.5 9.2 21 21 0 0 0 4.2 12c0 1 .1 1.9.3 2.8a2 2 0 0 0 1.4 1.4c1.2.3 6.1.3 6.1.3s4.9 0 6.1-.3a2 2 0 0 0 1.4-1.4c.2-.9.3-1.8.3-2.8s-.1-1.9-.3-2.8ZM10.5 14.2V9.8l3.8 2.2-3.8 2.2Z"/>',
];
@endphp
<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">{!! $glyphs[$name] ?? '' !!}</svg>
