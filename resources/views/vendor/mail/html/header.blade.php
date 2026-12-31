{{--
    The library's own header. The stock version swapped in a Laravel logo
    image; ours is text so it renders identically in every client, needs no
    remotely hosted image (which most clients block by default), and says
    the library's name rather than the framework's.
--}}
@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<span class="header-mark">&#128218;</span> {!! $slot !!}
</a>
</td>
</tr>
