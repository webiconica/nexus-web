@props(['url'])
<tr>
    <td class="header" style="padding: 28px 24px 18px; text-align: center;">
        <a href="{{ $url }}" style="display: inline-block; text-decoration: none;">
            @if(!empty(config('app.mail_logo_url')))
                <img src="{{ config('app.mail_logo_url') }}"
                     alt="{{ config('app.name') }}"
                     style="height: 36px; width: auto; display: block; margin: 0 auto 8px; border: 0;">
            @endif
            <span style="display: inline-block; font-family: 'Plus Jakarta Sans', Arial, sans-serif; font-size: 18px; font-weight: 800; letter-spacing: 0.06em; color: #1A0B5E; text-transform: uppercase;">
                {{ $slot }}
            </span>
        </a>
    </td>
</tr>