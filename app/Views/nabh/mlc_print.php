<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>MLC Report &amp; Police Intimation &mdash; <?= esc((string) ($record['mlc_no'] ?? '')) ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12.5px; color: #111; margin: 16mm; }
        h2 { margin: 0 0 4px 0; text-align: center; text-transform: uppercase; }
        .sub { text-align: center; font-size: 11px; color: #444; margin-bottom: 14px; }
        .banner { border: 2px solid #b00; color: #b00; font-weight: bold; text-align: center; padding: 6px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #333; padding: 7px 9px; text-align: left; vertical-align: top; }
        th { background: #f3f3f3; width: 22%; }
        .box { border: 1px solid #333; min-height: 90px; padding: 8px; margin-bottom: 14px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="text-align:right;margin-bottom:10px;">
        <button onclick="window.print()">Print MLC &amp; Police Intimation</button>
    </div>
    <h2><?= esc((string) ($hospital_name ?? 'Hospital')) ?></h2>
    <div class="sub">MEDICO-LEGAL CASE (MLC) RECORD &amp; POLICE INTIMATION &mdash; NABH IMS.2b / IMS.4d</div>
    <div class="banner">MEDICO-LEGAL RECORD &mdash; LEGAL HOLD (DO NOT DESTROY WITHOUT COURT / COMPETENT AUTHORITY ORDER)</div>

    <table>
        <tr>
            <th>MLC Number</th><td><strong><?= esc((string) ($record['mlc_no'] ?? '')) ?></strong></td>
            <th>UHID</th><td><?= esc((string) ($record['uhid'] ?? '—')) ?></td>
        </tr>
        <tr>
            <th>Patient Name</th><td><strong><?= esc((string) ($record['patient_name'] ?? '')) ?></strong></td>
            <th>Encounter Type</th><td><?= esc((string) ($record['encounter_type'] ?? 'ER')) ?></td>
        </tr>
        <tr>
            <th>Incident Date &amp; Time</th><td><?= esc((string) ($record['incident_datetime'] ?? '—')) ?></td>
            <th>Brought By</th><td><?= esc((string) ($record['brought_by'] ?? '—')) ?></td>
        </tr>
        <tr>
            <th>Police Station</th><td><strong><?= esc((string) ($record['police_station'] ?? '—')) ?></strong></td>
            <th>FIR / DD No.</th><td><?= esc((string) ($record['fir_dd_no'] ?? '—')) ?></td>
        </tr>
        <tr>
            <th>Police Intimation Sent</th><td><?= (int) ($record['police_intimation_sent'] ?? 0) === 1 ? 'YES (' . esc((string) ($record['police_intimation_at'] ?? '')) . ')' : 'PENDING' ?></td>
            <th>Attending Doctor</th><td><?= esc((string) ($record['attending_doctor'] ?? '—')) ?></td>
        </tr>
    </table>

    <strong>Clinical &amp; Injury Summary:</strong>
    <div class="box"><?= nl2br(esc((string) ($record['injury_summary'] ?? 'Not specified'))) ?></div>

    <table>
        <tr>
            <th style="width:50%;">Examining Medical Officer Signature, Name &amp; Stamp</th>
            <th style="width:50%;">Police Officer Receipt (Name, Belt No., Date &amp; Time)</th>
        </tr>
        <tr>
            <td style="height:58px;"></td>
            <td style="height:58px;"></td>
        </tr>
    </table>
</body>
</html>
