@php($size = (int) ($size ?? 36))
@if(($provider ?? 'google') === 'google')
    <img src="{{ asset('assets/images/auth/img-google.svg') }}" alt="Google Drive" width="{{ $size }}" height="{{ $size }}" style="width:{{ $size }}px;height:{{ $size }}px;object-fit:contain" loading="lazy">
@else
    <svg xmlns="http://www.w3.org/2000/svg" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 48 48" role="img" aria-label="Microsoft OneDrive" style="width:{{ $size }}px;height:{{ $size }}px;display:block">
        <path fill="#0364B8" d="M19.5 13.2c5.1 0 9.4 3.1 11.2 7.5a9.2 9.2 0 0 1 2.8-.4c5.3 0 9.6 4.1 9.6 9.2s-4.3 9.2-9.6 9.2H13.2C8 38.7 3.8 34.8 3.8 30s4.2-8.7 9.4-8.7h.4a12.2 12.2 0 0 1 5.9-8.1Z"/>
        <path fill="#1490DF" d="M13.2 21.3h7.4c6.1 0 11.1 3.7 12.8 8.7 1.8 0 3.4.5 4.8 1.3-1.1 4.2-5 7.4-9.7 7.4H13.2C8 38.7 3.8 34.8 3.8 30s4.2-8.7 9.4-8.7Z"/>
    </svg>
@endif
