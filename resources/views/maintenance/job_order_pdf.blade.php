<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>KSU-ICTO - Preventive Maintenance Form</title>
    <style>
        @page { size: A4 portrait; margin: 8mm; }
        body { font-family: sans-serif; font-size: 9px; line-height: 1.1; color: #000; margin: 0; }
        
        /* Header Table */
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 7px; }
        .header-table td { border: 1px solid #000; padding: 3px; vertical-align: middle; }
        .logo-box { width: 22%; text-align: center; white-space: nowrap; }
        .logo { width: 58px; height: auto; display: inline-block; margin: 0 2px; vertical-align: middle; }
        .univ-text { width: 43%; font-size: 14px; font-weight: bold; text-align: center; }
        .qms-text { width: 43%; font-size: 9px; text-align: center; font-weight: bold; text-transform: uppercase; }
        .header-center { width: 43%; text-align: center; vertical-align: middle; padding: 8px; }
        .doc-label { width: 17%; font-size: 8px; }
        .doc-value { width: 18%; font-size: 8px; text-align: center; }

        /* Information Section */
        .info-section { width: 100%; margin-bottom: 7px; padding: 2px 0; box-sizing: border-box; }
        .info-table { width: 100%; border-collapse: collapse; }
        .info-table td { border: none; padding: 2px 1px; font-size: 8px; vertical-align: bottom; }
        .info-label { font-weight: bold; text-transform: uppercase; white-space: nowrap; }
        .underline { border-bottom: 1px solid #000; padding-left: 3px; width: 100%; display: block; min-height: 10px; }

        /* Checklist Table */
        .checklist-table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        .checklist-table th, .checklist-table td { border: 1px solid #000; padding: 2px 3px; font-size: 8px; }
        .checklist-table th { background: #f2f2f2; text-transform: uppercase; text-align: center; font-weight: bold; }
        .category-row { background: transparent; font-weight: bold; text-align: left; font-size: 8.5px; padding-left: 4px; }
        
        .check-box { width: 11px; height: 11px; border: 1px solid #000; text-align: center; font-family: DejaVu Sans, sans-serif; }
        .checked { font-size: 9px; font-weight: bold; }

        /* Footer Signatures */
        .footer-table { width: 100%; border-collapse: collapse; margin-top: 7px; }
        .footer-table td { border: none; padding: 5px; vertical-align: top; font-size: 8px; }
        .sig-container { text-align: center; margin-top: 18px; }
        .sig-line { border-top: 1px solid #000; width: 85%; margin: 0 auto 3px auto; }
        .sig-subtitle { font-size: 8.5px; color: #333; }
    </style>
</head>
<body>
    @php $stored = json_decode($maintenance->description, true) ?? []; @endphp

    <table class="header-table">
        <tr>
            <td rowspan="4" class="logo-box">
                @php
                    $logoPath = public_path('image/school-logo.jpg');
                    $bagongPilipinasPath = public_path('image/Bagong-Pilipinas.png');
                    $logoData = "";
                    $bpData = "";
                    if (file_exists($logoPath)) {
                        $logoData = base64_encode(file_get_contents($logoPath));
                    }
                    if (file_exists($bagongPilipinasPath)) {
                        $bpData = base64_encode(file_get_contents($bagongPilipinasPath));
                    }
                @endphp
                @if($logoData)
                    <img src="data:image/jpeg;base64,{{ $logoData }}" class="logo">
                @endif
                @if($bpData)
                    <img src="data:image/png;base64,{{ $bpData }}" class="logo">
                @endif
            </td>
            <td rowspan="4" class="header-center">
                <div style="font-size: 14px; font-weight: bold;">Kalinga State University</div>
                <div style="font-size: 9px; font-weight: bold; text-transform: uppercase; margin: 8px 0;">INFORMATION AND COMMUNICATIONS<br>TECHNOLOGY OFFICE</div>
                <div style="font-size: 11px;">Preventive Maintenance Form</div>
            </td>
            <td class="doc-label">Doc. Ref No.:</td>
            <td class="doc-value">KSU-ICTO-QF-05</td>
        </tr>
        <tr>
            <td class="doc-label">Effectivity Date:</td>
            <td class="doc-value">March 24, 2026</td>
        </tr>
        <tr>
            <td class="doc-label">Revision No.:</td>
            <td class="doc-value">3.0</td>
        </tr>
        <tr>
            <td class="doc-label">Page No.:</td>
            <td class="doc-value">1</td>
        </tr>
    </table>

    <div class="info-section">
        <table class="info-table">
            <tr>
                <td style="width: 14%;"><span class="info-label">Name of Office/College:</span></td>
                <td style="width: 46%;"><span class="underline">{{ $maintenance->office_college }}</span></td>
                <td style="width: 8%; text-align: right;"><span class="info-label">Frequency:</span></td>
                <td style="width: 32%;"><span class="underline">{{ strtoupper($maintenance->frequency) ?? 'SEMI-ANNUAL' }}</span></td>
            </tr>
            <tr>
                <td><span class="info-label">Name of ICT in charge:</span></td>
                <td><span class="underline">{{ $maintenance->assignees->pluck('name')->implode(', ') }}</span></td>
                <td style="text-align: right;"><span class="info-label">Devices/Brand/Model:</span></td>
                <td><span class="underline">{{ $maintenance->title }} / {{ $maintenance->device_model }}</span></td>
            </tr>
            <tr>
                <td><span class="info-label">Property No.:</span></td>
                <td><span class="underline">{{ $maintenance->property_number ?? 'N/A' }}</span></td>
                <td style="text-align: right;"><span class="info-label">Serial No.:</span></td>
                <td><span class="underline">{{ $maintenance->serial_number ?? 'N/A' }}</span></td>
            </tr>
        </table>
    </div>

    <table class="checklist-table">
        <thead>
            <tr>
                <th rowspan="2" width="25">No.</th>
                <th rowspan="2" width="350">Preventive Maintenance Task<br><span style="font-size:7.5px; font-weight:normal; text-transform:none;">Tasks to be performed by ICT In-charge</span></th>
                <th colspan="2" width="160">Date and Year of Maintenance</th>
            </tr>
            <tr>
                <th width="80">
                    <div>{{ $stored['maintenance_date_primary'] ?? '' }}</div>
                    <span style="font-size:7.5px; font-weight:normal;">(mm/dd/yyyy)</span>
                </th>
                <th width="80">
                    <div>{{ $stored['maintenance_date_secondary'] ?? '' }}</div>
                    <span style="font-size:7.5px; font-weight:normal;">(mm/dd/yyyy)</span>
                </th>
            </tr>
        </thead>
        <tbody>
            @php
                $doneTasks = $stored['tasks'] ?? [];
                
                $tasks = [
                    'SOFTWARE APPLICATION' => [
                        'Empty the Recycle Bin', 'Delete .temp files', 'Delete the files that begin with a tilde',
                        'Delete the .check files, and switch the file', 'Run Scandisk and defrag the drive as needed',
                        'Check browser history and cache files', 'Clean out Windows temporary Internet files',
                        'Confirm that backups are already done', 'Update drivers as needed',
                        'Check the Operating system and Applications', 'Update the anti-virus software if needed'
                    ],
                    'HARDWARE' => [
                        'Check cable connections', 'Check the power sources', 'Clean the mouse',
                        'Clean the keyboard', 'Clean the screen/monitor', 'Clean the CD/DVD -ROM Drive',
                        'Check the fan', 'Check the network hardware'
                    ],
                    'OTHER DEVICES' => [
                        'Check nozzle', 'Check head cleaning', 'Check power flush ink', 'Check ink waste pad',
                        'Check ink level/toner', 'Clean Projector headlamp', 'Check projector power sources and cable',
                        'Check projector fan', 'Check network switches, cable port', 'Check network cable crimp head (rj45 etc.)',
                        'Check network switches fan', 'Check network switches, power sources', 'Check access point (AP) port connection',
                        'Check access point (AP) cable crimp head', 'Check the router cable port', 'Check router crimp head (rj45 and etc.)',
                        'Check network radio antenna UTP cable', 'Check network radio antenna alignment'
                    ]
                ];

                $globalIndex = 1;
                $taskIndex = 0;
                $performedPrimary = array_map('intval', $stored['performed_primary'] ?? $stored['performed'] ?? []);
                $performedSecondary = array_map('intval', $stored['performed_secondary'] ?? []);
            @endphp

            @foreach($tasks as $category => $items)
                <tr class="category-row">
                    <td colspan="4">{{ $category }}</td>
                </tr>
                @foreach($items as $task)
                    @if($category === 'HARDWARE' && $task === 'Clean the CD/DVD -ROM Drive')
                        @php $globalIndex = 19; @endphp {{-- Fixes step jump requested in sequence --}}
                    @endif
                <tr>
                    <td style="text-align: center;">{{ $globalIndex }}</td>
                    @php
                        $savedTaskName = $doneTasks[$taskIndex] ?? $task;
                    @endphp
                        <td>{{ $savedTaskName }}</td>
                        <td style="text-align:center; font-family: DejaVu Sans, sans-serif;">@if(in_array($taskIndex, $performedPrimary, true))&#9745;@else&#9744;@endif</td>
                        <td style="text-align:center; font-family: DejaVu Sans, sans-serif;">@if(in_array($taskIndex, $performedSecondary, true))&#9745;@else&#9744;@endif</td>
                </tr>
                @php $globalIndex++; $taskIndex++; @endphp
                @endforeach
            @endforeach
            
            <tr>
                <td colspan="4" style="padding: 10px; font-size: 9.5px;">
                    <strong>Remarks:</strong> {{ $stored['remarks'] ?? 'None' }}
                </td>
            </tr>
        </tbody>
    </table>

    <table class="footer-table">
        <tr>
            <td style="width: 50%;">
                <strong>Performed by:</strong>
                <div class="sig-container">
                    <div class="sig-line"></div>
                    <span style="font-weight:bold; text-transform:uppercase;">{{ $maintenance->assignees->pluck('name')->implode(', ') }}</span><br>
                    <span class="sig-subtitle">Signature over printed name, ICTO Staff/in-charge</span>
                </div>
            </td>
            <td style="width: 50%; border: 1px solid #000;">
                <strong>USER ACKNOWLEDGEMENT</strong>
                <p style="font-size: 8.5px; margin: 5px 0 20px 0;">I, the undersigned, hereby acknowledge that the ICT Office has rendered &amp; completed a service to my satisfaction.</p>
                <div style="font-size: 8px;">Signature: ____________________ Date: ____________________</div>
            </td>
        </tr>
        <tr>
            <td style="width: 50%; border: none;">
                <strong>Confirmed by:</strong>
                <div class="sig-container" style="margin-top: 18px; width: 90%;">
                    <div class="sig-line" style="width: 100%;"></div>
                    <span class="sig-subtitle">Signature over printed name, ICTO Supervisor</span>
                </div>
            </td>
            <td style="width: 50%; border: none;"></td>
        </tr>
    </table>

</body>
</html>