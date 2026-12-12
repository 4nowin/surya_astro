@extends('pdf.layouts.vedic_patrika')

@section('title', ($tier ?? 'free') === 'detailed' ? ($locale === 'hi' ? 'दैनिक पञ्चाङ्ग' : 'Daily Vedic Panchanga Report') : ($locale === 'hi' ? 'दैनिक पञ्चाङ्ग - एस्ट्रो सेतु' : 'Daily Vedic Panchanga Report - Astro Setu'))

@section('content')
    @php
        $targetDateFormatted = \Carbon\Carbon::parse($panchang['metadata']['target_date'] ?? $panchang['date'] ?? now())->format('d M Y');
    @endphp

    {{-- PAGE 1: CEREMONIAL HEADER, SOLAR/LUNAR SUMMARY & CORE PANCHANGA --}}
    <div class="auspicious-top">
        {{ $locale === 'hi' ? '|| श्री गणेशाय नमः ||' : 'VEDIC ASTROLOGY REPORT' }}
    </div>

    <div class="text-center" style="margin: 10px 0 16px 0;">
        @include('pdf.partials.vedic_emblem', ['size' => 68])
        <div class="patrika-h1" style="font-size: 20pt; margin-top: 8px;">
            {{ $locale === 'hi' ? 'दैनिक वैदिक पञ्चाङ्ग' : 'DAILY VEDIC PANCHANGA' }}
        </div>
        <div style="font-size: 11pt; color: #5C4033;">
            <strong>{{ $targetDateFormatted }}</strong> • {{ $location['city'] ?? 'Varanasi' }}
            ({{ round((float)($location['latitude'] ?? 25.31), 2) }}°N, {{ round((float)($location['longitude'] ?? 82.97), 2) }}°E)
        </div>
    </div>

    <div class="patrika-card avoid-break">
        <div class="patrika-h3" style="margin-top: 0;">
            {{ $locale === 'hi' ? 'पञ्चाङ्ग प्रमुख अंग एवं सूर्य-चन्द्र उदय' : 'Core Panchanga & Solar-Lunar Timings' }}
        </div>
        <table class="vedic-table" style="margin-bottom: 0;">
            <tr>
                <td style="width: 24%; font-weight: bold;">{{ $locale === 'hi' ? 'वार (दिन)' : 'Vara (Day)' }}</td>
                <td style="width: 26%;">{{ $panchang['panchanga']['vara']['name'] ?? '-' }} {{ !empty($panchang['panchanga']['vara']['sanskrit']) ? '(' . $panchang['panchanga']['vara']['sanskrit'] . ')' : '' }}</td>
                <td style="width: 24%; font-weight: bold;">{{ $locale === 'hi' ? 'सूर्योदय' : 'Sunrise' }}</td>
                <td style="width: 26%;">{{ $panchang['sun_moon']['sunrise'] ?? ($panchang['sun']['sunrise'] ?? '-') }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">{{ $locale === 'hi' ? 'तिथि' : 'Tithi' }}</td>
                <td>{{ $panchang['panchanga']['tithi']['name'] ?? '-' }} ({{ $panchang['panchanga']['tithi']['paksha'] ?? '-' }})</td>
                <td style="font-weight: bold;">{{ $locale === 'hi' ? 'सूर्यास्त' : 'Sunset' }}</td>
                <td>{{ $panchang['sun_moon']['sunset'] ?? ($panchang['sun']['sunset'] ?? '-') }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">{{ $locale === 'hi' ? 'नक्षत्र' : 'Nakshatra' }}</td>
                <td>{{ $panchang['panchanga']['nakshatra']['name'] ?? '-' }}</td>
                <td style="font-weight: bold;">{{ $locale === 'hi' ? 'चन्द्रोदय' : 'Moonrise' }}</td>
                <td>{{ $panchang['sun_moon']['moonrise'] ?? '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">{{ $locale === 'hi' ? 'योग' : 'Yoga' }}</td>
                <td>{{ $panchang['panchanga']['yoga']['name'] ?? '-' }}</td>
                <td style="font-weight: bold;">{{ $locale === 'hi' ? 'चन्द्रास्त' : 'Moonset' }}</td>
                <td>{{ $panchang['sun_moon']['moonset'] ?? '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">{{ $locale === 'hi' ? 'करण' : 'Karana' }}</td>
                <td>{{ $panchang['panchanga']['karana']['name'] ?? '-' }}</td>
                <td style="font-weight: bold;">{{ $locale === 'hi' ? 'समय क्षेत्र' : 'Timezone' }}</td>
                <td>{{ $location['timezone'] ?? 'Asia/Kolkata' }}</td>
            </tr>
        </table>
    </div>

    <div class="patrika-card avoid-break">
        <div class="patrika-h3" style="margin-top: 0;">
            {{ $locale === 'hi' ? 'हिन्दू काल गणना एवं संवत' : 'Vedic Calendar & Samvat' }}
        </div>
        <table class="vedic-table" style="margin-bottom: 0;">
            <tr>
                <td style="width: 24%; font-weight: bold;">{{ $locale === 'hi' ? 'विक्रम संवत' : 'Vikram Samvat' }}</td>
                <td style="width: 26%;">{{ $panchang['hindu_calendar']['vikram_samvat'] ?? '-' }}</td>
                <td style="width: 24%; font-weight: bold;">{{ $locale === 'hi' ? 'शक संवत' : 'Shaka Samvat' }}</td>
                <td style="width: 26%;">{{ $panchang['hindu_calendar']['shaka_samvat'] ?? '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">{{ $locale === 'hi' ? 'पूर्णिमांत मास' : 'Purnimanta Masa' }}</td>
                <td>{{ $panchang['hindu_calendar']['purnimanta_masa'] ?? '-' }}</td>
                <td style="font-weight: bold;">{{ $locale === 'hi' ? 'अमांत मास' : 'Amanta Masa' }}</td>
                <td>{{ $panchang['hindu_calendar']['amanta_masa'] ?? '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">{{ $locale === 'hi' ? 'ऋतु' : 'Ritu (Season)' }}</td>
                <td>{{ $panchang['hindu_calendar']['ritu'] ?? '-' }}</td>
                <td style="font-weight: bold;">{{ $locale === 'hi' ? 'अयन' : 'Ayana' }}</td>
                <td>{{ $panchang['hindu_calendar']['ayana'] ?? '-' }}</td>
            </tr>
        </table>
    </div>
    <div class="page-break"></div>

    {{-- PAGE 2: MUHURTA TIMINGS & CLOSING --}}
    <div class="auspicious-top">
        {{ $locale === 'hi' ? 'शुभ एवं अशुभ मुहूर्त तालिका' : 'AUSPICIOUS & INAUSPICIOUS MUHURTAS' }}
    </div>

    <div class="patrika-h2">{{ $locale === 'hi' ? 'शुभ मुहूर्त एवं अनुकूल समय' : 'Auspicious Muhurats (Shubh Timings)' }}</div>
    <table class="vedic-table">
        <thead>
            <tr>
                <th style="width: 35%;">{{ $locale === 'hi' ? 'मुहूर्त' : 'Muhurta' }}</th>
                <th style="width: 22%;">{{ $locale === 'hi' ? 'आरंभ' : 'Start Time' }}</th>
                <th style="width: 22%;">{{ $locale === 'hi' ? 'समाप्ति' : 'End Time' }}</th>
                <th style="width: 21%;">{{ $locale === 'hi' ? 'प्रकृति' : 'Nature' }}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>{{ $locale === 'hi' ? 'अभिजीत मुहूर्त' : 'Abhijit Muhurta' }}</strong></td>
                <td>{{ $panchang['auspicious_timings']['abhijit_muhurta']['start'] ?? '-' }}</td>
                <td>{{ $panchang['auspicious_timings']['abhijit_muhurta']['end'] ?? '-' }}</td>
                <td><span class="badge badge-green">{{ $locale === 'hi' ? 'अति शुभ' : 'Auspicious' }}</span></td>
            </tr>
            <tr>
                <td><strong>{{ $locale === 'hi' ? 'ब्रह्म मुहूर्त' : 'Brahma Muhurta' }}</strong></td>
                <td>{{ $panchang['auspicious_timings']['brahma_muhurta']['start'] ?? '-' }}</td>
                <td>{{ $panchang['auspicious_timings']['brahma_muhurta']['end'] ?? '-' }}</td>
                <td><span class="badge badge-green">{{ $locale === 'hi' ? 'शुभ' : 'Auspicious' }}</span></td>
            </tr>
            <tr>
                <td><strong>{{ $locale === 'hi' ? 'अमृत काल' : 'Amrita Kaal' }}</strong></td>
                <td>{{ $panchang['auspicious_timings']['amrita_kaal']['start'] ?? '-' }}</td>
                <td>{{ $panchang['auspicious_timings']['amrita_kaal']['end'] ?? '-' }}</td>
                <td><span class="badge badge-green">{{ $locale === 'hi' ? 'शुभ' : 'Auspicious' }}</span></td>
            </tr>
        </tbody>
    </table>

    <div class="patrika-h2">{{ $locale === 'hi' ? 'अशुभ समय एवं त्याज्य काल' : 'Inauspicious Timings (Ashubh Kaal)' }}</div>
    <table class="vedic-table">
        <thead>
            <tr>
                <th style="width: 35%;">{{ $locale === 'hi' ? 'काल / मुहूर्त' : 'Period / Muhurta' }}</th>
                <th style="width: 22%;">{{ $locale === 'hi' ? 'आरंभ' : 'Start Time' }}</th>
                <th style="width: 22%;">{{ $locale === 'hi' ? 'समाप्ति' : 'End Time' }}</th>
                <th style="width: 21%;">{{ $locale === 'hi' ? 'सुझाव' : 'Guidance' }}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>{{ $locale === 'hi' ? 'राहु काल' : 'Rahu Kaal' }}</strong></td>
                <td>{{ $panchang['inauspicious_timings']['rahu_kaal']['start'] ?? '-' }}</td>
                <td>{{ $panchang['inauspicious_timings']['rahu_kaal']['end'] ?? '-' }}</td>
                <td><span class="badge badge-red">{{ $locale === 'hi' ? 'वर्जित' : 'Avoid New Work' }}</span></td>
            </tr>
            <tr>
                <td><strong>{{ $locale === 'hi' ? 'यमगण्ड' : 'Yamaganda' }}</strong></td>
                <td>{{ $panchang['inauspicious_timings']['yamaganda']['start'] ?? '-' }}</td>
                <td>{{ $panchang['inauspicious_timings']['yamaganda']['end'] ?? '-' }}</td>
                <td><span class="badge badge-red">{{ $locale === 'hi' ? 'वर्जित' : 'Inauspicious' }}</span></td>
            </tr>
            <tr>
                <td><strong>{{ $locale === 'hi' ? 'गुलिक काल' : 'Gulika Kaal' }}</strong></td>
                <td>{{ $panchang['inauspicious_timings']['gulika_kaal']['start'] ?? '-' }}</td>
                <td>{{ $panchang['inauspicious_timings']['gulika_kaal']['end'] ?? '-' }}</td>
                <td><span class="badge badge-gold">{{ $locale === 'hi' ? 'मध्यम' : 'Cautious' }}</span></td>
            </tr>
            @if(!empty($panchang['inauspicious_timings']['dur_muhurta']['start']))
            <tr>
                <td><strong>{{ $locale === 'hi' ? 'दुर्मुहूर्त' : 'Dur Muhurta' }}</strong></td>
                <td>{{ $panchang['inauspicious_timings']['dur_muhurta']['start'] }}</td>
                <td>{{ $panchang['inauspicious_timings']['dur_muhurta']['end'] ?? '-' }}</td>
                <td><span class="badge badge-red">{{ $locale === 'hi' ? 'वर्जित' : 'Inauspicious' }}</span></td>
            </tr>
            @endif
            @if(!empty($panchang['inauspicious_timings']['varjyam']['start']))
            <tr>
                <td><strong>{{ $locale === 'hi' ? 'वर्ज्यम्' : 'Varjyam' }}</strong></td>
                <td>{{ $panchang['inauspicious_timings']['varjyam']['start'] }}</td>
                <td>{{ $panchang['inauspicious_timings']['varjyam']['end'] ?? '-' }}</td>
                <td><span class="badge badge-red">{{ $locale === 'hi' ? 'त्याज्य' : 'Avoid' }}</span></td>
            </tr>
            @endif
        </tbody>
    </table>

    <div class="patrika-card avoid-break" style="margin-top: 16px;">
        <strong>{{ $locale === 'hi' ? 'महत्वपूर्ण सूचना:' : 'Educational Notice:' }}</strong>
        {{ $locale === 'hi'
            ? 'पंचांग गणना पारंपरिक सूर्य-सिद्धान्त व दृक-गणित आधारित है। स्थानीय सूर्योदय अनुसार समय में कुछ मिनटों का अन्तर हो सकता है।'
            : 'Panchang calculations are computed based on traditional Drik Ganita and high-precision ephemeris for the given geographical coordinates.' }}
    </div>

    <div class="text-center" style="margin-top: 14px; font-weight: bold; color: #8B1E1E;">
        {{ $locale === 'hi' ? '~ सर्वे भवन्तु सुखिनः ~' : '~ Sarve Bhavantu Sukhinah ~' }}
    </div>

    @include('pdf.partials.branding_footer')
@endsection
