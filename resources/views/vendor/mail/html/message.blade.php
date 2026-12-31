{{--
    The library's email shell, wrapped around EVERY notification (the
    activity emails sent by App\Services\Notifier and the scheduled
    digests alike). Branded here, once, so no notification class has to
    care what an email looks like.

    The dark header matches the app's sidebar (--sidebar-bg #17202e); the
    accent used for buttons and links lives in themes/library.css.
--}}
<x-mail::layout>
{{-- Header --}}
<x-slot:header>
<x-mail::header :url="config('app.url')">
{{ config('app.name') }}
</x-mail::header>
</x-slot:header>

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-mail::footer>
You are receiving this email because you have a {{ config('app.name') }} account.<br>
Due dates, fines, reservations and payments are always visible in your account as well.

© {{ date('Y') }} {{ config('app.name') }}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
