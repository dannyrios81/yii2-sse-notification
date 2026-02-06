<?php

use yii\db\Migration;

class m260205_154500_create_push_subscription_table extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%push_subscription}}', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->null(),
            'endpoint' => $this->text()->notNull(),
            'keys_p256dh' => $this->text()->null(),
            'keys_auth' => $this->text()->null(),
            'browser_device' => $this->string()->null(),
            'created_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
        ]);

        $this->createIndex(
            'idx-push_subscription-user_id',
            '{{%push_subscription}}',
            'user_id'
        );

        // Ensure endpoint is unique per user or global? 
        // Endpoints are unique per subscription instance.
        // We can't index text fully in some DBs without length, but endpoint can be long.
        // For now, index on user_id is crucial for retrieval.
    }

    public function safeDown()
    {
        $this->dropTable('{{%push_subscription}}');
    }
}
