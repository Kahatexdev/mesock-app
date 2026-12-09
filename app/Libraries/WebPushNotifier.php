<?php

namespace App\Libraries;

use App\Models\PushSubscriptionModel;
use GuzzleHttp\Client;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class WebPushNotifier
{
    /**
     * Kirim Web Push ke semua perangkat terdaftar milik user penerima.
     *
     * @param list<int|string> $userIds
     * @param array{title: string, body: string, url?: string, tag?: string} $payload
     */
    public function sendToUsers(array $userIds, array $payload): void
    {
        $cuti       = config('Cuti');
        $publicKey  = trim((string) ($cuti->vapidPublicKey ?? ''));
        $privateKey = trim((string) ($cuti->vapidPrivateKey ?? ''));
        $subject    = trim((string) ($cuti->vapidSubject ?? 'https://cuti.ruangrp.site'));

        if ($publicKey === '' || $privateKey === '' || ! db_connect()->tableExists('push_subscriptions')) {
            return;
        }

        $subscriptions = (new PushSubscriptionModel())->forUsers($userIds);

        if ($subscriptions === []) {
            return;
        }

        $client = new Client([
            'timeout'         => 5,
            'connect_timeout' => 3,
        ]);

        $webPush = new WebPush([
            'VAPID' => [
                'subject'    => $subject !== '' ? $subject : 'https://cuti.ruangrp.site',
                'publicKey'  => $publicKey,
                'privateKey' => $privateKey,
            ],
        ], [], $client);

        $jsonPayload = json_encode([
            'title' => (string) ($payload['title'] ?? 'ME Socks Cuti'),
            'body'  => (string) ($payload['body'] ?? ''),
            'url'   => (string) ($payload['url'] ?? site_url('cuti/notifikasi')),
            'tag'   => (string) ($payload['tag'] ?? 'cuti-notif'),
        ], JSON_UNESCAPED_UNICODE);

        foreach ($subscriptions as $row) {
            try {
                $subscription = Subscription::create([
                    'endpoint'        => (string) $row['endpoint'],
                    'publicKey'       => (string) $row['public_key'],
                    'authToken'       => (string) $row['auth_token'],
                    'contentEncoding' => (string) ($row['content_encoding'] ?: 'aes128gcm'),
                ]);

                $webPush->queueNotification($subscription, $jsonPayload ?: null);
            } catch (\Throwable $e) {
                log_message('warning', 'WebPush queue dilewati: ' . $e->getMessage());
            }
        }

        $expiredEndpoints = [];

        foreach ($webPush->flush() as $report) {
            if ($report->isSuccess()) {
                continue;
            }

            if ($report->isSubscriptionExpired()) {
                $expiredEndpoints[] = $report->getEndpoint();
            } else {
                log_message('warning', 'WebPush gagal dikirim: ' . $report->getReason());
            }
        }

        if ($expiredEndpoints !== []) {
            (new PushSubscriptionModel())->deleteByEndpoints($expiredEndpoints);
        }
    }
}
