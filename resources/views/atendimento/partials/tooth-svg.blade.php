@php
    $svgPath = public_path('img/dentes/' . $toothNumber . '.svg');
    $svgContent = '';
    if (file_exists($svgPath)) {
        $svgContent = file_get_contents($svgPath);
        $svgContent = preg_replace('/<\?xml.*\?>/is', '', $svgContent);
        $svgContent = preg_replace('/<!DOCTYPE.*?>/is', '', $svgContent);
        $svgContent = preg_replace('/<!-- Creator.*?-->/is', '', $svgContent);
        $svgContent = str_replace('<svg ', '<svg class="tooth-figure" id="tooth-svg-' . $toothNumber . '" ', $svgContent);
    }
@endphp
{!! $svgContent !!}

{{-- 5-Surface Interactive Face Diagram Overlay --}}
<svg class="tooth-faces-svg" viewBox="0 0 24 24" width="24" height="24">
    <!-- Top Face (Vestibular / Superior) -->
    <polygon class="tooth-face-polygon face-top" data-face="top" points="2,2 22,2 17,7 7,7" />
    <!-- Bottom Face (Lingual / Inferior) -->
    <polygon class="tooth-face-polygon face-bottom" data-face="bottom" points="7,17 17,17 22,22 2,22" />
    <!-- Left Face (Mesial / Distal visual left) -->
    <polygon class="tooth-face-polygon face-left" data-face="left" points="2,2 7,7 7,17 2,22" />
    <!-- Right Face (Distal / Mesial visual right) -->
    <polygon class="tooth-face-polygon face-right" data-face="right" points="22,2 17,7 17,17 22,22" />
    <!-- Center Face (Oclusal / Incisal) -->
    <rect class="tooth-face-polygon face-center" data-face="center" x="7" y="7" width="10" height="10" rx="2" ry="2" />
</svg>

{{-- Extraction Overlay (X) --}}
<svg class="tooth-extraction-x" viewBox="0 0 42 68">
    <line x1="6" y1="6" x2="36" y2="62" stroke="#ef4444" stroke-width="3" stroke-linecap="round" opacity="0.8" />
    <line x1="36" y1="6" x2="6" y2="62" stroke="#ef4444" stroke-width="3" stroke-linecap="round" opacity="0.8" />
</svg>
