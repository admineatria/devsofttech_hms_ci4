<?php
/**
 * Unified Hospital Branded PDF Letterhead & 3-Column Info Strip for all /Storestock PDFs.
 * Matches exact compact executive layout:
 *   Row 1 (Above navy line): [Logo + Hospital Name/Addr]   |   [Document Title + Subtitle]
 *   Row 2 (Below navy line): [Info Col 1] | [Info Col 2] | [Doc Meta (No, Date, Status) Right-Aligned]
 */
$accent  = $accentColor ?? '#012970';
$hosp    = $hospital ?? [];
$hName   = $hosp['name'] ?? 'Hospital';
$hAddr   = $hosp['address'] ?? '';
$hPhone  = $hosp['phone'] ?? '';
$hEmail  = $hosp['email'] ?? '';
$hGst    = $hosp['gst'] ?? '';
$logoSrc = $hosp['logo_data_uri'] ?? '';
$cols    = $infoCols ?? [];
?>
<style>
    body {
        font-family: dejavusans, sans-serif;
        font-size: 8.5pt;
        color: #1e293b;
        margin: 0;
        padding: 0;
        line-height: 1.35;
    }
    .pdf-banner {
        width: 100%;
        border-collapse: collapse;
        border-bottom: 2px solid <?= $accent ?>;
        margin-bottom: 8px;
    }
    .pdf-banner td {
        vertical-align: top;
        border: none;
        padding: 0 0 7px 0;
    }
    .hosp-name {
        font-size: 13pt;
        font-weight: bold;
        color: #012970;
        line-height: 1.15;
    }
    .hosp-sub {
        font-size: 7.7pt;
        color: #475569;
        line-height: 1.38;
        margin-top: 2px;
    }
    .doc-title {
        font-size: 10.5pt;
        font-weight: bold;
        color: <?= $accent ?>;
        letter-spacing: 0.2px;
        line-height: 1.25;
    }
    .doc-subtitle {
        font-size: 7.6pt;
        color: #64748b;
        margin-top: 2px;
    }
    .doc-meta-line {
        font-size: 8pt;
        color: #1e293b;
        line-height: 1.42;
    }
    .pill {
        display: inline-block;
        padding: 1.5px 6px;
        font-size: 7pt;
        font-weight: bold;
        background: #eef2ff;
        color: #1e3a8a;
        border: 1px solid #c7d2fe;
    }
    .pill-green { background: #dcfce7; color: #166534; border-color: #86efac; }
    .pill-red   { background: #fee2e2; color: #991b1b; border-color: #fca5a5; }
    .pill-amber { background: #fef3c7; color: #92400e; border-color: #fcd34d; }
    .info-card {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 9px;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
    }
    .info-card td {
        padding: 5.5px 8px;
        font-size: 8.2pt;
        border: 1px solid #cbd5e1;
        vertical-align: top;
    }
    .info-lbl {
        font-size: 6.9pt;
        text-transform: uppercase;
        color: #64748b;
        font-weight: bold;
        letter-spacing: 0.3px;
    }
    .info-val {
        font-size: 8.8pt;
        color: #0f172a;
        font-weight: bold;
        margin-top: 1.5px;
    }
    .section-title {
        font-size: 8.8pt;
        font-weight: bold;
        color: #012970;
        background: #f1f5fb;
        border-left: 3px solid <?= $accent ?>;
        padding: 4px 8px;
        margin: 9px 0 5px 0;
    }
    table.data-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 2px;
    }
    table.data-table th {
        background: #eef3fb;
        color: #012970;
        font-size: 8pt;
        font-weight: bold;
        padding: 6px 7px;
        text-align: left;
        border: 1px solid #cbd5e1;
        border-bottom: 1.5px solid <?= $accent ?>;
    }
    table.data-table td {
        font-size: 8.3pt;
        padding: 5.5px 7px;
        border: 1px solid #cbd5e1;
        vertical-align: top;
    }
    table.data-table tbody tr:nth-child(even) {
        background: #fafcff;
    }
    table.data-table tfoot th,
    table.data-table tfoot td {
        background: #f1f5fb;
        color: #012970;
        font-weight: bold;
        font-size: 8.5pt;
        padding: 6px 7px;
        border: 1px solid #cbd5e1;
        border-top: 1.5px solid <?= $accent ?>;
    }
    .right { text-align: right; }
    .center { text-align: center; }
    .muted { color: #64748b; font-size: 7.4pt; }
    .remarks-box {
        margin-top: 8px;
        padding: 6px 9px;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-left: 3px solid #64748b;
        font-size: 8.2pt;
    }
    .sig-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 36px;
    }
    .sig-table td {
        border: none;
        text-align: center;
        vertical-align: bottom;
        padding: 0 14px;
        font-size: 8pt;
        color: #334155;
    }
    .sig-line {
        width: 82%;
        margin: 0 auto;
        border-top: 1px solid #475569;
        padding-top: 4px;
        font-weight: bold;
        color: #0f172a;
    }
</style>

<!-- Compact Top Letterhead (Logo + Hospital on Left, Document Title + Subtitle on Right) -->
<table class="pdf-banner">
    <tr>
        <?php if ($logoSrc !== ''): ?>
            <td style="width:62px; padding-right:9px;">
                <img src="<?= $logoSrc ?>" style="width:54px; height:auto; max-height:48px;">
            </td>
        <?php endif; ?>
        <td style="width:<?= $logoSrc !== '' ? '48%' : '56%' ?>;">
            <div class="hosp-name"><?= esc($hName) ?></div>
            <div class="hosp-sub">
                <?php if ($hAddr !== ''): ?><?= esc($hAddr) ?><br><?php endif; ?>
                <?php
                $contactBits = [];
                if ($hPhone !== '') $contactBits[] = 'Ph: ' . $hPhone;
                if ($hEmail !== '') $contactBits[] = 'Email: ' . $hEmail;
                if ($hGst !== '')   $contactBits[] = 'GSTIN: ' . $hGst;
                if ($contactBits !== []) echo esc(implode(' | ', $contactBits));
                ?>
            </div>
        </td>
        <td style="width:44%; text-align:right; vertical-align:top;">
            <div class="doc-title"><?= esc($docTitle ?? 'HOSPITAL STORE DOCUMENT') ?></div>
            <?php if (! empty($docSubTitle)): ?>
                <div class="doc-subtitle"><?= esc($docSubTitle) ?></div>
            <?php endif; ?>
        </td>
    </tr>
</table>

<!-- Unified Info & Document Metadata Strip (Below the Navy Line) -->
<?php if ($cols !== [] || ! empty($docMeta) || ! empty($docBadge)): ?>
<table class="info-card">
    <tr>
        <?php foreach ($cols as $col): ?>
            <td style="width:<?= esc($col['width'] ?? '34%') ?>;">
                <?php if (! empty($col['label'])): ?>
                    <div class="info-lbl"><?= esc($col['label']) ?></div>
                <?php endif; ?>
                <?php if (! empty($col['value'])): ?>
                    <div class="info-val"><?= esc($col['value']) ?></div>
                <?php endif; ?>
                <?php if (! empty($col['sub_html'])): ?>
                    <div class="muted" style="margin-top:1px;"><?= $col['sub_html'] ?></div>
                <?php elseif (! empty($col['sub'])): ?>
                    <div class="muted" style="margin-top:1px;"><?= esc($col['sub']) ?></div>
                <?php endif; ?>
            </td>
        <?php endforeach; ?>
        <td style="width:<?= $cols === [] ? '100%' : (count($cols) === 1 ? '44%' : '32%') ?>; text-align:right;">
            <?php foreach (($docMeta ?? []) as $m): ?>
                <div class="doc-meta-line">
                    <strong><?= esc($m['label']) ?>:</strong> <?= esc($m['value']) ?>
                </div>
            <?php endforeach; ?>
            <?php if (! empty($docBadge)): ?>
                <div style="margin-top:3px;"><span class="pill <?= esc($docBadgeClass ?? '') ?>"><?= esc($docBadge) ?></span></div>
            <?php endif; ?>
        </td>
    </tr>
</table>
<?php endif; ?>
