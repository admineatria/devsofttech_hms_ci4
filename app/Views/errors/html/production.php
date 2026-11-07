<!doctype html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="robots" content="noindex">

    <title><?= lang('Errors.whoops') ?></title>

    <style>
        <?= preg_replace('#[\r\n\t ]+#', ' ', file_get_contents(__DIR__ . DIRECTORY_SEPARATOR . 'debug.css')) ?>
    </style>
</head>
<body>

    <div class="container text-center">

        <h1 class="headline"><?= lang('Errors.whoops') ?></h1>

        <p class="lead"><?= lang('Errors.weHitASnag') ?></p>

        <?php if (! empty($message) || ! empty($file)) : ?>
            <details open style="margin:24px auto;max-width:920px;text-align:left;background:#fff;border:1px solid #e2e8f0;border-radius:8px;padding:16px;font-family:monospace;font-size:13px;color:#1e293b;box-shadow:0 1px 3px rgba(0,0,0,0.08);">
                <summary style="cursor:pointer;font-weight:bold;color:#dc2626;font-size:14px;">
                    Error Details: <?= htmlspecialchars((string) ($type ?? 'Error'), ENT_QUOTES, 'UTF-8') ?>
                </summary>
                <div style="margin-top:10px;line-height:1.6;word-break:break-word;">
                    <div><strong>Message:</strong> <?= htmlspecialchars((string) ($message ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                    <div><strong>File:</strong> <?= htmlspecialchars((string) ($file ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                    <div><strong>Line:</strong> <?= (int) ($line ?? 0) ?></div>
                    <?php if (! empty($trace) && is_array($trace)) : ?>
                        <div style="margin-top:10px;"><strong>Trace:</strong></div>
                        <pre style="background:#f8fafc;border:1px solid #cbd5e1;padding:10px;border-radius:6px;overflow-x:auto;font-size:12px;margin-top:4px;"><?php
                        foreach (array_slice($trace, 0, 12) as $idx => $frame) {
                            $fFile = (string) ($frame['file'] ?? '[internal]');
                            $fLine = (int) ($frame['line'] ?? 0);
                            $fClass = (string) ($frame['class'] ?? '');
                            $fType = (string) ($frame['type'] ?? '');
                            $fFunc = (string) ($frame['function'] ?? '');
                            echo '#' . $idx . ' ' . htmlspecialchars($fFile . ($fLine ? ':' . $fLine : '') . ' — ' . $fClass . $fType . $fFunc . '()', ENT_QUOTES, 'UTF-8') . "\n";
                        }
                        ?></pre>
                    <?php endif; ?>
                </div>
            </details>
        <?php endif; ?>

    </div>

</body>

</html>
