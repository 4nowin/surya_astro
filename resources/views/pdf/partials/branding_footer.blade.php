@php
    $isDetailedTier = (($tier ?? 'free') === 'detailed');
    $practitionerName = $branding['practitioner_name'] ?? ($locale === 'hi' ? 'वैदिक ज्योतिषाचार्य' : 'Vedic Astrologer');
@endphp
<div class="branding-footer-card avoid-break">
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            @if(!empty($branding['logo_url']))
                <td style="width: 64px; vertical-align: middle; padding-right: 12px;">
                    <img src="{{ $branding['logo_url'] }}" alt="Logo" style="max-height: 48px; max-width: 60px; border-radius: 4px;"/>
                </td>
            @endif
            <td style="vertical-align: middle;">
                <div style="font-size: 11.5pt; font-weight: bold; color: #8B1E1E;">
                    @if($isDetailedTier)
                        {{ $practitionerName }}
                    @else
                        {{ ($locale ?? 'en') === 'hi' ? 'तैयारकर्ता:' : 'Prepared by:' }} {{ $practitionerName }}
                    @endif
                </div>
                @if(!empty($branding['headline']))
                    <div style="font-size: 9.5pt; color: #B8860B; font-weight: bold;">
                        {{ $branding['headline'] }}
                    </div>
                @endif
                <div style="font-size: 9pt; color: #5C4033; margin-top: 2px;">
                    @php
                        $contactParts = array_filter([
                            $branding['phone'] ?? null,
                            $branding['email'] ?? null,
                            $branding['city'] ?? null,
                            $branding['website'] ?? null,
                        ]);
                    @endphp
                    {{ implode(' • ', $contactParts) }}
                </div>
            </td>
            @if(!$isDetailedTier)
                <td style="text-align: right; vertical-align: middle; font-size: 8.5pt; color: #6D564A;">
                    Astro Setu — Vedic Astrology Platform
                </td>
            @endif
        </tr>
    </table>
</div>
