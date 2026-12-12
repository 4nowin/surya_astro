@extends('pdf.layouts.vedic_patrika')

@section('title', ($tier ?? 'free') === 'detailed' ? ($locale === 'hi' ? 'दैनिक व्यक्तिगत भविष्यफल' : 'Daily Personal Insights Report') : ($locale === 'hi' ? 'दैनिक व्यक्तिगत भविष्यफल - एस्ट्रो सेतु' : 'Daily Personal Insights Report - Astro Setu'))

@section('content')
    @php
        $clientName = $insights['profile']['name'] ?? $native['name'] ?? 'Client';
        $targetDateFormatted = \Carbon\Carbon::parse($insights['target_date'] ?? now())->format('d M Y');
        $overallTone = $insights['summary']['overall_tone'] ?? 'mixed';
        $toneLabel = $insights['summary']['overall_tone_label'] ?? ucfirst($overallTone);
        $toneBadgeClass = match($overallTone) {
            'favourable' => 'badge-green',
            'cautious' => 'badge-red',
            default => 'badge-gold',
        };
        $categoryTitles = [
            'overall' => ['en' => 'Overall Energy & Daily Mindset', 'hi' => 'समग्र ऊर्जा एवं दिन का मिजाज'],
            'career' => ['en' => 'Career, Profession & Business', 'hi' => 'कार्यक्षेत्र, नौकरी एवं व्यापार'],
            'finance' => ['en' => 'Finance, Gains & Expenditure', 'hi' => 'वित्त, धन लाभ एवं व्यय प्रबंधन'],
            'relationships' => ['en' => 'Relationships, Family & Marriage', 'hi' => 'संबंध, पारिवारिक एवं दाम्पत्य जीवन'],
            'wellbeing' => ['en' => 'Wellbeing, Health & Vitality', 'hi' => 'स्वास्थ्य, मानसिक संतुलन एवं ऊर्जा'],
            'opportunities_cautions' => ['en' => 'Opportunities & Cautions', 'hi' => 'अवसर एवं सावधानियां'],
            'guidance' => ['en' => 'Daily Guidance & Remedial Action', 'hi' => 'दैनिक मार्गदर्शन एवं उपाय'],
        ];
        $allCategories = $insights['categories'] ?? [];
        $part1Keys = ['overall', 'career', 'finance', 'relationships'];
    @endphp

    {{-- PAGE 1: CEREMONIAL HEADER, NATIVE REFERENCE & OVERALL DAY THEME --}}
    <div class="auspicious-top">
        {{ $locale === 'hi' ? '|| श्री गणेशाय नमः ||' : 'VEDIC ASTROLOGY REPORT' }}
    </div>

    <div class="text-center" style="margin: 14px 0 18px 0;">
        @include('pdf.partials.vedic_emblem', ['size' => 76])
        <div class="patrika-h1" style="font-size: 20pt; margin-top: 10px;">
            {{ $locale === 'hi' ? 'दैनिक व्यक्तिगत भविष्यफल' : 'DAILY PERSONAL INSIGHTS' }}
        </div>
        <div style="font-size: 11pt; color: #5C4033;">
            {{ $locale === 'hi' ? 'जातक:' : 'Prepared For:' }} <strong>{{ $clientName }}</strong>
            &nbsp;•&nbsp;
            {{ $locale === 'hi' ? 'दिनांक:' : 'Date:' }} <strong>{{ $targetDateFormatted }}</strong>
        </div>
    </div>

    <div class="patrika-card avoid-break">
        <div class="patrika-h3" style="margin-top: 0;">
            {{ $locale === 'hi' ? 'जन्म पत्रिका संदर्भ एवं चन्द्र स्थिति' : 'Birth Chart Reference & Moon Position' }}
        </div>
        <table class="vedic-table" style="margin-bottom: 0;">
            <tr>
                <td style="width: 24%; font-weight: bold;">{{ $locale === 'hi' ? 'जातक का नाम' : 'Client Name' }}</td>
                <td style="width: 26%;">{{ $clientName }}</td>
                <td style="width: 24%; font-weight: bold;">{{ $locale === 'hi' ? 'जन्म स्थान' : 'Birth City' }}</td>
                <td style="width: 26%;">{{ $insights['profile']['birth_city'] ?? $native['city'] ?? '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">{{ $locale === 'hi' ? 'चन्द्र राशि' : 'Moon Sign (Rashi)' }}</td>
                <td><strong>{{ $insights['birth_chart_reference']['moon_sign']['name'] ?? $native['moon_sign'] ?? '-' }}</strong></td>
                <td style="font-weight: bold;">{{ $locale === 'hi' ? 'जन्म नक्षत्र' : 'Birth Nakshatra' }}</td>
                <td><strong>{{ $insights['birth_chart_reference']['nakshatra']['name'] ?? $native['nakshatra'] ?? '-' }}</strong></td>
            </tr>
        </table>
    </div>

    <div class="patrika-highlight-card avoid-break" style="margin-top: 16px;">
        <div style="margin-bottom: 6px;">
            <span style="font-size: 12pt; font-weight: bold; color: #8B1E1E;">
                {{ $locale === 'hi' ? 'आज का दिन कैसा रहेगा:' : "Today's Overall Trajectory:" }}
            </span>
            &nbsp;
            <span class="badge {{ $toneBadgeClass }}">{{ $toneLabel }}</span>
        </div>
        <div style="font-size: 11.5pt; font-weight: bold; color: #2B1B17; margin-bottom: 6px;">
            {{ $insights['summary']['headline'] ?? '' }}
        </div>
        @if(!empty($insights['summary']['primary_influences']))
            <div style="font-size: 10pt; color: #5C4033;">
                &bull; {{ implode(' &bull; ', $insights['summary']['primary_influences']) }}
            </div>
        @endif
    </div>

    @include('pdf.partials.branding_footer')
    <div class="page-break"></div>

    {{-- PAGE 2: LIFE AREAS PART 1 --}}
    <div class="auspicious-top">
        {{ $locale === 'hi' ? 'दैनिक जीवन क्षेत्र मार्गदर्शन (भाग १)' : 'DAILY LIFE AREAS GUIDANCE (PART 1)' }}
    </div>
    <div class="patrika-h2">
        {{ $locale === 'hi' ? 'ऊर्जा, कार्यक्षेत्र, वित्त एवं संबंध' : 'Energy, Career, Finance & Relationships' }}
    </div>

    @foreach($part1Keys as $catKey)
        @if(isset($allCategories[$catKey]))
            @php
                $catData = $allCategories[$catKey];
                $catTone = $catData['tone'] ?? 'mixed';
                $pillClass = match($catTone) {
                    'favourable' => 'badge-green',
                    'cautious' => 'badge-red',
                    default => 'badge-gold',
                };
                $titleEnHi = $categoryTitles[$catKey][$locale] ?? ucfirst(str_replace('_', ' ', $catKey));
            @endphp
            <div class="patrika-card avoid-break">
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 6px;">
                    <tr>
                        <td style="font-size: 12pt; font-weight: bold; color: #8B1E1E;">{{ $titleEnHi }}</td>
                        <td style="text-align: right;">
                            <span class="badge {{ $pillClass }}">{{ ucfirst($catTone) }}</span>
                        </td>
                    </tr>
                </table>
                @if(!empty($catData['headline']))
                    <div style="font-size: 10.5pt; font-weight: bold; color: #6B1616; margin-bottom: 4px;">
                        {{ $catData['headline'] }}
                    </div>
                @endif
                <div style="font-size: 10.5pt; color: #2B1B17;">
                    {{ $catData['description'] ?? ($catData['narrative'] ?? '') }}
                </div>
                @if(!empty($catData['guidance']))
                    <div style="margin-top: 6px; padding-top: 6px; border-top: 1px dashed #C59B27; font-size: 9.5pt; color: #5C4033;">
                        <strong>{{ $locale === 'hi' ? 'सुझाव / उपाय:' : 'Actionable Guidance:' }}</strong> {{ $catData['guidance'] }}
                    </div>
                @endif
            </div>
        @endif
    @endforeach
    <div class="page-break"></div>

    {{-- PAGE 3: LIFE AREAS PART 2, TRANSITS & CLOSING --}}
    <div class="auspicious-top">
        {{ $locale === 'hi' ? 'दैनिक जीवन क्षेत्र मार्गदर्शन (भाग २) एवं गोचर' : 'DAILY GUIDANCE (PART 2) & PLANETARY TRANSITS' }}
    </div>
    <div class="patrika-h2">
        {{ $locale === 'hi' ? 'स्वास्थ्य, सावधानियां एवं दैनिक उपाय' : 'Wellbeing, Cautions & Remedial Guidance' }}
    </div>

    @foreach($allCategories as $catKey => $catData)
        @if(!in_array($catKey, $part1Keys, true))
            @php
                $catTone = $catData['tone'] ?? 'mixed';
                $pillClass = match($catTone) {
                    'favourable' => 'badge-green',
                    'cautious' => 'badge-red',
                    default => 'badge-gold',
                };
                $titleEnHi = $categoryTitles[$catKey][$locale] ?? ucfirst(str_replace('_', ' ', $catKey));
            @endphp
            <div class="patrika-card avoid-break">
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 6px;">
                    <tr>
                        <td style="font-size: 12pt; font-weight: bold; color: #8B1E1E;">{{ $titleEnHi }}</td>
                        <td style="text-align: right;">
                            <span class="badge {{ $pillClass }}">{{ ucfirst($catTone) }}</span>
                        </td>
                    </tr>
                </table>
                @if(!empty($catData['headline']))
                    <div style="font-size: 10.5pt; font-weight: bold; color: #6B1616; margin-bottom: 4px;">
                        {{ $catData['headline'] }}
                    </div>
                @endif
                <div style="font-size: 10.5pt; color: #2B1B17;">
                    {{ $catData['description'] ?? ($catData['narrative'] ?? '') }}
                </div>
                @if(!empty($catData['guidance']))
                    <div style="margin-top: 6px; padding-top: 6px; border-top: 1px dashed #C59B27; font-size: 9.5pt; color: #5C4033;">
                        <strong>{{ $locale === 'hi' ? 'सुझाव / उपाय:' : 'Actionable Guidance:' }}</strong> {{ $catData['guidance'] }}
                    </div>
                @endif
            </div>
        @endif
    @endforeach

    @if(!empty($insights['transits_summary']) && is_array($insights['transits_summary']))
        <div class="patrika-h3">{{ $locale === 'hi' ? 'वर्तमान गोचर स्थिति (ग्रह प्रभाव)' : 'Current Planetary Transits (Gochara)' }}</div>
        <table class="vedic-table">
            <thead>
                <tr>
                    <th style="width: 25%;">{{ $locale === 'hi' ? 'ग्रह' : 'Planet' }}</th>
                    <th style="width: 25%;">{{ $locale === 'hi' ? 'गोचर राशि' : 'Transit Sign' }}</th>
                    <th style="width: 25%;">{{ $locale === 'hi' ? 'भाव' : 'House from Moon' }}</th>
                    <th style="width: 25%;">{{ $locale === 'hi' ? 'प्रभाव' : 'Influence' }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($insights['transits_summary'] as $tp)
                <tr>
                    <td><strong>{{ $tp['planet'] ?? '-' }}</strong></td>
                    <td>{{ $tp['transit_sign'] ?? '-' }}</td>
                    <td>{{ $tp['gochara_house'] ?? '-' }} {{ $locale === 'hi' ? 'भाव' : 'House' }}</td>
                    <td>{{ $tp['influence'] ?? ($locale === 'hi' ? 'सक्रिय' : 'Active') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="patrika-card avoid-break">
        <strong>{{ $locale === 'hi' ? 'वैदिक ज्योतिष अस्वीकरण:' : 'Astrological Disclaimer:' }}</strong>
        {{ $locale === 'hi'
            ? 'दैनिक भविष्यफल गोचर ग्रहों की चन्द्र राशि से स्थिति पर आधारित मार्गदर्शन है। इसे चिकित्सीय, विधिक या वित्तीय सलाह न समझें।'
            : 'Daily insights are based on transit (Gochara) alignments relative to natal moon placement for guidance and mindfulness purposes only.' }}
    </div>

    <div class="text-center" style="margin-top: 10px; font-weight: bold; color: #8B1E1E;">
        {{ $locale === 'hi' ? '~ सर्वे भवन्तु सुखिनः ~' : '~ Sarve Bhavantu Sukhinah ~' }}
    </div>
@endsection
