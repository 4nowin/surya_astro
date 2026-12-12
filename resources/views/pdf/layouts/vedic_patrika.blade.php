<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>@yield('title', $locale === 'hi' ? 'वैदिक ज्योतिष पत्रिका - एस्ट्रो सेतु' : 'Vedic Astrology Report - Astro Setu')</title>
    <style>
        @font-face {
            font-family: 'NotoDevanagari';
            src: url('{{ $fontRegular }}') format('truetype');
            font-weight: normal;
            font-style: normal;
        }
        @font-face {
            font-family: 'NotoDevanagari';
            src: url('{{ $fontBold }}') format('truetype');
            font-weight: bold;
            font-style: normal;
        }
        @font-face {
            font-family: 'Noto Sans Devanagari';
            src: url('{{ $fontRegular }}') format('truetype');
            font-weight: normal;
            font-style: normal;
        }
        @font-face {
            font-family: 'Noto Sans Devanagari';
            src: url('{{ $fontBold }}') format('truetype');
            font-weight: bold;
            font-style: normal;
        }

        @page {
            margin: 44px 44px 48px 44px;
            size: A4 portrait;
        }

        html, body {
            background-color: #FAF5E8;
            color: #2B1B17;
            font-family: {!! $locale === 'hi' ? 'NotoDevanagari, "Noto Sans Devanagari", sans-serif' : "'DejaVu Sans', sans-serif" !!};
            font-size: 11pt;
            line-height: 1.6;
            margin: 0;
            padding: 0;
        }

        body, table, td, th, div, span, p, h1, h2, h3, h4, em, strong, b, i {
            font-family: {!! $locale === 'hi' ? 'NotoDevanagari, "Noto Sans Devanagari", sans-serif' : "'DejaVu Sans', sans-serif" !!};
        }

        /* Fixed Warm Parchment Canvas + Double Ornamental Maroon & Gold Border on Every Page */
        .patrika-bg {
            position: fixed;
            top: -44px;
            left: -44px;
            right: -44px;
            bottom: -48px;
            background-color: #FAF5E8;
            z-index: -20;
        }

        .patrika-border-outer {
            position: fixed;
            top: -28px;
            left: -28px;
            right: -28px;
            bottom: -30px;
            border: 2.2px solid #8B1E1E;
            z-index: -10;
        }

        .patrika-border-inner {
            position: fixed;
            top: -22px;
            left: -22px;
            right: -22px;
            bottom: -24px;
            border: 1px solid #C59B27;
            z-index: -10;
        }

        .corner-motif {
            position: fixed;
            width: 18px;
            height: 18px;
            z-index: -5;
        }
        .corner-tl { top: -30px; left: -30px; }
        .corner-tr { top: -30px; right: -30px; }
        .corner-bl { bottom: -32px; left: -30px; }
        .corner-br { bottom: -32px; right: -30px; }

        .page-break { page-break-after: always; }
        .avoid-break { page-break-inside: avoid; }

        /* Auspicious Header */
        .auspicious-top {
            text-align: center;
            color: #8B1E1E;
            font-size: 11pt;
            font-weight: bold;
            letter-spacing: 1px;
            margin-bottom: 10px;
            padding-bottom: 6px;
            border-bottom: 1.5px solid #C59B27;
        }

        /* Headings */
        .patrika-h1 {
            font-size: 22pt;
            font-weight: bold;
            color: #8B1E1E;
            margin: 8px 0 6px 0;
            letter-spacing: 0.6px;
        }
        .patrika-h2 {
            font-size: 15pt;
            font-weight: bold;
            color: #8B1E1E;
            border-bottom: 1.5px solid #C59B27;
            padding-bottom: 5px;
            margin: 14px 0 10px 0;
        }
        .patrika-h3 {
            font-size: 12.5pt;
            font-weight: bold;
            color: #6B1616;
            margin: 10px 0 6px 0;
        }

        /* Cards & Containers */
        .patrika-card {
            background-color: #FFFDF7;
            border: 1.2px solid #C59B27;
            border-radius: 6px;
            padding: 14px 16px;
            margin-bottom: 14px;
        }

        .patrika-highlight-card {
            background-color: #F5EBD6;
            border: 1.5px solid #8B1E1E;
            border-radius: 6px;
            padding: 14px 18px;
            margin-bottom: 14px;
        }

        /* Section Divider Page */
        .section-divider {
            text-align: center;
            padding: 140px 24px 60px 24px;
        }
        .section-divider-num {
            font-size: 11pt;
            font-weight: bold;
            color: #B8860B;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        .section-divider-title {
            font-size: 22pt;
            font-weight: bold;
            color: #8B1E1E;
            margin-bottom: 12px;
        }
        .section-divider-sub {
            font-size: 11.5pt;
            color: #5C4033;
            max-width: 420px;
            margin: 0 auto;
            line-height: 1.6;
        }

        /* Tables */
        .vedic-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            background-color: #FFFDF7;
        }
        .vedic-table th {
            background-color: #8B1E1E;
            color: #FAF5E8;
            font-weight: bold;
            font-size: 10pt;
            padding: 8px 10px;
            text-align: left;
            border: 1px solid #8B1E1E;
        }
        .vedic-table td {
            font-size: 10pt;
            padding: 7px 10px;
            border: 1px solid #DFCFAF;
            color: #2B1B17;
            vertical-align: top;
        }
        .vedic-table tr:nth-child(even) td {
            background-color: #FBF4E4;
        }

        /* Badges */
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 8.5pt;
            font-weight: bold;
        }
        .badge-maroon { background-color: #8B1E1E; color: #FAF5E8; }
        .badge-gold { background-color: #F3E3B8; color: #6B4C06; border: 1px solid #C59B27; }
        .badge-green { background-color: #E6F4EA; color: #1E6B3A; border: 1px solid #93C9A6; }
        .badge-red { background-color: #FBE9E7; color: #8B1E1E; border: 1px solid #E5A099; }

        /* Practitioner Branding Footer Card */
        .branding-footer-card {
            background-color: #FFFDF7;
            border: 1.5px solid #C59B27;
            border-radius: 6px;
            padding: 12px 16px;
            margin-top: 16px;
        }
        .muted { color: #6D564A; }
        .gold-text { color: #B8860B; }
        .maroon-text { color: #8B1E1E; }
        .text-center { text-align: center; }

        @yield('extra_styles')
    </style>
</head>
<body>
    {{-- Fixed Page Frame on Every Page --}}
    <div class="patrika-bg"></div>
    <div class="patrika-border-outer"></div>
    <div class="patrika-border-inner"></div>
    <div class="corner-motif corner-tl">
        <svg viewBox="0 0 24 24" width="18" height="18"><polygon points="12,2 22,12 12,22 2,12" fill="#C59B27" stroke="#8B1E1E" stroke-width="1.5"/></svg>
    </div>
    <div class="corner-motif corner-tr">
        <svg viewBox="0 0 24 24" width="18" height="18"><polygon points="12,2 22,12 12,22 2,12" fill="#C59B27" stroke="#8B1E1E" stroke-width="1.5"/></svg>
    </div>
    <div class="corner-motif corner-bl">
        <svg viewBox="0 0 24 24" width="18" height="18"><polygon points="12,2 22,12 12,22 2,12" fill="#C59B27" stroke="#8B1E1E" stroke-width="1.5"/></svg>
    </div>
    <div class="corner-motif corner-br">
        <svg viewBox="0 0 24 24" width="18" height="18"><polygon points="12,2 22,12 12,22 2,12" fill="#C59B27" stroke="#8B1E1E" stroke-width="1.5"/></svg>
    </div>

    @yield('content')

    @php
        $footerBrandLabel = ($tier ?? 'free') === 'detailed'
            ? (string) ($branding['practitioner_name'] ?? ($locale === 'hi' ? 'वैदिक ज्योतिष परामर्श' : 'Vedic Astrology Practice'))
            : ($locale === 'hi' ? 'एस्ट्रो सेतु — वैदिक ज्योतिष मंच' : 'Astro Setu — Vedic Astrology Platform');
    @endphp
    <script type="text/php">
        if (isset($pdf)) {
            $isHi = ("{{ $locale }}" === 'hi');
            $font = $fontMetrics->getFont($isHi ? "NotoDevanagari" : "DejaVu Sans", "normal");
            $size = 8.5;
            $leftText = @json($footerBrandLabel);
            $pdf->page_text(44, 812, $leftText, $font, $size, [0.42, 0.25, 0.20]);
            $pagePattern = $isHi ? "पृष्ठ {PAGE_NUM} / {PAGE_COUNT}" : "Page {PAGE_NUM} of {PAGE_COUNT}";
            $width = $pdf->get_width();
            $textWidth = $fontMetrics->getTextWidth($pagePattern, $font, $size);
            $pdf->page_text($width - $textWidth - 44, 812, $pagePattern, $font, $size, [0.54, 0.12, 0.12]);
        }
    </script>
</body>
</html>
