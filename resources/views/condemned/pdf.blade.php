<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Condemned Equipment Certification</title>
    <style>
        @page { size: A4 portrait; margin: 12mm 15mm; }
        body { font-family: Arial, sans-serif; font-size: 11px; line-height: 1.4; color: #000; }
        .iso-header { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .iso-header td { border: 1px solid #000; padding: 4px; text-align: center; vertical-align: middle; }
        .logo-container { text-align: center; white-space: nowrap; padding: 4px !important; width: 24%; }
        .header-logo { height: 36px; width: auto; display: inline-block; vertical-align: middle; margin: 0 3px; }
        .meta-text-table { width: 100%; border-collapse: collapse; font-size: 8px; text-align: left; }
        .meta-text-table td { border: 1px solid #000 !important; padding: 3px !important; vertical-align: middle; }
        .cert-number { text-align: left; font-size: 11px; margin: 8px 0 12px; }
        .cert-title { text-align: center; font-size: 17px; font-weight: bold; line-height: 1.25; margin-bottom: 30px; }
        .cert-body { text-align: justify; font-size: 11px; line-height: 1.55; margin: 0 0 14px; }
        .underline { display: inline-block; border-bottom: 1px solid #000; text-align: center; font-weight: bold; padding: 0 3px; vertical-align: bottom; }
        .findings-heading { font-weight: bold; margin: 0 0 4px; }
        .findings-list { margin: 0 0 15px; padding-left: 24px; }
        .findings-list li { padding: 3px 0; min-height: 16px; }
        .date-line { margin-top: 16px; margin-bottom: 30px; }
        .signature-table { width: 100%; margin-top: 0; border-collapse: collapse; page-break-inside: avoid; }
        .signature-table td { width: 50%; vertical-align: top; padding: 5px 14px 8px 0; }
        .signature-space { height: 30px; line-height: 30px; border-bottom: 1px solid #000; margin: 0 4px 4px; text-align: center; font-weight: bold; }
        .signature-role { text-align: center; font-weight: bold; line-height: 1.3; }
    </style>
</head>
<body>

    <table class="iso-header">
        <tr>
            <td class="logo-container">
                @if(!empty($ksuLogoBase64))
                    <img src="{{ $ksuLogoBase64 }}" class="header-logo" alt="KSU Logo">
                @endif
                @if(!empty($bpLogoBase64))
                    <img src="{{ $bpLogoBase64 }}" class="header-logo" alt="Bagong Pilipinas Logo">
                @endif
                @if(empty($ksuLogoBase64) && empty($bpLogoBase64))
                    <span style="font-size: 9px; font-weight: bold;">KSU / BP LOGOS</span>
                @endif
            </td>
            
            <td style="width: 46%;">
                <strong style="font-size: 16px; display: block; margin-bottom: 2px;">Kalinga State University</strong>
                <span style="font-size: 10px; display: block; margin-bottom: 2px; letter-spacing: 0.5px;">INFORMATION AND COMMUNICATIONS TECHNOLOGY OFFICE</span>
                <strong style="font-size: 11px; display: block;">Condemned Equipment Certification Form</strong>
            </td>
            
            <td style="width: 30%; padding: 0;">
                <table class="meta-text-table">
                    <tr><td style="width: 40%; border-top: none !important; border-left: none !important;"><strong>Doc. Ref No.:</strong></td><td style="border-top: none !important; border-right: none !important;">KSU-ICTO-QF-09</td></tr>
                    <tr><td style="border-left: none !important;"><strong>Effectivity Date:</strong></td><td style="border-right: none !important;">March 24, 2026</td></tr>
                    <tr><td style="border-left: none !important;"><strong>Revision No.:</strong></td><td style="border-right: none !important;">3.0</td></tr>
                    <tr><td style="border-bottom: none !important; border-left: none !important;"><strong>Page No.:</strong></td><td style="border-bottom: none !important; border-right: none !important;">1</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="cert-number">
        <strong>Certification No.:</strong>
        {{ $condemnedEquipment->certification_no ?: ($condemnedEquipment->ticket_number ?? '____________________') }}
    </div>
    <div class="cert-title">CERTIFICATE OF EQUIPMENT CONDEMNATION</div>

    <div class="cert-body">
        This is to certify that the
        <span class="underline" style="min-width: 250px;">
            {{ $condemnedEquipment->equipment_type ?? '' }}
            @if(!empty($condemnedEquipment->brand_model)) ({{ $condemnedEquipment->brand_model }}) @endif
        </span> 
        with serial number
        <span class="underline" style="min-width: 180px;">{{ $condemnedEquipment->serial_no ?: '' }}</span>
        issued to the
        <span class="underline" style="min-width: 220px;">{{ $condemnedEquipment->department ?: $condemnedEquipment->client_name }}</span>
        has undergone a series of troubleshooting procedures conducted by the ICT Office.
    </div>

    @php
        $findingsText = trim((string) $condemnedEquipment->findings_description);
        $findingsLines = $findingsText === '' ? [] : preg_split('/\r\n|\r|\n/', $findingsText);
        $findingsLines = array_values(array_filter($findingsLines, static fn ($line) => trim($line) !== ''));
        $findingsLines = array_pad($findingsLines, max(2, count($findingsLines)), '');
    @endphp
    <div class="findings-heading">Findings:</div>
    <ul class="findings-list">
        @foreach($findingsLines as $finding)
            <li>@if(trim($finding) !== ''){{ trim($finding) }}@else&nbsp;@endif</li>
        @endforeach
    </ul>

    <div class="cert-body">
        The ICT Office hereby certifies that the device is subject to condemnation and scheduled for disposal by the supply office.
    </div>

    <div class="cert-body date-line">
        Issued on the <strong>{{ $condemnedEquipment->date_condemned ? $condemnedEquipment->date_condemned->format('d') : '____' }}</strong>
        day of <strong>{{ $condemnedEquipment->date_condemned ? $condemnedEquipment->date_condemned->format('F') : '_________________' }}</strong>
        {{ $condemnedEquipment->date_condemned ? $condemnedEquipment->date_condemned->format('Y') : '' }}
        at the KSU ICT Office, Bulanao, Tabuk City, Kalinga.
    </div>

    <table class="signature-table">
        <tr>
            <td>
                <div>Prepared by:</div>
                <div class="signature-space">{{ $condemnedEquipment->it_personnel }}</div>
                <div class="signature-role">Administrative Assistant III</div>
            </td>
            <td>
                <div>Assessed by:</div>
                <div class="signature-space">BRIAN S. CUNAL</div>
                <div class="signature-role">Information Systems Analyst I</div>
            </td>
        </tr>
        <tr>
            <td>
                <div>Certified by:</div>
                <div class="signature-space">ATTY. REYMAR G. PAN-OY</div>
                <div class="signature-role">Information Technology Officer I<br>ICTO Head</div>
            </td>
            <td>
                <div>Received by:</div>
                <div class="signature-space">ALLAN JANSEN N. MALAGGAY</div>
                <div class="signature-role">Administrative Officer III</div>
            </td>
        </tr>
    </table>

</body>
</html>