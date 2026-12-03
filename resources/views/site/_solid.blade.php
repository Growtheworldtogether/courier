{{-- Solid filled glyphs for small links, matching the reference's link icons. --}}
@php
$solid = [
    'box' => '<path d="M12 2.2 3 6.6l9 4.4 9-4.4-9-4.4Z"/><path d="M2.4 8v9.3L11 21.7v-9.4L2.4 8Z"/><path d="M13 12.3v9.4l8.6-4.4V8L13 12.3Z"/>',
    'clock' => '<path fill-rule="evenodd" d="M12 2a10 10 0 1 1 0 20 10 10 0 0 1 0-20Zm1 4.5h-2v6.1l4.6 2.8 1-1.7-3.6-2.2V6.5Z"/>',
    'help' => '<path fill-rule="evenodd" d="M12 2a10 10 0 1 1 0 20 10 10 0 0 1 0-20Zm0 13.6a1.3 1.3 0 1 0 0 2.6 1.3 1.3 0 0 0 0-2.6Zm.1-10a3.9 3.9 0 0 0-3.9 3.6h2.2a1.7 1.7 0 1 1 2.5 1.5c-1.1.7-1.9 1.4-1.9 3V14h2.1v-.3c0-.8.3-1.2 1.2-1.8a3.9 3.9 0 0 0-2.2-6.3Z"/>',
    'truck' => '<path d="M1.5 5.5h12.5v10.5H1.5z"/><path d="M15 8.5h4l3.5 4V16H15z"/><circle cx="6" cy="17.5" r="2.3"/><circle cx="18" cy="17.5" r="2.3"/>',
    'pin' => '<path fill-rule="evenodd" d="M12 2a7.5 7.5 0 0 1 7.5 7.5c0 5.4-7.5 12.5-7.5 12.5S4.5 14.9 4.5 9.5A7.5 7.5 0 0 1 12 2Zm0 4.5a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z"/>',
];
@endphp
<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">{!! $solid[$name] ?? '' !!}</svg>
