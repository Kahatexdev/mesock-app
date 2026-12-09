<?php

namespace App\Controllers\Cuti;

use App\Controllers\BaseController;
use App\Models\PushSubscriptionModel;

class PushController extends BaseController
{
    public function subscribe()
    {
        $userId = (int) auth()->id();

        if ($userId < 1) {
            return $this->response->setStatusCode(401)->setJSON([
                'ok'       => false,
                'message'  => 'Sesi tidak valid.',
                'csrfHash' => csrf_hash(),
            ]);
        }

        $body = $this->request->getJSON(true);
        if (! is_array($body)) {
            $body = $this->request->getPost();
        }

        $keys = is_array($body['keys'] ?? null) ? $body['keys'] : [];

        try {
            (new PushSubscriptionModel())->upsertForUser($userId, [
                'endpoint'         => (string) ($body['endpoint'] ?? ''),
                'public_key'       => (string) ($keys['p256dh'] ?? ''),
                'auth_token'       => (string) ($keys['auth'] ?? ''),
                'content_encoding' => (string) ($body['contentEncoding'] ?? 'aes128gcm'),
                'user_agent'       => (string) $this->request->getUserAgent()->getAgentString(),
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'       => false,
                'message'  => $e->getMessage(),
                'csrfHash' => csrf_hash(),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Simpan push subscription gagal: ' . $e->getMessage());

            return $this->response->setStatusCode(500)->setJSON([
                'ok'       => false,
                'message'  => 'Gagal menyimpan langganan notifikasi.',
                'csrfHash' => csrf_hash(),
            ]);
        }

        return $this->response->setJSON([
            'ok'       => true,
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function unsubscribe()
    {
        $userId = (int) auth()->id();

        if ($userId < 1) {
            return $this->response->setStatusCode(401)->setJSON([
                'ok'       => false,
                'message'  => 'Sesi tidak valid.',
                'csrfHash' => csrf_hash(),
            ]);
        }

        $body = $this->request->getJSON(true);
        if (! is_array($body)) {
            $body = $this->request->getPost();
        }

        $endpoint = trim((string) ($body['endpoint'] ?? ''));

        if ($endpoint !== '') {
            (new PushSubscriptionModel())->deleteForUserByEndpoint($userId, $endpoint);
        }

        return $this->response->setJSON([
            'ok'       => true,
            'csrfHash' => csrf_hash(),
        ]);
    }
}
