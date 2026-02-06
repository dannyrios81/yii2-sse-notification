<?php

namespace iguazoft\sse\models;

use yii\db\ActiveRecord;

/**
 * This is the model class for table "push_subscription".
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $endpoint
 * @property string|null $keys_p256dh
 * @property string|null $keys_auth
 * @property string|null $browser_device
 * @property string $created_at
 */
class PushSubscription extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%push_subscription}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['user_id'], 'integer'],
            [['endpoint'], 'required'],
            [['endpoint', 'keys_p256dh', 'keys_auth'], 'string'],
            [['browser_device'], 'string', 'max' => 255],
            [['created_at'], 'safe'],
        ];
    }
}
