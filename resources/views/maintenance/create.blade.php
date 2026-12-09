@extends('layouts.app')

@section('content')
<style>
    /* Document Form Styling */
    .doc-wrapper { min-height: 100vh; background-color: #f8fafc; padding: 2rem 1rem; }
    .doc-container { max-width: 850px; margin: 0 auto; background: #fff; padding: 40px; font-family: Arial, sans-serif; font-size: 11px; line-height: 1.4; color: #000; }
    
    .doc-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
    .doc-table th, .doc-table td { border: 1px solid #000; padding: 5px; }
    
    .header-table td { vertical-align: middle; }
    .logo { width: 75px; height: auto; display: inline-block; margin: 0 3px; vertical-align: middle; }
    
    .info-box { border: 1px solid #000; padding: 10px; margin-bottom: 15px; }
    .reference-info { width: 100%; border-collapse: collapse; margin: 4px 0 10px 0; }
    .reference-info td { border: none; padding: 2px 3px 2px 0; vertical-align: bottom; }
    .reference-info .doc-input { height: 16px; padding: 0 3px; border-bottom: 1px solid #000; }
    .reference-info select.doc-input { height: 18px; border: none; border-bottom: 1px solid #000; }
    .checklist-exact { table-layout: fixed; margin-bottom: 8px; }
    .checklist-exact th, .checklist-exact td { padding: 2px 4px; height: 18px; }
    .checklist-exact tbody td { font-size: 10.5px; }
    .checklist-exact .task-name { border: none; height: 16px; padding: 0; }
    .checklist-exact .category-row td { background: transparent; height: 19px; }
    .task-check { display: flex; justify-content: center; align-items: center; position: relative; min-height: 14px; cursor: pointer; }
    .task-check input { position: absolute; width: 14px; height: 14px; margin: 0; opacity: 0; }
    .task-check-box { display: inline-block; width: 12px; height: 12px; border: 1px solid #000; line-height: 11px; text-align: center; font-size: 11px; }
    .task-check input:checked + .task-check-box::after { content: '✓'; }
    .task-check input:focus + .task-check-box { outline: 1px solid #2563eb; }
    
    /* Input field styling to mimic form blanks */
    .doc-input { border: none; border-bottom: 1px solid #000; width: 100%; outline: none; font-size: 11px; font-family: inherit; background: transparent; padding: 2px; }
    .doc-input:focus { border-bottom: 2px solid #2563eb; background-color: #f0f9ff; }
    .doc-select { border: 1px solid #ccc; width: 100%; font-size: 11px; padding: 4px; outline: none; }
    .doc-select:focus { border-color: #2563eb; }
    
    /* Print Media Overrides */
    @media print {
        .doc-wrapper { background-color: transparent; padding: 0; }
        .doc-container { box-shadow: none; max-width: 100%; padding: 0; margin: 0; }
        .no-print { display: none !important; }
        .doc-input { border-bottom: 1px solid #000 !important; background-color: transparent !important; }
    }
</style>

<div class="doc-wrapper">
    <form action="{{ route('maintenance.store') }}" method="POST">
        @csrf
        
        {{-- Floating Action Bar (Hidden on Print) --}}
        <div class="no-print max-w-4xl mx-auto mb-6 flex justify-between items-center bg-white p-4 rounded-lg shadow-sm border border-slate-200">
            <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                New Maintenance Schedule
            </h2>
            <div class="space-x-3 flex">
                <a href="{{ route('maintenance.index') }}" class="px-5 py-2 text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-md transition-colors">Cancel</a>
                <button type="submit" class="px-5 py-2 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-md shadow transition-colors">Save Document</button>
            </div>
        </div>

        <div class="doc-container">
            {{-- Header Layout --}}
            <table class="doc-table header-table">
                <tr>
                    <td rowspan="4" style="width: 22%; text-align: center; white-space: nowrap;">
                        @if(file_exists(public_path('image/school-logo.jpg')))
                            <img src="{{ asset('image/school-logo.jpg') }}" class="logo" alt="KSU Logo">
                        @endif
                        @if(file_exists(public_path('image/Bagong-Pilipinas.png')))
                            <img src="{{ asset('image/Bagong-Pilipinas.png') }}" class="logo" alt="Bagong Pilipinas Logo">
                        @endif
                    </td>
                    <td rowspan="4" style="width: 43%; text-align: center; vertical-align: middle; padding: 8px;">
                        <div style="font-size: 14px; font-weight: bold;">Kalinga State University</div>
                        <div style="font-size: 10px; font-weight: bold; text-transform: uppercase; margin: 8px 0;">INFORMATION AND COMMUNICATIONS<br>TECHNOLOGY OFFICE</div>
                        <div style="font-size: 11px;">Preventive Maintenance Form</div>
                    </td>
                    <td style="width: 17%; font-size: 9px;">Doc. Ref No.:</td>
                    <td style="width: 18%; font-size: 9px; text-align: center;">KSU-ICTO-QF-05</td>
                </tr>
                <tr>
                    <td style="font-size: 9px;">Effectivity Date:</td>
                    <td style="font-size: 9px; text-align: center;">March 24, 2026</td>
                </tr>
                <tr>
                    <td style="font-size: 9px;">Revision No.:</td>
                    <td style="font-size: 9px; text-align: center;">3.0</td>
                </tr>
                <tr>
                    <td style="font-size: 9px;">Page No.:</td>
                    <td style="font-size: 9px; text-align: center;">1</td>
                </tr>
            </table>

            {{-- Document Info Inputs --}}
            <div>
                <table class="reference-info">
                    <tr>
                        <td style="width: 17%;"><strong>Name of Office/College:</strong></td>
                        <td style="width: 38%;"><input type="text" name="office_college" class="doc-input" required></td>
                        <td style="width: 10%;"><strong>Frequency:</strong></td>
                        <td style="width: 35%;">
                            <select name="frequency" class="doc-input" style="text-transform: uppercase;">
                                <option value="daily">Daily</option>
                                <option value="weekly">Weekly</option>
                                <option value="monthly">Monthly</option>
                                <option value="quarterly">Quarterly</option>
                                <option value="semi-annual" selected>SEMI-ANNUAL</option>
                                <option value="yearly">Yearly</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Name of ICT in charge:</strong></td>
                        <td>
                            <select name="assigned_to[]" multiple size="1" class="doc-select" style="border: none; border-bottom: 1px solid #000; height: 18px;" required>
                                @foreach($staff as $user)
                                    <option value="{{ $user->id }}" {{ in_array($user->id, (array) old('assigned_to', [])) ? 'selected' : '' }}>{{ $user->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td><strong>Devices/Brand and Model:</strong></td>
                        <td>
                            <div style="display: flex; gap: 8px;">
                                <input type="text" name="title" placeholder="Brand / Title" class="doc-input" style="width: 50%;" required>
                                <input type="text" name="device_model" placeholder="Model No." class="doc-input" style="width: 50%;">
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Property No.:</strong></td>
                        <td><input type="text" name="property_number" class="doc-input"></td>
                        <td><strong>Serial No.:</strong></td>
                        <td><input type="text" name="serial_number" class="doc-input"></td>
                    </tr>
                </table>
                <input type="hidden" name="last_run_date" value="{{ date('Y-m-d') }}">
            </div>

            {{-- Checklist Table Layout --}}
            <table class="doc-table checklist-exact">
                <thead>
                    <tr style="background: #f2f2f2; text-align: center;">
                        <th rowspan="2" style="width: 8%;">No.</th>
                            <th rowspan="2" style="width: 58%;">
                            Preventive Maintenance Task<br>
                            <span style="font-size: 8.5px; font-weight: normal; text-transform: none;">Tasks to be performed by ICT In-charge</span>
                        </th>
                            <th colspan="2" style="width: 30%;">Date and Year of Maintenance</th>
                    </tr>
                        <tr style="background: #f2f2f2; text-align: center;">
                            <th style="width: 17%;">
                                <input type="text" name="maintenance_date_primary" value="{{ old('maintenance_date_primary') }}" maxlength="10" aria-label="Primary maintenance date" style="width:100%; border:0; background:transparent; text-align:center; font:inherit; outline:none;">
                                <span style="font-size: 8.5px; font-weight: normal;">(mm/dd/yyyy)</span>
                            </th>
                            <th style="width: 17%;">
                                <input type="text" name="maintenance_date_secondary" value="{{ old('maintenance_date_secondary') }}" maxlength="10" aria-label="Secondary maintenance date" style="width:100%; border:0; background:transparent; text-align:center; font:inherit; outline:none;">
                                <span style="font-size: 8.5px; font-weight: normal;">(mm/dd/yyyy)</span>
                            </th>
                        </tr>
                </thead>
                <tbody>
                    @php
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
                    @endphp

                    @foreach($tasks as $category => $items)
                        <tr class="category-row">
                            <td colspan="4" style="padding: 4px 6px;">
                                <strong>{{ $category }}</strong>
                            </td>
                        </tr>
                        @foreach($items as $task)
                            @if($category === 'HARDWARE' && $task === 'Clean the CD/DVD -ROM Drive')
                                @php $globalIndex = 19; @endphp
                            @endif
                            <tr>
                                <td style="text-align: center;">{{ $globalIndex }}</td>
                                <td>
                                    <input type="text" name="checklist[]" value="{{ $task }}" class="doc-input task-name" aria-label="Preventive maintenance task {{ $globalIndex }}">
                                </td>
                                <td>
                                    <label class="task-check">
                                        <input type="checkbox" name="performed_primary[]" value="{{ $taskIndex }}" class="check-{{ \Illuminate\Support\Str::slug($category) }}" {{ in_array((string) $taskIndex, (array) old('performed_primary', []), true) ? 'checked' : '' }} aria-label="Mark {{ $task }} performed in the first maintenance period">
                                        <span class="task-check-box"></span>
                                    </label>
                                </td>
                                <td>
                                    <label class="task-check">
                                        <input type="checkbox" name="performed_secondary[]" value="{{ $taskIndex }}" class="check-{{ \Illuminate\Support\Str::slug($category) }}" {{ in_array((string) $taskIndex, (array) old('performed_secondary', []), true) ? 'checked' : '' }} aria-label="Mark {{ $task }} performed in the second maintenance period">
                                        <span class="task-check-box"></span>
                                    </label>
                                </td>
                            </tr>
                            @php $globalIndex++; $taskIndex++; @endphp
                        @endforeach
                    @endforeach
                    
                    <tr>
                        <td colspan="4" style="padding: 10px;">
                            <strong>Remarks:</strong>
                            <textarea name="remarks" rows="2" class="doc-input" style="border: none; border-bottom: 1px dotted #000; resize: none; margin-top: 5px;" placeholder="Enter any findings or issues here..."></textarea>
                        </td>
                    </tr>
                </tbody>
            </table>

            {{-- Footer Signatures --}}
            <table style="width: 100%; margin-top: 25px; border-collapse: collapse; border: none;">
                <tr>
                    <td style="width: 50%; vertical-align: top; padding-right: 20px; border: none;">
                        <strong>Performed by:</strong>
                        <div style="margin-top: 18px; text-align: center;">
                            <div style="border-top: 1px solid #000; width: 100%; margin: 0 auto 3px;"></div>
                            <div id="performed-by-names" aria-live="polite" style="min-height: 14px; font-weight: bold; text-transform: uppercase;"></div>
                            <span style="font-size: 9.5px;">Signature over printed name, ICTO Staff/in-charge</span>
                        </div>
                    </td>
                    <td style="width: 50%; vertical-align: top; border: 1px solid #000; padding: 10px;">
                        <strong>USER ACKNOWLEDGEMENT</strong>
                        <p style="font-size: 9px; margin: 5px 0 20px 0;">I, the undersigned, hereby acknowledge that the ICT Office has rendered &amp; completed a service to my satisfaction.</p>
                        <div style="font-size: 9px;">Signature: ____________________ Date: ____________________</div>
                    </td>
                </tr>
                <tr>
                    <td colspan="2" style="padding-top: 10px; border: none;">
                        <strong>Confirmed by:</strong>
                        <div style="margin-top: 18px; width: 45%;">
                            <div style="border-top: 1px solid #000; width: 100%; margin-bottom: 3px;"></div>
                            <span style="font-size: 9.5px; display: block; text-align: center;">Signature over printed name, ICTO Supervisor</span>
                        </div>
                    </td>
                </tr>
            </table>
        </div>
    </form>
</div>

<script>
    function toggleCat(catClass) {
        const boxes = document.querySelectorAll('.check-' + catClass);
        const allSet = Array.from(boxes).every(b => b.checked);
        boxes.forEach(b => b.checked = !allSet);
    }

    const personnelSelect = document.querySelector('select[name="assigned_to[]"]');
    const performedByNames = document.getElementById('performed-by-names');

    function updatePerformedByNames() {
        performedByNames.textContent = Array.from(personnelSelect.selectedOptions, option => option.textContent.trim()).join(', ');
    }

    personnelSelect.addEventListener('change', updatePerformedByNames);
    updatePerformedByNames();

</script>
@endsection