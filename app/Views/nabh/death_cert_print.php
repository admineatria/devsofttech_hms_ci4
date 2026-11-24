<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>WHO / RGI MCCD <?= esc((string) ($record['form_type'] ?? 'Form 4')) ?> &mdash; <?= esc((string) ($record['certificate_no'] ?? '')) ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #111; margin: 14mm; }
        h2 { margin: 0 0 3px 0; text-align: center; text-transform: uppercase; }
        .sub { text-align: center; font-size: 11px; color: #333; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #333; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #f2f2f2; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="text-align:right;margin-bottom:10px;">
        <button onclick="window.print()">Print WHO / RGI MCCD Certificate</button>
    </div>
    <h2><?= esc((string) ($hospital_name ?? 'Hospital')) ?></h2>
    <div class="sub"><strong>MEDICAL CERTIFICATION OF CAUSE OF DEATH (<?= esc((string) ($record['form_type'] ?? 'Form 4')) ?>)</strong><br>WHO International Form / Office of the Registrar General of India &mdash; NABH IMS.3e</div>

    <table>
        <tr>
            <th style="width:22%;">Certificate No.</th><td style="width:28%;"><strong><?= esc((string) ($record['certificate_no'] ?? '')) ?></strong></td>
            <th style="width:22%;">Date &amp; Time of Death</th><td style="width:28%;"><strong><?= esc((string) ($record['death_datetime'] ?? '')) ?></strong></td>
        </tr>
        <tr>
            <th>Name of Deceased</th><td><strong><?= esc((string) ($record['patient_name'] ?? '')) ?></strong></td>
            <th>UHID</th><td><?= esc((string) ($record['uhid'] ?? '—')) ?></td>
        </tr>
        <tr>
            <th>Manner of Death</th><td><?= esc((string) ($record['manner_of_death'] ?? 'Natural')) ?></td>
            <th>Pregnancy Related?</th><td><?= (int) ($record['is_pregnancy_related'] ?? 0) === 1 ? 'Yes' : 'No / Not Applicable' ?></td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th style="width:72%;">CAUSE OF DEATH (Part I &mdash; Disease or Condition Directly Leading to Death)</th>
                <th style="width:28%;">Approx. Interval Between Onset &amp; Death</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>(a) Immediate Cause:</strong> <?= esc((string) ($record['immediate_cause'] ?? '')) ?></td>
                <td><?= esc((string) ($record['immediate_interval'] ?? '—')) ?></td>
            </tr>
            <tr>
                <td><strong>(b) Antecedent Cause (due to):</strong> <?= esc((string) ($record['antecedent_cause'] ?? '—')) ?></td>
                <td><?= esc((string) ($record['antecedent_interval'] ?? '—')) ?></td>
            </tr>
            <tr>
                <td><strong>(c) Underlying Cause (due to):</strong> <?= esc((string) ($record['underlying_cause'] ?? '')) ?></td>
                <td><?= esc((string) ($record['underlying_interval'] ?? '—')) ?></td>
            </tr>
            <tr>
                <td colspan="2"><strong>Part II &mdash; Other Significant Conditions Contributing to Death (but not related to the disease causing it):</strong><br><?= nl2br(esc((string) ($record['other_conditions'] ?? 'None'))) ?></td>
            </tr>
        </tbody>
    </table>

    <table>
        <tr>
            <th style="width:50%;">Certifying Medical Practitioner</th>
            <th style="width:50%;">Signature &amp; Official Hospital Seal</th>
        </tr>
        <tr>
            <td style="height:56px;">
                <strong>Name:</strong> <?= esc((string) ($record['certifying_doctor'] ?? '')) ?><br>
                <strong>Medical Reg. No.:</strong> <?= esc((string) ($record['doctor_reg_no'] ?? '—')) ?><br>
                <strong>Date:</strong> <?= date('Y-m-d') ?>
            </td>
            <td style="height:56px;"></td>
        </tr>
    </table>
</body>
</html>
