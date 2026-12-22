<?php

namespace App\Commands;

use App\Services\HospitalStoreLegacyImportService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class ImportLegacyHospitalStore extends BaseCommand
{
    protected $group       = 'HospitalStore';
    protected $name        = 'store:import-legacy';
    protected $description = 'Import Legacy Hospital Store Masters & Current Running Stock as Opening Stock into hsm_* tables.';
    protected $usage       = 'store:import-legacy [--host=...] [--port=3306] [--user=...] [--pass=...] [--db=...] [--dry-run] [--skip-expired]';
    protected $options     = [
        '--host'         => 'Optional remote source MySQL host (defaults to current CI4 DB).',
        '--port'         => 'Optional source MySQL port (default 3306).',
        '--user'         => 'Optional source MySQL username (or set SRC_DB_USER env var).',
        '--pass'         => 'Optional source MySQL password (or set SRC_DB_PASS env var).',
        '--db'           => 'Optional source MySQL database name.',
        '--dry-run'      => 'Preview counts without writing any rows.',
        '--skip-expired' => 'Skip expired batches instead of importing them as blocked/expired.',
    ];

    public function run(array $params)
    {
        $dryRun         = CLI::getOption('dry-run') !== null;
        $includeExpired = CLI::getOption('skip-expired') === null;
        $srcHost        = CLI::getOption('host') ?: getenv('SRC_DB_HOST') ?: '';
        $srcPort        = (int) (CLI::getOption('port') ?: getenv('SRC_DB_PORT') ?: 3306);
        $srcUser        = CLI::getOption('user') ?: getenv('SRC_DB_USER') ?: '';
        $srcPass        = CLI::getOption('pass') ?: getenv('SRC_DB_PASS') ?: '';
        $srcDb          = CLI::getOption('db') ?: getenv('SRC_DB_NAME') ?: '';

        $targetDb = \Config\Database::connect();
        $closeSrc = false;

        if ($srcHost !== '') {
            CLI::write("Connecting to remote source DB {$srcHost}:{$srcPort}/{$srcDb}...", 'cyan');
            $srcConn = @new \mysqli($srcHost, $srcUser, $srcPass, $srcDb, $srcPort);
            if ($srcConn->connect_error) {
                CLI::error('Source DB connection failed: ' . $srcConn->connect_error);
                return EXIT_ERROR;
            }
            $srcConn->set_charset('utf8mb4');
            $closeSrc = true;
        } else {
            CLI::write('Using local CI4 database as legacy source...', 'cyan');
            $targetDb->initialize();
            $srcConn = $targetDb->connID;
            if (! ($srcConn instanceof \mysqli)) {
                CLI::error('Current CI4 database connection is not MySQLi.');
                return EXIT_ERROR;
            }
        }

        $service = new HospitalStoreLegacyImportService($targetDb);
        $info = $service->inspectSource($srcConn);

        CLI::write(sprintf(
            'Source Overview: Suppliers=%d, Master Items=%d, Live Batches=%d (Valid=%d, Expired=%d), Units=%.2f, Approx Value=₹%.2f',
            $info['suppliers'],
            $info['items'],
            $info['live_batches'],
            $info['valid_batches'],
            $info['expired_batches'],
            $info['total_units'],
            $info['approx_value']
        ), 'yellow');

        $stats = $service->importFromMysqli($srcConn, [
            'dry_run'         => $dryRun,
            'include_expired' => $includeExpired,
            'user_id'         => 0,
        ]);

        if ($closeSrc) {
            $srcConn->close();
        }

        CLI::write(($dryRun ? '[DRY-RUN] ' : '[IMPORT COMPLETE] ') . json_encode($stats, JSON_PRETTY_PRINT), 'green');
        return EXIT_SUCCESS;
    }
}
