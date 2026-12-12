@extends('pdf.layouts.vedic_patrika')

@section('title', ($tier ?? 'free') === 'detailed' ? ($locale === 'hi' ? 'वैदिक जन्म कुण्डली' : 'Janma Kundali Report') : ($locale === 'hi' ? 'वैदिक जन्म कुण्डली - एस्ट्रो सेतु' : 'Janma Kundali Report - Astro Setu'))

@section('content')
    @php
        $profile = $kundli['profile'] ?? [];
        $nativeName = $profile['name'] ?? 'Native';
        $ascName = ($kundli['ascendant']['status'] ?? '') === 'confirmed'
            ? ($kundli['ascendant']['localized_name'] ?? ($kundli['ascendant']['name'] ?? '-'))
            : ($locale === 'hi' ? 'समय अनिश्चित' : 'Deferred (Approx Time)');
        $moonRashi = $kundli['planets']['moon']['rashi']['localized_name']
            ?? ($kundli['planets']['moon']['rashi']['name'] ?? '-');
        $nakshatraData = $kundli['janma_nakshatra_normalized']
            ?? ($kundli['interpretations'][$locale]['nakshatra']
            ?? ($kundli['interpretations']['en']['nakshatra'] ?? null));
    @endphp

    {{-- PAGE 1: CEREMONIAL COVER PAGE --}}
    <div class="auspicious-top">
        {{ $locale === 'hi' ? '|| श्री गणेशाय नमः ||' : 'VEDIC ASTROLOGY REPORT' }}
    </div>

    <div class="text-center" style="margin-top: 26px;">
        @include('pdf.partials.vedic_emblem', ['size' => 96])
        <div class="patrika-h1" style="margin-top: 16px;">
            {{ $locale === 'hi' ? 'जन्म कुण्डली पत्रिका' : 'JANMA KUNDALI' }}
        </div>
        <div style="font-size: 12pt; color: #B8860B; font-weight: bold; letter-spacing: 1px;">
            {{ $locale === 'hi' ? 'प्रामाणिक पराशर वैदिक ज्योतिष प्रतिवेदन' : 'Authentic Parashari Vedic Horoscope' }}
        </div>
    </div>

    <div class="patrika-highlight-card text-center" style="margin-top: 24px;">
        <div style="font-size: 10pt; color: #6D564A; text-transform: uppercase; letter-spacing: 1px;">
            {{ $locale === 'hi' ? 'जातक / जातिका' : 'Prepared For' }}
        </div>
        <div style="font-size: 20pt; font-weight: bold; color: #8B1E1E; margin: 4px 0 8px 0;">
            {{ $nativeName }}
        </div>
        <div>
            <span class="badge badge-maroon">{{ $locale === 'hi' ? 'लग्न:' : 'Lagna:' }} {{ $ascName }}</span>
            &nbsp;&nbsp;
            <span class="badge badge-gold">{{ $locale === 'hi' ? 'चन्द्र राशि:' : 'Moon Rashi:' }} {{ $moonRashi }}</span>
        </div>
    </div>

    <div class="patrika-card">
        <div class="patrika-h3" style="margin-top: 0;">
            {{ $locale === 'hi' ? 'जन्म विवरण (पंचांग एवं स्थान)' : 'Birth Profile Details' }}
        </div>
        <table class="vedic-table" style="margin-bottom: 0;">
            <tr>
                <td style="width: 24%; font-weight: bold;">{{ $locale === 'hi' ? 'जन्म तिथि' : 'Date of Birth' }}</td>
                <td style="width: 26%;">{{ $profile['date_of_birth'] ?? '-' }}</td>
                <td style="width: 24%; font-weight: bold;">{{ $locale === 'hi' ? 'जन्म समय' : 'Birth Time' }}</td>
                <td style="width: 26%;">{{ $profile['formatted_birth_time'] ?? ($profile['birth_time'] ?? '-') }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">{{ $locale === 'hi' ? 'जन्म स्थान' : 'Birth Place' }}</td>
                <td>{{ $profile['birth_city'] ?? ($profile['place_of_birth'] ?? '-') }}</td>
                <td style="font-weight: bold;">{{ $locale === 'hi' ? 'अक्षांश / देशांतर' : 'Coordinates' }}</td>
                <td>{{ round((float)($profile['latitude'] ?? 0), 4) }}°, {{ round((float)($profile['longitude'] ?? 0), 4) }}°</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">{{ $locale === 'hi' ? 'अयनांश' : 'Ayanamsha' }}</td>
                <td>True Chitra Lahiri</td>
                <td style="font-weight: bold;">{{ $locale === 'hi' ? 'निर्माण तिथि' : 'Generated On' }}</td>
                <td>{{ \Carbon\Carbon::now('Asia/Kolkata')->format('d M Y') }}</td>
            </tr>
        </table>
    </div>

    @include('pdf.partials.branding_footer')
    <div class="page-break"></div>

    {{-- PAGE 2: MANGALA CHARAN & TABLE OF CONTENTS --}}
    <div class="auspicious-top">
        {{ $locale === 'hi' ? '|| मंगलम् भगवान विष्णुः ||' : 'MANGALA CHARAN & CONTENTS' }}
    </div>

    <div class="patrika-highlight-card text-center" style="margin-top: 18px; padding: 20px 24px;">
        <div style="font-size: 13pt; font-weight: bold; color: #8B1E1E; line-height: 1.8;">
            @if($locale === 'hi')
                वक्रतुण्ड महाकाय सूर्यकोटि समप्रभ ।<br/>
                निर्विघ्नं कुरु मे देव सर्वकार्येषु सर्वदा ॥
            @else
                Vakratunda Mahakaya Suryakoti Samaprabha |<br/>
                Nirvighnam Kuru Me Deva Sarva-Karyeshu Sarvada ||
            @endif
        </div>
        <div style="font-size: 9.5pt; color: #5C4033; margin-top: 8px;">
            {{ $locale === 'hi'
                ? 'भगवान श्री गणेश की कृपा से यह जन्म पत्रिका जातक के जीवन पथ, कर्म और कल्याण के मार्गदर्शन हेतु समर्पित है।'
                : 'May the blessings of Lord Ganesha illuminate this Janma Patrika for clarity, dharma, and lifelong wellbeing.' }}
        </div>
    </div>

    <div class="patrika-h2" style="margin-top: 22px;">
        {{ $locale === 'hi' ? 'पत्रिका अनुक्रमणिका (विषय-सूची)' : 'Report Contents Overview' }}
    </div>

    <table class="vedic-table">
        <thead>
            <tr>
                <th style="width: 12%;">{{ $locale === 'hi' ? 'क्र.' : 'No.' }}</th>
                <th style="width: 48%;">{{ $locale === 'hi' ? 'अध्याय / विषय' : 'Section' }}</th>
                <th style="width: 40%;">{{ $locale === 'hi' ? 'विवरण' : 'Description' }}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>1</strong></td>
                <td>{{ $locale === 'hi' ? 'लग्न कुण्डली (D-1) एवं जन्म नक्षत्र' : 'Lagna Kundli (D-1) & Janma Nakshatra' }}</td>
                <td>{{ $locale === 'hi' ? 'मुख्य जन्म चक्र व नक्षत्र विवरण' : 'Primary ascendant chart & birth star' }}</td>
            </tr>
            <tr>
                <td><strong>2</strong></td>
                <td>{{ $locale === 'hi' ? 'चन्द्र कुण्डली (राशि चक्र)' : 'Chandra Kundli (Moon Chart)' }}</td>
                <td>{{ $locale === 'hi' ? 'मन, भावना एवं गोचर आधार चक्र' : 'Lunar chart for mind & transit reference' }}</td>
            </tr>
            <tr>
                <td><strong>3</strong></td>
                <td>{{ $locale === 'hi' ? 'ग्रह स्थिति एवं बल (ग्रह स्पष्ट)' : 'Planetary Positions (Graha Sthiti)' }}</td>
                <td>{{ $locale === 'hi' ? 'अंश, राशि, नक्षत्र व ग्रह अवस्था' : 'Longitudes, signs, nakshatras & dignities' }}</td>
            </tr>
            <tr>
                <td><strong>4</strong></td>
                <td>{{ $locale === 'hi' ? 'द्वादश भाव विवरण' : '12 Bhava (House) Details' }}</td>
                <td>{{ $locale === 'hi' ? 'प्रत्येक भाव का स्वामी व फल कथन' : 'House lords, planets & traditional themes' }}</td>
            </tr>
            <tr>
                <td><strong>5</strong></td>
                <td>{{ $locale === 'hi' ? 'विंशोत्तरी महादशा चक्र' : 'Vimshottari Dasha Timeline' }}</td>
                <td>{{ $locale === 'hi' ? '120 वर्षीय ग्रह दशा अवधि' : '120-year planetary period progression' }}</td>
            </tr>
        </tbody>
    </table>
    <div class="page-break"></div>

    {{-- PAGE 3: LAGNA KUNDLI (D-1) DEDICATED DIAGRAM-FIRST PAGE --}}
    @if($lagnaSvg)
        <div class="auspicious-top">{{ $locale === 'hi' ? 'अध्याय १ — लग्न कुण्डली (D-1)' : 'SECTION 1 — LAGNA KUNDLI (D-1)' }}</div>
        <div class="patrika-h2 text-center" style="border-bottom: none; margin-top: 6px;">
            {{ $locale === 'hi' ? 'लग्न कुण्डली (मुख्य जन्म चक्र)' : 'Lagna Chart (D-1 Ascendant)' }}
        </div>
        <div class="patrika-card text-center" style="padding: 20px;">
            <img src="data:image/svg+xml;charset=utf-8;base64,{{ base64_encode($lagnaSvg) }}"
                 style="width: 265pt; height: 265pt; display: block; margin: 0 auto;"
                 alt="Lagna Chart (D-1)"/>
        </div>

        @if($nakshatraData)
        <div class="patrika-card avoid-break">
            <div class="patrika-h3" style="margin-top: 0;">{{ $locale === 'hi' ? 'जन्म नक्षत्र एवं लग्न सारांश' : 'Janma Nakshatra & Ascendant Summary' }}</div>
            <table class="vedic-table" style="margin-bottom: 0;">
                <tr>
                    <td style="width: 24%; font-weight: bold;">{{ $locale === 'hi' ? 'जन्म नक्षत्र' : 'Nakshatra' }}</td>
                    <td style="width: 26%;">{{ $nakshatraData['localized_name'] ?? ($nakshatraData['name'] ?? '-') }} ({{ $locale === 'hi' ? 'पाद' : 'Pada' }} {{ $nakshatraData['pada'] ?? 1 }})</td>
                    <td style="width: 24%; font-weight: bold;">{{ $locale === 'hi' ? 'नक्षत्र स्वामी' : 'Ruling Lord' }}</td>
                    <td style="width: 26%;">{{ $nakshatraData['localized_lord'] ?? ($nakshatraData['lord'] ?? '-') }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">{{ $locale === 'hi' ? 'देवता' : 'Deity' }}</td>
                    <td>{{ $nakshatraData['deity'] ?? '-' }}</td>
                    <td style="font-weight: bold;">{{ $locale === 'hi' ? 'गण / प्रतीक' : 'Gana / Symbol' }}</td>
                    <td>{{ $nakshatraData['localized_gana'] ?? ($nakshatraData['gana'] ?? '-') }} • {{ $nakshatraData['symbol'] ?? '-' }}</td>
                </tr>
            </table>
        </div>
        @endif
        <div class="page-break"></div>
    @endif

    {{-- PAGE 4: CHANDRA KUNDLI DEDICATED PAGE --}}
    @if($chandraSvg)
        <div class="auspicious-top">{{ $locale === 'hi' ? 'अध्याय २ — चन्द्र कुण्डली' : 'SECTION 2 — CHANDRA KUNDLI' }}</div>
        <div class="patrika-h2 text-center" style="border-bottom: none; margin-top: 6px;">
            {{ $locale === 'hi' ? 'चन्द्र कुण्डली (राशि चक्र)' : 'Chandra Kundli (Moon Chart)' }}
        </div>
        <div class="patrika-card text-center" style="padding: 20px;">
            <img src="data:image/svg+xml;charset=utf-8;base64,{{ base64_encode($chandraSvg) }}"
                 style="width: 265pt; height: 265pt; display: block; margin: 0 auto;"
                 alt="Chandra Chart (Moon)"/>
        </div>
        <div class="patrika-card avoid-break">
            <div class="patrika-h3" style="margin-top: 0;">{{ $locale === 'hi' ? 'चन्द्र राशि महत्व' : 'Significance of Moon Chart' }}</div>
            <p style="margin: 0; font-size: 10.5pt;">
                {{ $locale === 'hi'
                    ? 'चन्द्र कुण्डली मन, भावनात्मक संतुलन, मानसिक प्रवृत्तियों और दैनिक गोचर (राशिफल) के विश्लेषण का मुख्य आधार है। आपकी जन्म चन्द्र राशि ' . $moonRashi . ' है।'
                    : 'The Chandra Kundli places the Moon in the first house to illuminate emotional temperament, mental resilience, and daily Gochara (transit) effects. Your natal Moon sign is ' . $moonRashi . '.' }}
            </p>
        </div>
        <div class="page-break"></div>
    @endif

    {{-- PAGE 5: PLANETARY POSITIONS (GRAHA STHITI) --}}
    <div class="auspicious-top">{{ $locale === 'hi' ? 'अध्याय ३ — ग्रह स्थिति एवं बल' : 'SECTION 3 — PLANETARY POSITIONS' }}</div>
    <div class="patrika-h2">{{ $locale === 'hi' ? 'ग्रह स्पष्ट एवं अवस्था तालिका' : 'Planetary Positions & Dignities (Graha Sthiti)' }}</div>

    <table class="vedic-table">
        <thead>
            <tr>
                <th>{{ $locale === 'hi' ? 'ग्रह' : 'Planet' }}</th>
                <th>{{ $locale === 'hi' ? 'राशि' : 'Rashi' }}</th>
                <th>{{ $locale === 'hi' ? 'अंश' : 'Longitude' }}</th>
                <th>{{ $locale === 'hi' ? 'नक्षत्र (पाद)' : 'Nakshatra (Pada)' }}</th>
                <th>{{ $locale === 'hi' ? 'स्वामी' : 'Lord' }}</th>
                <th>{{ $locale === 'hi' ? 'स्थिति' : 'Dignity' }}</th>
                <th>{{ $locale === 'hi' ? 'गति' : 'Motion' }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($kundli['planets'] ?? [] as $key => $p)
            @php
                $pRashi = $p['rashi'] ?? [];
                $pNak = $p['nakshatra'] ?? [];
            @endphp
            <tr>
                <td><strong>{{ $p['localized_name'] ?? ($p['name'] ?? $key) }}</strong></td>
                <td>{{ $pRashi['localized_name'] ?? ($pRashi['name'] ?? '-') }}</td>
                <td>{{ $p['degree_dms'] ?? (isset($p['longitude']) ? round((float)$p['longitude'], 2) . '°' : '-') }}</td>
                <td>{{ $pNak['localized_name'] ?? ($pNak['name'] ?? '-') }} ({{ $pNak['pada'] ?? 1 }})</td>
                <td>{{ $pNak['localized_lord'] ?? ($pNak['lord'] ?? '-') }}</td>
                <td>
                    <span class="badge badge-gold">
                        {{ $p['localized_dignity'] ?? ucfirst($p['dignity'] ?? 'neutral') }}
                    </span>
                </td>
                <td>{{ $p['localized_motion'] ?? '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <div class="page-break"></div>

    {{-- PAGE 6: 12 HOUSE PLACEMENTS --}}
    @if(!empty($kundli['houses']))
        <div class="auspicious-top">{{ $locale === 'hi' ? 'अध्याय ४ — द्वादश भाव विवरण' : 'SECTION 4 — 12 BHAVA ANALYSIS' }}</div>
        <div class="patrika-h2">{{ $locale === 'hi' ? 'द्वादश भाव एवं स्वामी विवरण' : '12 House (Bhava) Placements' }}</div>
        <table class="vedic-table">
            <thead>
                <tr>
                    <th style="width: 8%;">{{ $locale === 'hi' ? 'भाव' : 'House' }}</th>
                    <th style="width: 20%;">{{ $locale === 'hi' ? 'संज्ञा' : 'Bhava Title' }}</th>
                    <th style="width: 14%;">{{ $locale === 'hi' ? 'राशि' : 'Sign' }}</th>
                    <th style="width: 12%;">{{ $locale === 'hi' ? 'भावेश' : 'Lord' }}</th>
                    <th style="width: 18%;">{{ $locale === 'hi' ? 'उपस्थित ग्रह' : 'Planets' }}</th>
                    <th style="width: 28%;">{{ $locale === 'hi' ? 'महत्व' : 'Significance' }}</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $interpHouses = $kundli['interpretations'][$locale]['houses'] ?? ($kundli['interpretations']['en']['houses'] ?? []);
                @endphp
                @foreach(($kundli['houses'] ?? []) as $h)
                @php
                    $hNum = $h['house_number'] ?? 0;
                    $hInfo = $interpHouses[$hNum] ?? null;
                @endphp
                <tr>
                    <td style="text-align: center; font-weight: bold;">{{ $hNum }}</td>
                    <td>{{ $hInfo['title'] ?? ($hNum . 'th House') }}</td>
                    <td>{{ $h['localized_sign_name'] ?? ($h['sign_name'] ?? '-') }}</td>
                    <td>{{ $h['localized_sign_lord'] ?? ($h['sign_lord'] ?? '-') }}</td>
                    <td>{{ $h['localized_residents'] ?? '-' }}</td>
                    <td>{{ $hInfo['significance'] ?? '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="page-break"></div>
    @endif

    {{-- PAGE 7: VIMSHOTTARI DASHA --}}
    @if(!empty($kundli['dasha']) && ($kundli['dasha']['status'] ?? '') === 'available')
        <div class="auspicious-top">{{ $locale === 'hi' ? 'अध्याय ५ — विंशोत्तरी दशा' : 'SECTION 5 — VIMSHOTTARI DASHA' }}</div>
        <div class="patrika-h2">{{ $locale === 'hi' ? 'विंशोत्तरी महादशा चक्र (१२० वर्ष)' : 'Vimshottari Dasha Timeline (120-Year Cycle)' }}</div>

        @if(!empty($kundli['dasha']['current_dasha']))
        @php
            $curr = $kundli['dasha']['current_dasha'];
            $mdLord = $curr['mahadasha']['localized_lord'] ?? ($curr['mahadasha']['lord'] ?? '-');
            $adLord = $curr['antardasha']['localized_lord'] ?? ($curr['antardasha']['lord'] ?? '-');
            $endDate = !empty($curr['antardasha']['end_date']) ? \Carbon\Carbon::parse($curr['antardasha']['end_date'])->format('d M Y') : '-';
        @endphp
        <div class="patrika-highlight-card avoid-break">
            <strong>{{ $locale === 'hi' ? 'वर्तमान सक्रिय दशा:' : 'Active Planetary Period:' }}</strong>
            {{ $mdLord }} — {{ $adLord }}
            <span class="badge badge-maroon" style="margin-left: 8px;">{{ $locale === 'hi' ? 'समाप्ति:' : 'Until:' }} {{ $endDate }}</span>
        </div>
        @endif

        <table class="vedic-table">
            <thead>
                <tr>
                    <th>{{ $locale === 'hi' ? 'महादशा स्वामी' : 'Mahadasha Lord' }}</th>
                    <th>{{ $locale === 'hi' ? 'अवधि' : 'Duration' }}</th>
                    <th>{{ $locale === 'hi' ? 'आरंभ तिथि' : 'Start Date' }}</th>
                    <th>{{ $locale === 'hi' ? 'समाप्ति तिथि' : 'End Date' }}</th>
                    <th>{{ $locale === 'hi' ? 'स्थिति' : 'Status' }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach(($kundli['dasha']['mahadashas'] ?? []) as $md)
                @php
                    $mdLord = $md['localized_lord'] ?? ($md['lord'] ?? '-');
                    $mdStart = !empty($md['start_date']) ? \Carbon\Carbon::parse($md['start_date'])->format('d M Y') : '-';
                    $mdEnd = !empty($md['end_date']) ? \Carbon\Carbon::parse($md['end_date'])->format('d M Y') : '-';
                @endphp
                <tr style="{{ !empty($md['is_current']) ? 'background-color: #F3E3B8; font-weight: bold;' : '' }}">
                    <td>{{ $mdLord }}</td>
                    <td>{{ $md['years'] ?? 0 }} {{ $locale === 'hi' ? 'वर्ष' : 'Yrs' }}</td>
                    <td>{{ $mdStart }}</td>
                    <td>{{ $mdEnd }}</td>
                    <td>{{ $md['localized_status'] ?? '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="page-break"></div>
    @endif

    {{-- FINAL PAGE: CLOSING & REVERENCE --}}
    <div class="auspicious-top">{{ $locale === 'hi' ? '|| शुभम् भवतु ||' : 'CLOSING & DISCLAIMER' }}</div>
    <div class="text-center" style="margin-top: 40px;">
        @include('pdf.partials.vedic_emblem', ['size' => 72])
        <div class="patrika-h2" style="border-bottom: none; margin-top: 14px;">
            {{ $locale === 'hi' ? '~ सर्वे भवन्तु सुखिनः ~' : '~ Sarve Bhavantu Sukhinah ~' }}
        </div>
        <div style="font-size: 10.5pt; color: #5C4033; margin-bottom: 24px;">
            {{ $locale === 'hi' ? 'सर्वे सन्तु निरामयाः । सर्वे भद्राणि पश्यन्तु मा कश्चिद्दुःखभाग्भवेत् ॥' : 'May all beings be happy, healthy, and blessed with auspiciousness.' }}
        </div>
    </div>

    <div class="patrika-card avoid-break">
        <div class="patrika-h3" style="margin-top: 0;">
            {{ $locale === 'hi' ? 'महत्वपूर्ण वैदिक अस्वीकरण' : 'Important Educational Disclaimer' }}
        </div>
        <p style="margin: 0; font-size: 10pt; color: #5C4033;">
            {{ $locale === 'hi' ? \App\Services\Astrology\Interpretation\KundliInterpretationService::DISCLAIMER_HI : \App\Services\Astrology\Interpretation\KundliInterpretationService::DISCLAIMER_EN }}
        </p>
    </div>

    @include('pdf.partials.branding_footer')
@endsection
