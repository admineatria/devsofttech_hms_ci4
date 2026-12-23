<?php

namespace App\Commands;

use App\Libraries\BridgeNotifyService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class NotifyFlush extends BaseCommand
{
    protected $group = 'Bridge';
    protected $name = 'notify:flush';
    protected $description = 'Deliver queued offline-first mobile notifications from hmis_notify_outbox to Bridge.';
    protected $usage = 'notify:flush [--limit 50]';
    protected $arguments = [];
    protected $options = [
        '--limit' => 'Maximum queued notifications to process per run (default: 50).',
    ];

    public function run(array $params)
    {
        $limit = (int) (CLI::getOption('limit') ?? 50);
        if ($limit <= 0) {
            $limit = 50;
        }

        $service = new BridgeNotifyService();
        $summary = $service->processOutbox($limit);

        CLI::write('Notification Outbox Flush', 'yellow');
        CLI::write('Processed: ' . (int) ($summary['processed'] ?? 0));
        CLI::write('Sent: ' . (int) ($summary['sent'] ?? 0), 'green');
        CLI::write('Deferred: ' . (int) ($summary['deferred'] ?? 0), ((int) ($summary['deferred'] ?? 0) > 0 ? 'yellow' : 'green'));
        CLI::write('Failed: ' . (int) ($summary['failed'] ?? 0), ((int) ($summary['failed'] ?? 0) > 0 ? 'red' : 'green'));
        CLI::write('Pruned (>7d): ' . (int) ($summary['pruned'] ?? 0));
        CLI::write('Message: ' . (string) ($summary['message'] ?? ''));
    }
}
