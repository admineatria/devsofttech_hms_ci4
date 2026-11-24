<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>HIS Downtime Form &mdash; <?= esc(strtoupper((string) ($form_type ?? 'OPD'))) ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #111; margin: 16mm; }
        h2 { margin: 0 0 4px 0; text-align: center; }
        .sub { text-align: center; font-size: 11px; color: #555; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #333; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #f0f0f0; }
        .box { border: 1px solid #333; min-height: 75px; padding: 6px; margin-bottom: 10px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="text-align:right;margin-bottom:10px;">
        <button onclick="window.print()">Print Downtime Form</button>
    </div>
    <h2><?= esc((string) ($hospital_name ?? 'Hospital')) ?> &mdash; HIS DOWNTIME <?= esc(strtoupper((string) ($form_type ?? 'OPD'))) ?> CLINICAL SHEET</h2>
    <div class="sub">NABH IMS.1b Downtime Continuity Form &mdash; Back-enter into HMIS immediately upon restoration, preserving original date &amp; time.</div>

    <table>
        <tr>
            <th style="width:20%;">Patient Name</th><td style="width:30%;"></td>
            <th style="width:20%;">UHID / Temp ID</th><td style="width:30%;"></td>
        </tr>
        <tr>
            <th>Age / Gender</th><td></td>
            <th>Original Event Date &amp; Time</th><td>____/____/20____ &nbsp; ____:____ AM/PM</td>
        </tr>
        <tr>
            <th>Consulting Doctor</th><td></td>
            <th>MLC Status</th><td>[ ] No &nbsp;&nbsp; [ ] Yes (MLC No: ________)</td>
        </tr>
    </table>

    <strong>Vitals &amp; Allergies:</strong>
    <div class="box" style="min-height:42px;">BP: _______ &nbsp; Pulse: _______ &nbsp; SpO2: _______ &nbsp; Temp: _______ &nbsp; Drug Allergy: ______________________</div>

    <strong>Chief Complaints &amp; Clinical Findings:</strong>
    <div class="box"></div>

    <strong>Diagnosis (Provisional / Final):</strong>
    <div class="box" style="min-height:45px;"></div>

    <strong>Treatment / Medicines / Orders (No Error-Prone Abbreviations):</strong>
    <div class="box" style="min-height:130px;"></div>

    <table>
        <tr>
            <th style="width:50%;">Treating Clinician Name, Emp Code &amp; Signature</th>
            <th style="width:50%;">HMIS Back-Entry Verification (User, Date &amp; Time)</th>
        </tr>
        <tr>
            <td style="height:45px;"></td>
            <td style="height:45px;"></td>
        </tr>
    </table>
</body>
</html>
