<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Inter-Hospital Transfer Summary &mdash; <?= esc((string) ($record['transfer_code'] ?? '')) ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12.5px; color: #111; margin: 16mm; }
        h2 { margin: 0 0 4px 0; text-align: center; text-transform: uppercase; }
        .sub { text-align: center; font-size: 11px; color: #444; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #333; padding: 7px 9px; text-align: left; vertical-align: top; }
        th { background: #f3f3f3; width: 24%; }
        .box { border: 1px solid #333; min-height: 65px; padding: 8px; margin-bottom: 12px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="text-align:right;margin-bottom:10px;">
        <button onclick="window.print()">Print Transfer Summary</button>
    </div>
    <h2><?= esc((string) ($hospital_name ?? 'Hospital')) ?></h2>
    <div class="sub">INTER-HOSPITAL PATIENT TRANSFER SUMMARY &mdash; NABH IMS.3c</div>

    <table>
        <tr>
            <th>Transfer Code</th><td><strong><?= esc((string) ($record['transfer_code'] ?? '')) ?></strong></td>
            <th>Transfer Date &amp; Time</th><td><?= esc((string) ($record['transfer_datetime'] ?? '')) ?></td>
        </tr>
        <tr>
            <th>Patient Name</th><td><strong><?= esc((string) ($record['patient_name'] ?? '')) ?></strong></td>
            <th>UHID</th><td><?= esc((string) ($record['uhid'] ?? '—')) ?></td>
        </tr>
        <tr>
            <th>Receiving Hospital</th><td><strong><?= esc((string) ($record['receiving_hospital'] ?? '')) ?></strong></td>
            <th>Patient Request Transfer?</th><td><?= (int) ($record['is_patient_request'] ?? 0) === 1 ? 'YES (Requested by Patient/Family)' : 'NO (Clinical Referral)' ?></td>
        </tr>
        <tr>
            <th>Pre-Transfer Vitals</th><td colspan="3"><?= esc((string) ($record['vitals_summary'] ?? '—')) ?></td>
        </tr>
    </table>

    <strong>Reason for Transfer:</strong>
    <div class="box"><?= nl2br(esc((string) ($record['reason_for_transfer'] ?? ''))) ?></div>

    <strong>Pre-Transfer Clinical Condition:</strong>
    <div class="box"><?= nl2br(esc((string) ($record['clinical_condition'] ?? ''))) ?></div>

    <strong>Treatment / Stabilization Provided Prior to Transfer:</strong>
    <div class="box"><?= nl2br(esc((string) ($record['treatment_given'] ?? 'As per enclosed clinical chart'))) ?></div>

    <table>
        <tr>
            <th style="width:50%;">Transferring Clinician (Name, Signature &amp; Stamp)</th>
            <th style="width:50%;">Patient / Attendant Acknowledgement</th>
        </tr>
        <tr>
            <td style="height:54px;"><strong><?= esc((string) ($record['transferring_doctor'] ?? '')) ?></strong></td>
            <td style="height:54px;"></td>
        </tr>
    </table>
</body>
</html>
