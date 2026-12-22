<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPreferredBatchToIndentItems extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('hsm_indent_items')) {
            return;
        }
        $cols = array_map(static fn($f) => $f->name, $this->db->getFieldData('hsm_indent_items'));
        if (! in_array('preferred_batch_id', $cols, true)) {
            $this->forge->addColumn('hsm_indent_items', [
                'preferred_batch_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'item_id'],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('hsm_indent_items')) {
            $cols = array_map(static fn($f) => $f->name, $this->db->getFieldData('hsm_indent_items'));
            if (in_array('preferred_batch_id', $cols, true)) {
                $this->forge->dropColumn('hsm_indent_items', 'preferred_batch_id');
            }
        }
    }
}
