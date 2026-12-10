<?php

namespace App\Controllers\AuditMc;

use App\Controllers\BaseController;
use App\Libraries\AuditExcelExporter;
use App\Libraries\AuditSessionService;
use App\Libraries\AuditSummaryExporter;
use App\Libraries\CurrentEmployee;
use App\Models\AreaChecklistConfigModel;
use App\Models\AuditEntryResultModel;
use App\Models\AuditMachineAttachmentModel;
use App\Models\AuditMachineEntryModel;
use App\Models\AuditSessionModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\ResponseInterface;

class AuditController extends BaseController
{
    public function index(): string
    {
        $employee       = (new CurrentEmployee())->get();
        $areas          = (new AreaChecklistConfigModel())->getConfiguredAreas();
        $recentSessions = (new AuditSessionModel())->getFilteredSessions([], 10);

        return view('pwa/audit_mc/index', [
            'title'          => 'Audit Checklist MC',
            'employee'       => $employee,
            'areas'          => $areas,
            'recentSessions' => $recentSessions,
            'today'          => date('Y-m-d'),
        ]);
    }

    public function openSession(): ResponseInterface
    {
        $areaCode  = trim((string) ($this->request->getPost('area_code') ?? ''));
        $auditDate = trim((string) ($this->request->getPost('audit_date') ?? ''));

        $configuredCodes = array_column((new AreaChecklistConfigModel())->getConfiguredAreas(), 'code');
        if ($areaCode === '' || ! in_array($areaCode, $configuredCodes, true)) {
            return redirect()->back()->withInput()->with('error', 'Area audit tidak valid atau belum memiliki konfigurasi checklist aktif.');
        }

        if (! $this->isValidDate($auditDate)) {
            return redirect()->back()->withInput()->with('error', 'Tanggal audit tidak valid.');
        }

        $rawRunningTotal = trim((string) ($this->request->getPost('running_machine_total') ?? '0'));
        if ($rawRunningTotal === '') {
            $rawRunningTotal = '0';
        }
        if (preg_match('/^\d+$/', $rawRunningTotal) !== 1) {
            return redirect()->back()->withInput()->with('error', 'Jumlah MC Jalan harus berupa angka bulat >= 0.');
        }

        $employee    = (new CurrentEmployee())->get();
        $userId      = auth()->id() !== null ? (int) auth()->id() : null;
        $auditorName = $this->resolveAuditorName($employee);

        $session = (new AuditSessionModel())->findOrCreateDraft(
            $areaCode,
            $auditDate,
            $userId,
            $auditorName,
            (int) $rawRunningTotal
        );

        return redirect()->to('/audit-mc/sesi/' . (int) $session['id']);
    }

    public function session(int $id): string
    {
        $session          = $this->requireSession($id);
        $columns          = AuditSessionService::resolveColumnsForSession($session);
        $entries          = (new AuditMachineEntryModel())->getOrderedForSession($id);
        $results          = (new AuditEntryResultModel())->getMapForSession($id);
        $attachmentsMap   = db_connect()->tableExists('audit_machine_attachments')
            ? (new AuditMachineAttachmentModel())->getGroupedForSession($id)
            : [];

        $stats = $this->summarizeSessionEntries($entries, $results, $columns);

        return view('pwa/audit_mc/session', [
            'title'              => 'Sesi ' . $session['area_code'],
            'employee'           => (new CurrentEmployee())->get(),
            'session'            => $session,
            'columns'            => $columns,
            'entries'            => $entries,
            'resultMap'          => $results,
            'attachmentsByEntry' => $attachmentsMap,
            'stats'              => $stats['summary'],
            'entryDetails'       => $stats['perEntry'],
        ]);
    }

    public function saveNotes(int $id): ResponseInterface
    {
        $this->requireSession($id);
        $notes           = (string) ($this->request->getPost('notes') ?? '');
        $rawRunningTotal = $this->request->getPost('running_machine_total');
        $runningTotal    = null;

        if ($rawRunningTotal !== null) {
            $trimmed = trim((string) $rawRunningTotal);
            $trimmed = $trimmed === '' ? '0' : $trimmed;
            if (preg_match('/^\d+$/', $trimmed) !== 1) {
                return redirect()->back()->withInput()->with('error', 'Jumlah MC Jalan harus berupa angka bulat >= 0.');
            }
            $runningTotal = (int) $trimmed;
        }

        try {
            AuditSessionService::updateSessionNotes($id, $notes, $runningTotal);
        } catch (\DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to('/audit-mc/sesi/' . $id)->with('success', 'Informasi dan catatan sesi berhasil disimpan.');
    }

    public function submit(int $id): ResponseInterface
    {
        $this->requireSession($id);
        $userId = auth()->id() !== null ? (int) auth()->id() : null;

        try {
            AuditSessionService::submitSession($id, $userId);
        } catch (\DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to('/audit-mc/sesi/' . $id)->with('success', 'Audit sesi berhasil di-submit dan dikunci.');
    }

    public function machineForm(int $sessionId, ?int $entryId = null): string|ResponseInterface
    {
        $session = $this->requireSession($sessionId);

        if (($session['status'] ?? '') !== 'DRAFT') {
            return redirect()->to('/audit-mc/sesi/' . $sessionId)
                ->with('error', 'Sesi audit sudah di-submit dan terkunci. Buka kembali ke DRAFT untuk mengubah data.');
        }

        $entry        = null;
        $entryResults = [];
        $attachments  = [];

        if ($entryId !== null) {
            $entry = (new AuditMachineEntryModel())
                ->where('id', $entryId)
                ->where('session_id', $sessionId)
                ->first();

            if ($entry === null) {
                throw PageNotFoundException::forPageNotFound();
            }

            $resultMap    = (new AuditEntryResultModel())->getMapForSession($sessionId);
            $entryResults = $resultMap[$entryId] ?? [];
            $attachments  = db_connect()->tableExists('audit_machine_attachments')
                ? (new AuditMachineAttachmentModel())->getForEntry($entryId)
                : [];
        }

        $columns = AuditSessionService::resolveColumnsForSession($session);

        return view('pwa/audit_mc/machine_form', [
            'title'          => $entry !== null ? 'Edit Mesin ' . $entry['machine_no'] : 'Input Mesin Baru',
            'employee'       => (new CurrentEmployee())->get(),
            'session'        => $session,
            'entry'          => $entry,
            'entryResults'   => $entryResults,
            'attachments'    => $attachments,
            'columns'        => $columns,
            'categoryGroups' => $this->groupColumnsByCategory($columns),
        ]);
    }

    public function saveMachine(int $sessionId): ResponseInterface
    {
        return $this->persistMachineWithAttachments($sessionId, null);
    }

    public function updateMachine(int $sessionId, int $entryId): ResponseInterface
    {
        return $this->persistMachineWithAttachments($sessionId, $entryId);
    }

    public function attachment(int $attachmentId): ResponseInterface
    {
        $att = (new AuditMachineAttachmentModel())->find($attachmentId);

        if ($att === null || empty($att['file_path'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $base = realpath(WRITEPATH . 'uploads/audit-mc');
        $path = realpath(WRITEPATH . 'uploads/' . ltrim((string) $att['file_path'], '/\\'));

        if ($base === false || $path === false || ! str_starts_with($path, $base . DIRECTORY_SEPARATOR) || ! is_file($path)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', basename((string) ($att['original_name'] ?: 'lampiran')));

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', (string) ($att['mime_type'] ?: 'application/octet-stream'))
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setHeader('Content-Length', (string) filesize($path))
            ->setBody((string) file_get_contents($path));
    }

    public function deleteMachine(int $sessionId, int $entryId): ResponseInterface
    {
        $this->requireSession($sessionId);

        try {
            AuditSessionService::deleteMachineEntry($sessionId, $entryId);
        } catch (\DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to('/audit-mc/sesi/' . $sessionId)
            ->with('success', 'Entri mesin berhasil dihapus.');
    }

    public function history(): string
    {
        $filters = [
            'area_code' => trim((string) ($this->request->getGet('area_code') ?? '')),
            'status'    => strtoupper(trim((string) ($this->request->getGet('status') ?? ''))),
            'date_from' => trim((string) ($this->request->getGet('date_from') ?? '')),
            'date_to'   => trim((string) ($this->request->getGet('date_to') ?? '')),
        ];

        $exportDate = trim((string) ($this->request->getGet('date') ?? ''));
        if (! $this->isValidDate($exportDate)) {
            $exportDate = $this->isValidDate($filters['date_from']) ? $filters['date_from'] : date('Y-m-d');
        }

        return view('pwa/audit_mc/history', [
            'title'       => 'Riwayat Audit MC',
            'employee'    => (new CurrentEmployee())->get(),
            'areas'       => (new AreaChecklistConfigModel())->getConfiguredAreas(),
            'sessions'    => (new AuditSessionModel())->getFilteredSessions($filters, 100),
            'filters'     => $filters,
            'exportDate'  => $exportDate,
            'exportMonth' => date('Y-m'),
        ]);
    }

    public function exportSession(int $id): ResponseInterface
    {
        $session     = $this->requireSession($id);
        $spreadsheet = AuditExcelExporter::buildSpreadsheetForSessions([$session]);
        $binary      = AuditExcelExporter::toBinaryString($spreadsheet);

        $areaSafe = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($session['area_code'] ?? 'AREA')) ?: 'AREA';
        $dateSafe = preg_replace('/[^0-9-]/', '', (string) ($session['audit_date'] ?? date('Y-m-d'))) ?: date('Y-m-d');
        $filename = "Audit Knitting {$areaSafe} {$dateSafe}.xlsx";

        return $this->buildXlsxDownloadResponse($binary, $filename);
    }

    public function exportDate(): ResponseInterface
    {
        $date = trim((string) ($this->request->getGet('date') ?? ''));
        if ($date === '') {
            $date = date('Y-m-d');
        }

        if (! $this->isValidDate($date)) {
            return redirect()->back()->with('error', 'Format tanggal export tidak valid.');
        }

        $sessions = (new AuditSessionModel())
            ->where('audit_date', $date)
            ->where('area_code !=', '')
            ->orderBy('area_code', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        if ($sessions === []) {
            return redirect()->back()->with('error', 'Belum ada sesi audit pada tanggal tersebut.');
        }

        $spreadsheet = AuditExcelExporter::buildSpreadsheetForSessions($sessions);
        $binary      = AuditExcelExporter::toBinaryString($spreadsheet);
        $filename    = "Audit Knitting {$date}.xlsx";

        return $this->buildXlsxDownloadResponse($binary, $filename);
    }

    public function exportSummary(): ResponseInterface
    {
        try {
            $payload = AuditSummaryExporter::generateFromFilters($this->request->getGet());
        } catch (\DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return $this->buildXlsxDownloadResponse($payload['binary'], $payload['filename']);
    }

    /**
     * @return array<string, mixed>
     */
    private function requireSession(int $id): array
    {
        $session = (new AuditSessionModel())->find($id);
        if ($session === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $session;
    }

    /**
     * @param array<string, mixed>|null $employee
     */
    private function resolveAuditorName(?array $employee): string
    {
        $name = trim((string) ($employee['name'] ?? ''));
        if ($name !== '') {
            return $name;
        }

        $username = trim((string) (auth()->user()?->username ?? ''));

        return $username !== '' ? $username : 'Auditor';
    }

    /**
     * @return array{machine_no: string, machine_status: string, needle: string, machine_type: string, machine_brand: string, keterangan: string, results: array<int|string, mixed>}
     */
    private function extractMachineInput(): array
    {
        $results = $this->request->getPost('results');

        return [
            'machine_no'     => (string) ($this->request->getPost('machine_no') ?? ''),
            'machine_status' => (string) ($this->request->getPost('machine_status') ?? ''),
            'needle'         => (string) ($this->request->getPost('needle') ?? ''),
            'machine_type'   => (string) ($this->request->getPost('machine_type') ?? ''),
            'machine_brand'  => (string) ($this->request->getPost('machine_brand') ?? ''),
            'keterangan'     => (string) ($this->request->getPost('keterangan') ?? ''),
            'results'        => is_array($results) ? $results : [],
        ];
    }

    /**
     * @param list<array<string, mixed>> $columns
     * @return list<array{category: string, items: list<array<string, mixed>>}>
     */
    private function groupColumnsByCategory(array $columns): array
    {
        $groups = [];

        foreach ($columns as $col) {
            $category = trim((string) ($col['category'] ?? '')) ?: 'Lainnya';
            $lastIdx  = count($groups) - 1;

            if ($lastIdx >= 0 && $groups[$lastIdx]['category'] === $category) {
                $groups[$lastIdx]['items'][] = $col;
                continue;
            }

            $groups[] = [
                'category' => $category,
                'items'    => [$col],
            ];
        }

        return $groups;
    }

    /**
     * @param list<array<string, mixed>> $entries
     * @param array<int, array<int, array<string, mixed>>> $resultMap
     * @param list<array<string, mixed>> $columns
     * @return array{
     *     summary: array{machine_count: int, running_count: int, co_count: int, stop_count: int, finding_count: int},
     *     perEntry: array<int, array{ok_count: int, finding_labels: list<string>, text_notes: list<string>}>
     * }
     */
    private function summarizeSessionEntries(array $entries, array $resultMap, array $columns): array
    {
        $summary = [
            'machine_count' => count($entries),
            'running_count' => 0,
            'co_count'      => 0,
            'stop_count'    => 0,
            'finding_count' => 0,
        ];

        $columnsById = [];
        foreach ($columns as $col) {
            $columnsById[(int) $col['checklist_item_id']] = $col;
        }

        $perEntry = [];

        foreach ($entries as $entry) {
            $status = strtoupper((string) ($entry['machine_status'] ?? ''));
            if ($status === 'RUNNING') {
                $summary['running_count']++;
            } elseif ($status === 'CO') {
                $summary['co_count']++;
            } elseif ($status === 'STOP') {
                $summary['stop_count']++;
            }

            $entryId       = (int) $entry['id'];
            $entryResults  = $resultMap[$entryId] ?? [];
            $okCount       = 0;
            $findingLabels = [];
            $textNotes     = [];

            foreach ($columnsById as $itemId => $col) {
                $res = $entryResults[$itemId] ?? null;
                if ($res === null) {
                    continue;
                }

                if (strtoupper((string) ($col['input_type'] ?? 'CHECK')) === 'TEXT') {
                    $val = trim((string) ($res['value_text'] ?? ''));
                    if ($val !== '') {
                        $textNotes[] = (string) $col['label'] . ': ' . $val;
                    }
                    continue;
                }

                $statusVal = $res['status_value'] ?? null;
                if ($statusVal === null || $statusVal === '') {
                    continue;
                }

                if ((int) $statusVal === 0) {
                    $summary['finding_count']++;
                    $findingLabels[] = (string) $col['label'];
                } elseif ((int) $statusVal === 1) {
                    $okCount++;
                }
            }

            $perEntry[$entryId] = [
                'ok_count'       => $okCount,
                'finding_labels' => $findingLabels,
                'text_notes'     => $textNotes,
            ];
        }

        return [
            'summary'  => $summary,
            'perEntry' => $perEntry,
        ];
    }

    private function buildXlsxDownloadResponse(string $binary, string $filename): ResponseInterface
    {
        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('Cache-Control', 'max-age=0')
            ->setBody($binary);
    }

    private function persistMachineWithAttachments(int $sessionId, ?int $entryId): ResponseInterface
    {
        $this->requireSession($sessionId);
        $input     = $this->extractMachineInput();
        $userId    = (int) (auth()->id() ?? 0);
        $deleteIds = $entryId !== null ? $this->extractDeleteAttachmentIds() : [];

        try {
            $validFiles = $this->extractAndValidateAttachmentFiles();
            AuditSessionService::validateMachineBeforeUpload($sessionId, $input, count($validFiles), $deleteIds, $entryId, true);
        } catch (\DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        $movedAbsPaths  = [];
        $newAttachments = [];

        try {
            if ($validFiles !== []) {
                $uploadDir = WRITEPATH . 'uploads/audit-mc/' . $sessionId;
                if (! is_dir($uploadDir) && ! mkdir($uploadDir, 0775, true) && ! is_dir($uploadDir)) {
                    throw new \RuntimeException('Folder upload lampiran tidak dapat dibuat.');
                }

                foreach ($validFiles as $file) {
                    $clientName = basename((string) $file->getClientName()) ?: 'lampiran';
                    $mime       = $this->detectUploadedMime($file);
                    $size       = (int) $file->getSize();
                    $randomName = $file->getRandomName();

                    $file->move($uploadDir, $randomName);
                    $absPath = $uploadDir . DIRECTORY_SEPARATOR . $randomName;
                    if (! is_file($absPath)) {
                        throw new \RuntimeException('Lampiran gagal disimpan ke penyimpanan.');
                    }

                    $movedAbsPaths[]  = $absPath;
                    $newAttachments[] = [
                        'file_path'     => 'audit-mc/' . $sessionId . '/' . $randomName,
                        'original_name' => mb_substr($clientName, 0, 255),
                        'mime_type'     => $mime,
                        'file_size'     => $size,
                    ];
                }
            }

            AuditSessionService::saveMachineEntry(
                $sessionId,
                $input,
                $userId,
                $entryId,
                $newAttachments,
                $deleteIds,
                true
            );
        } catch (\Throwable $e) {
            foreach ($movedAbsPaths as $path) {
                if (is_file($path)) {
                    @unlink($path);
                }
            }

            $message = $e instanceof \DomainException
                ? $e->getMessage()
                : 'Gagal menyimpan data mesin atau lampiran. Silakan coba lagi.';

            return redirect()->back()->withInput()->with('error', $message);
        }

        $machineNo = trim($input['machine_no']);

        if ($entryId === null) {
            $after = trim((string) ($this->request->getPost('after') ?? 'session'));
            if ($after === 'next') {
                return redirect()->to('/audit-mc/sesi/' . $sessionId . '/mesin')
                    ->with('success', "Mesin {$machineNo} berhasil disimpan. Silakan input mesin berikutnya.");
            }

            return redirect()->to('/audit-mc/sesi/' . $sessionId)
                ->with('success', "Mesin {$machineNo} berhasil disimpan.");
        }

        return redirect()->to('/audit-mc/sesi/' . $sessionId)
            ->with('success', "Data mesin {$machineNo} berhasil diperbarui.");
    }

    /**
     * @return list<int>
     */
    private function extractDeleteAttachmentIds(): array
    {
        $raw = $this->request->getPost('delete_attachment_ids');
        if (! is_array($raw)) {
            return [];
        }

        $ids = [];
        foreach ($raw as $val) {
            $id = (int) $val;
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return list<UploadedFile>
     */
    private function extractAndValidateAttachmentFiles(): array
    {
        $raw = $this->request->getFileMultiple('attachments');
        if (! is_array($raw)) {
            $all = $this->request->getFiles();
            $sub = $all['attachments'] ?? [];
            $raw = is_array($sub) ? $sub : ($sub instanceof UploadedFile ? [$sub] : []);
        }

        $validFiles = [];
        foreach ($raw as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            if ($file->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            if (! $file->isValid()) {
                throw new \DomainException('Salah satu foto/file gagal diunggah (' . $file->getErrorString() . ').');
            }

            if ((int) $file->getSize() > AuditSessionService::MAX_ATTACHMENT_BYTES) {
                throw new \DomainException('Ukuran setiap foto/file maksimal 5 MB.');
            }

            $mime = $this->detectUploadedMime($file);
            if (! in_array($mime, AuditSessionService::ALLOWED_ATTACHMENT_MIMES, true)) {
                throw new \DomainException('Format lampiran harus JPG, PNG, WEBP, GIF, atau PDF.');
            }

            $validFiles[] = $file;
        }

        return $validFiles;
    }

    private function detectUploadedMime(UploadedFile $file): string
    {
        try {
            $detected = (string) $file->getMimeType();
            if ($detected !== '') {
                return strtolower($detected);
            }
        } catch (\Throwable) {
            // fallback ke client mime bila temp file tidak mendukung finfo
        }

        return strtolower((string) $file->getClientMimeType());
    }

    private function isValidDate(string $value): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return false;
        }

        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $value);

        return $dt !== false && $dt->format('Y-m-d') === $value;
    }
}
