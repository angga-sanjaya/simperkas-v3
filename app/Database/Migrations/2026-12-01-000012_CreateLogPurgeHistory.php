<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateLogPurgeHistory extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'purged_by'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'rows_deleted' => ['type' => 'INT', 'unsigned' => true],
            'cutoff_date' => ['type' => 'DATE'],
            'created_at'  => ['type' => 'DATETIME', 'default' => new RawSql('CURRENT_TIMESTAMP')],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('purged_by', 'users', 'id', '', 'SET NULL', 'fk_purge_user');
        $this->forge->createTable('log_purge_history');
    }

    public function down()
    {
        $this->forge->dropTable('log_purge_history');
    }
}
