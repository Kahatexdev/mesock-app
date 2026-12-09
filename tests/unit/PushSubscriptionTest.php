<?php

use App\Models\PushSubscriptionModel;
use CodeIgniter\Database\Forge;
use CodeIgniter\Test\CIUnitTestCase;

final class PushSubscriptionTest extends CIUnitTestCase
{
    private Forge $forge;

    protected function setUp(): void
    {
        parent::setUp();

        $db          = db_connect();
        $this->forge = \Config\Database::forge($db);

        $this->forge->addField([
            'id'               => ['type' => 'INTEGER', 'auto_increment' => true],
            'user_id'          => ['type' => 'INTEGER'],
            'endpoint'         => ['type' => 'TEXT'],
            'endpoint_hash'    => ['type' => 'VARCHAR', 'constraint' => 64],
            'public_key'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'auth_token'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'content_encoding' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'aes128gcm'],
            'user_agent'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('endpoint_hash', 'uq_push_subscriptions_endpoint');
        $this->forge->createTable('push_subscriptions', true);
    }

    protected function tearDown(): void
    {
        $this->forge->dropTable('push_subscriptions', true);

        parent::tearDown();
    }

    public function testUpsertForUserValidatesAndReassignsEndpoint(): void
    {
        $model    = new PushSubscriptionModel();
        $endpoint = 'https://fcm.googleapis.com/fcm/send/abc123';

        $id1 = $model->upsertForUser(10, [
            'endpoint'         => $endpoint,
            'public_key'       => 'p256dh-key-1',
            'auth_token'       => 'auth-token-1',
            'content_encoding' => 'aes128gcm',
        ]);

        $this->assertGreaterThan(0, $id1);
        $this->assertCount(1, $model->forUsers([10]));

        // Perangkat sama dipakai user lain -> pindah kepemilikan tanpa duplikat baris.
        $id2 = $model->upsertForUser(20, [
            'endpoint'         => $endpoint,
            'public_key'       => 'p256dh-key-2',
            'auth_token'       => 'auth-token-2',
            'content_encoding' => 'aes128gcm',
        ]);

        $this->assertSame($id1, $id2);
        $this->assertCount(0, $model->forUsers([10]));
        $this->assertCount(1, $model->forUsers([20]));

        // User lain tidak bisa menghapus subscription milik user 20.
        $this->assertFalse($model->deleteForUserByEndpoint(10, $endpoint));
        $this->assertCount(1, $model->forUsers([20]));

        // Pemilik bisa menghapus, dan deleteByEndpoints membersihkan endpoint expired.
        $this->assertTrue($model->deleteForUserByEndpoint(20, $endpoint));
        $this->assertCount(0, $model->forUsers([20]));
    }

    public function testRejectsInsecureHttpEndpoint(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new PushSubscriptionModel())->upsertForUser(10, [
            'endpoint'   => 'http://insecure.example.com/push',
            'public_key' => 'key',
            'auth_token' => 'auth',
        ]);
    }
}
