<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddStatusToOpdAiScribeTrials extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('opd_ai_scribe_trials')) {
            return;
        }

        $fields = $this->db->getFieldNames('opd_ai_scribe_trials');
        $add = [];

        if (! in_array('status', $fields, true)) {
            $add['status'] = [
                'type'       => 'VARCHAR',
                'constraint' => 24,
                'default'    => 'saved',
                'after'      => 'mode',
            ];
        }
        if (! in_array('source_screen', $fields, true)) {
            $add['source_screen'] = [
                'type'       => 'VARCHAR',
                'constraint' => 32,
                'default'    => 'beta_page',
                'after'      => 'status',
            ];
        }

        if (! empty($add)) {
            $this->forge->addColumn('opd_ai_scribe_trials', $add);
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('opd_ai_scribe_trials')) {
            return;
        }

        $fields = $this->db->getFieldNames('opd_ai_scribe_trials');
        foreach (['status', 'source_screen'] as $col) {
            if (in_array($col, $fields, true)) {
                $this->forge->dropColumn('opd_ai_scribe_trials', $col);
            }
        }
    }
}
