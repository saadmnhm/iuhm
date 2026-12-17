@php
    $logoPath = public_path('assets/site/images/iuhm_logo.png');
    $logoData = is_file($logoPath)
        ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
        : null;
    $docTitle = $title ?? 'Document';
    $docSubtitle = $subtitle ?? 'IUHM — Initiative Urbaine Hors des Murs';
@endphp
<table class="brand-table">
    <tr>
        <td style="width:70px;">
            @if($logoData)
                <img src="{{ $logoData }}" alt="IUHM" class="brand-logo">
            @endif
        </td>
        <td>
            <div class="brand-title">{{ $docTitle }}</div>
            <div class="brand-subtitle">{{ $docSubtitle }}</div>
        </td>
        <td class="brand-org">
            IUHM<br>
            <span style="font-weight: normal; color: #5b6473;">{{ now()->format('d/m/Y') }}</span>
        </td>
    </tr>
</table>
