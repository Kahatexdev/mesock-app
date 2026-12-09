<?php

namespace App\Libraries;

use App\Models\AreaChecklistConfigModel;
use App\Models\AuditEntryResultModel;
use App\Models\AuditMachineEntryModel;
use App\Models\AuditSessionModel;

class AuditSessionService
{
    private const ALLOWED_STATUSES = ['RUNNING', 'CO', 'STOP'];
    private const ALLOWED_NEEDLES  = ['120', '144', '168'];
    private const ALLOWED_TYPES    = ['PLAIN', 'TERRY'];

    /**
     * Ambil daftar kolom parameter untuk suatu sesi.
     * Sesi SUBMITTED membaca snapshot beku; selain itu mengambil konfigurasi area aktif.
     *
     * @param array<string, mixed> $session
     * @return list<array<string, mixed>>
     */
    public static function resolveColumnsForSession(array $session): array
    {
        if (($session['status'] ?? '') === 'SUBMITTED' && ! empty($session['checklist_snapshot'])) {
            $decoded = json_decode((string) $session['checklist_snapshot'], true);
            if (is_array($decoded)) {
                return array_values(array_map([self::class, 'normalizeColumn'], $decoded));
            }
        }

        $areaCode = trim((string) ($session['area_code'] ?? ''));
        if ($areaCode === '') {
            return [];
        }

        $rows = (new AreaChecklistConfigModel())->getActiveItemsForArea($areaCode);

        return array_values(array_map([self::class, 'normalizeColumn'], $rows));
    }

    /**
     * Validasi dan simpan entri mesin beserta hasil checklist dalam satu transaksi DB.
     *
     * @param array<string, mixed> $input
     */
    public static function saveMachineEntry(int $sessionId, array $input, int $userId, ?int $entryId = null): int
    {
        $sessionModel = new AuditSessionModel();
        $entryModel   = new AuditMachineEntryModel();
        $resultModel  = new AuditEntryResultModel();

        $session = self::requireEditableSession($sessionModel, $sessionId);

        if ($entryId !== null) {
            $existingEntry = $entryModel->where('id', $entryId)
                ->where('session_id', $sessionId)
                ->first();

            if ($existingEntry === null) {
                throw new \DomainException('Entri mesin tidak ditemukan pada sesi ini.');
            }
        }

        $machineData = self::validateMachineInput($input);

        $dupBuilder = $entryModel->where('session_id', $sessionId)
            ->where('machine_no', $machineData['machine_no'])
            ->where('needle', $machineData['needle'])
            ->where('machine_type', $machineData['machine_type']);

        if ($entryId !== null) {
            $dupBuilder->where('id !=', $entryId);
        }

        if ($dupBuilder->first() !== null) {
            throw new \DomainException("Mesin {$machineData['machine_no']} dengan spesifikasi tersebut sudah tercatat di sesi ini.");
        }

        $columns    = self::resolveColumnsForSession($session);
        $rawResults = is_array($input['results'] ?? null) ? $input['results'] : [];
        $resultRows = self::buildValidatedResultRows($columns, $rawResults, $machineData['machine_status']);

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $entryPayload = [
                'session_id'     => $sessionId,
                'machine_no'     => $machineData['machine_no'],
                'machine_status' => $machineData['machine_status'],
                'needle'         => $machineData['needle'],
                'machine_type'   => $machineData['machine_type'],
                'keterangan'     => $machineData['keterangan'],
            ];

            if ($entryId === null) {
                $entryPayload['created_by_user_id'] = $userId;
                $savedEntryId = (int) $entryModel->insert($entryPayload, true);
            } else {
                $entryModel->update($entryId, $entryPayload);
                $savedEntryId = $entryId;
                $resultModel->where('entry_id', $savedEntryId)->delete();
            }

            if ($resultRows !== []) {
                $batch = [];
                foreach ($resultRows as $row) {
                    $batch[] = [
                        'entry_id'          => $savedEntryId,
                        'checklist_item_id' => $row['checklist_item_id'],
                        'status_value'      => $row['status_value'],
                        'value_text'        => $row['value_text'],
                    ];
                }
                $resultModel->insertBatch($batch);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan entri mesin ke database.');
            }

            $db->transCommit();

            return $savedEntryId;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Hapus entri mesin pada sesi DRAFT.
     */
    public static function deleteMachineEntry(int $sessionId, int $entryId): void
    {
        $sessionModel = new AuditSessionModel();
        $entryModel   = new AuditMachineEntryModel();
        $resultModel  = new AuditEntryResultModel();

        self::requireEditableSession($sessionModel, $sessionId);

        $existing = $entryModel->where('id', $entryId)
            ->where('session_id', $sessionId)
            ->first();

        if ($existing === null) {
            throw new \DomainException('Entri mesin tidak ditemukan pada sesi ini.');
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $resultModel->where('entry_id', $entryId)->delete();
            $entryModel->delete($entryId);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal menghapus entri mesin.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Perbarui catatan sesi ketika sesi masih berstatus DRAFT.
     */
    public static function updateSessionNotes(int $sessionId, string $notes): void
    {
        $sessionModel = new AuditSessionModel();
        self::requireEditableSession($sessionModel, $sessionId);

        $sessionModel->update($sessionId, [
            'notes' => trim($notes),
        ]);
    }

    /**
     * Submit sesi: bekukan kolom aktif ke checklist_snapshot JSON dan kunci sesi menjadi SUBMITTED.
     */
    public static function submitSession(int $sessionId, ?int $userId = null): void
    {
        $sessionModel = new AuditSessionModel();
        $session      = self::requireEditableSession(
            $sessionModel,
            $sessionId,
            'Sesi audit sudah berstatus SUBMITTED.'
        );

        $columns      = self::resolveColumnsForSession($session);
        $snapshotJson = json_encode($columns, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $updateData = [
                'status'             => 'SUBMITTED',
                'checklist_snapshot' => $snapshotJson,
                'submitted_at'       => date('Y-m-d H:i:s'),
            ];

            if (empty($session['auditor_user_id']) && $userId !== null) {
                $updateData['auditor_user_id'] = $userId;
            }

            $sessionModel->update($sessionId, $updateData);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal melakukan submit sesi audit.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Buka kembali sesi SUBMITTED menjadi DRAFT dan hapus snapshot kolom.
     */
    public static function reopenToDraft(int $sessionId): void
    {
        $sessionModel = new AuditSessionModel();
        $session      = $sessionModel->find($sessionId);

        if ($session === null) {
            throw new \DomainException('Sesi audit tidak ditemukan.');
        }

        $sessionModel->update($sessionId, [
            'status'             => 'DRAFT',
            'submitted_at'       => null,
            'checklist_snapshot' => null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function requireEditableSession(
        AuditSessionModel $sessionModel,
        int $sessionId,
        string $lockedMessage = 'Sesi audit sudah di-submit dan terkunci. Buka kembali ke DRAFT untuk mengubah data.'
    ): array {
        $session = $sessionModel->find($sessionId);
        if ($session === null) {
            throw new \DomainException('Sesi audit tidak ditemukan.');
        }

        if (($session['status'] ?? '') !== 'DRAFT') {
            throw new \DomainException($lockedMessage);
        }

        return $session;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function normalizeColumn(array $row): array
    {
        return [
            'checklist_item_id' => (int) ($row['checklist_item_id'] ?? 0),
            'code'              => (string) ($row['code'] ?? ''),
            'category'          => (string) ($row['category'] ?? ''),
            'label'             => (string) ($row['label'] ?? ''),
            'input_type'        => (string) ($row['input_type'] ?? 'CHECK'),
            'is_required'       => (int) ($row['is_required'] ?? 0),
            'sort_order'        => (int) ($row['sort_order'] ?? 0),
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{machine_no: string, machine_status: string, needle: string, machine_type: string, keterangan: ?string}
     */
    private static function validateMachineInput(array $input): array
    {
        $machineNo = trim((string) ($input['machine_no'] ?? ''));
        if ($machineNo === '') {
            throw new \DomainException('Nomor mesin wajib diisi.');
        }
        if (mb_strlen($machineNo) > 30) {
            throw new \DomainException('Nomor mesin maksimal 30 karakter.');
        }

        $machineStatus = strtoupper(trim((string) ($input['machine_status'] ?? '')));
        if (! in_array($machineStatus, self::ALLOWED_STATUSES, true)) {
            throw new \DomainException('Status mesin harus RUNNING, CO, atau STOP.');
        }

        $needle      = trim((string) ($input['needle'] ?? ''));
        $machineType = strtoupper(trim((string) ($input['machine_type'] ?? '')));

        if ($machineStatus === 'RUNNING') {
            if (! in_array($needle, self::ALLOWED_NEEDLES, true)) {
                throw new \DomainException('Jarum wajib dipilih (120, 144, atau 168) untuk mesin RUNNING.');
            }
            if (! in_array($machineType, self::ALLOWED_TYPES, true)) {
                throw new \DomainException('Jenis mesin wajib dipilih (PLAIN atau TERRY) untuk mesin RUNNING.');
            }
        } else {
            if ($needle !== '' && ! in_array($needle, self::ALLOWED_NEEDLES, true)) {
                throw new \DomainException('Nilai jarum harus 120, 144, atau 168.');
            }
            if ($machineType !== '' && ! in_array($machineType, self::ALLOWED_TYPES, true)) {
                throw new \DomainException('Jenis mesin harus PLAIN atau TERRY.');
            }
        }

        $keterangan = trim((string) ($input['keterangan'] ?? ''));

        return [
            'machine_no'     => $machineNo,
            'machine_status' => $machineStatus,
            'needle'         => $needle,
            'machine_type'   => $machineType,
            'keterangan'     => $keterangan !== '' ? $keterangan : null,
        ];
    }

    /**
     * @param list<array<string, mixed>> $columns
     * @param array<int|string, mixed> $rawResults
     * @return list<array{checklist_item_id: int, status_value: ?int, value_text: ?string}>
     */
    private static function buildValidatedResultRows(array $columns, array $rawResults, string $machineStatus): array
    {
        $rows            = [];
        $requireMandatory = $machineStatus === 'RUNNING';

        foreach ($columns as $col) {
            $itemId     = (int) $col['checklist_item_id'];
            $label      = (string) $col['label'];
            $inputType  = strtoupper((string) $col['input_type']);
            $isRequired = (int) $col['is_required'] === 1;
            $rawVal     = $rawResults[$itemId] ?? null;

            if ($inputType === 'TEXT') {
                if ($rawVal !== null && ! is_string($rawVal) && ! is_int($rawVal) && ! is_float($rawVal)) {
                    throw new \DomainException("Nilai teks untuk {$label} tidak valid.");
                }

                $text = trim((string) ($rawVal ?? ''));
                if (mb_strlen($text) > 100) {
                    throw new \DomainException("Nilai {$label} maksimal 100 karakter.");
                }

                if ($text === '') {
                    if ($requireMandatory && $isRequired) {
                        throw new \DomainException("Parameter {$label} wajib diisi untuk mesin RUNNING.");
                    }
                    continue;
                }

                $rows[] = [
                    'checklist_item_id' => $itemId,
                    'status_value'      => null,
                    'value_text'        => $text,
                ];
                continue;
            }

            // Input type CHECK
            $statusVal = self::parseCheckValue($rawVal, $label);
            if ($statusVal === null) {
                if ($requireMandatory && $isRequired) {
                    throw new \DomainException("Parameter {$label} wajib diisi untuk mesin RUNNING.");
                }
                continue;
            }

            $rows[] = [
                'checklist_item_id' => $itemId,
                'status_value'      => $statusVal,
                'value_text'        => null,
            ];
        }

        return $rows;
    }

    private static function parseCheckValue(mixed $rawVal, string $label): ?int
    {
        if ($rawVal === null) {
            return null;
        }

        if (is_int($rawVal)) {
            if ($rawVal === 0 || $rawVal === 1) {
                return $rawVal;
            }
            throw new \DomainException("Nilai checklist untuk {$label} harus 0 atau 1.");
        }

        if (is_string($rawVal)) {
            $trimmed = trim($rawVal);
            if ($trimmed === '') {
                return null;
            }
            if ($trimmed === '0' || $trimmed === '1') {
                return (int) $trimmed;
            }
            throw new \DomainException("Nilai checklist untuk {$label} harus 0 atau 1.");
        }

        throw new \DomainException("Nilai checklist untuk {$label} tidak valid.");
    }
}
