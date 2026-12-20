<?php

use yii\db\Migration;

class m261220_210000_dashboard_history extends Migration
{
    public function up()
    {
        $this->addColumn('{{%request}}', 'approved_at', $this->dateTime()->null());
        // Antes desta migração só se conhece a data de criação.
        $this->createTable('{{%dashboard_change}}', [
            'id' => $this->bigPrimaryKey(),
            'recorded_at' => $this->integer()->notNull(),
            'metric' => $this->string(24)->notNull(),
            'delta' => $this->integer()->notNull(),
        ]);
        $this->createIndex('idx_dashboard_time', '{{%dashboard_change}}', 'recorded_at');
        $this->insert('{{%dashboard_change}}', ['recorded_at' => time(), 'metric' => 'start', 'delta' => 0]);
    }

    public function down()
    {
        $this->dropTable('{{%dashboard_change}}');
        $this->dropColumn('{{%request}}', 'approved_at');
    }
}
