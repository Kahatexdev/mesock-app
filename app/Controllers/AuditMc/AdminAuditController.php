<?php

namespace App\Controllers\AuditMc;

use App\Controllers\BaseController;
use App\Libraries\AuditSessionService;
use App\Libraries\AuditSummaryExporter;
use App\Models\AreaChecklistConfigModel;
use App\Models\AreaModel;
use App\Models\AuditEntryResultModel;
use App\Models\AuditSessionModel;
use App\Models\ChecklistItemModel;
use CodeIgniter\HTTP\ResponseInterface;

class AdminAuditController extends BaseController
{
    public function index(): string
    {
        $dateFrom = trim((string) ($this->request->getGet('date_from') ?? ''));
        $dateTo   = trim((string) ($this->request->getGet('date_to') ?? ''));
        $areaCode = trim((string) ($this->request->getGet('area_code') ?? ''));
        $status   = strtoupper(trim((string) ($this->request->getGet('status') ?? '')));

        if (! in_array($status, ['DRAFT', 'SUBMITTED'], true)) {
            $status = '';
        }

        $filters = [
            'date_from' => $this->isValidDate($dateFrom) ? $dateFrom : '',
            'date_to'   => $this->isValidDate($dateTo) ? $dateTo : '',
            'area_code' => $areaCode,
            'status'    => $status,
        ];

        $sessions      = (new AuditSessionModel())->getFilteredSessions($filters, 100);
        $findingsRecap = (new AuditEntryResultModel())->getFindingsRecap($filters);

        $summary = [
            'total_sessions' => count($sessions),
            'total_running'  => 0,
            'total_co'       => 0,
            'total_stop'     => 0,
            'total_findings' => 0,
        ];

        foreach ($sessions as $session) {
            $summary['total_running'] += (int) ($session['running_count'] ?? 0);
            $summary['total_co']      += (int) ($session['co_count'] ?? 0);
            $summary['total_stop']    += (int) ($session['stop_count'] ?? 0);
        }

        foreach ($findingsRecap as $recap) {
            $summary['total_findings'] += (int) ($recap['total_temuan'] ?? $recap['findings_count'] ?? 0);
        }

        $exportDate  = $filters['date_from'] !== '' ? $filters['date_from'] : date('Y-m-d');
        $exportMonth = $filters['date_from'] !== '' ? substr($filters['date_from'], 0, 7) : date('Y-m');

        return view('audit_mc_admin/index', [
            'title'         => 'Audit Knitting (MC)',
            'filters'       => $filters,
            'areas'         => $this->getAvailableAreaCodes(),
            'summary'       => $summary,
            'findingsRecap' => $findingsRecap,
            'sessions'      => $sessions,
            'exportDate'    => $exportDate,
            'exportMonth'   => $exportMonth,
        ]);
    }

    public function exportSummary(): ResponseInterface
    {
        try {
            $payload = AuditSummaryExporter::generateFromFilters($this->request->getGet());
        } catch (\DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $payload['filename'] . '"')
            ->setHeader('Cache-Control', 'max-age=0')
            ->setBody($payload['binary']);
    }

    public function reopen(int $id): ResponseInterface
    {
        try {
            AuditSessionService::reopenToDraft($id);
        } catch (\DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to('/audit-mc/admin')
            ->with('success', 'Sesi audit berhasil dibuka kembali ke status DRAFT.');
    }

    public function config(): string
    {
        $availableAreas = $this->getAvailableAreaCodes();
        $requestedArea  = trim((string) ($this->request->getGet('area') ?? ''));
        $selectedArea   = $this->resolveSelectedArea($requestedArea, $availableAreas);

        $masterItems = (new ChecklistItemModel())
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        $existingConfigs = [];
        if ($selectedArea !== '') {
            $rows = (new AreaChecklistConfigModel())
                ->where('area_code', $selectedArea)
                ->findAll();
            foreach ($rows as $row) {
                $existingConfigs[(int) $row['checklist_item_id']] = $row;
            }
        }

        $configRows = [];
        foreach ($masterItems as $item) {
            $itemId = (int) $item['id'];
            $cfg    = $existingConfigs[$itemId] ?? null;

            $configRows[] = [
                'checklist_item_id' => $itemId,
                'code'              => (string) $item['code'],
                'category'          => (string) $item['category'],
                'label'             => (string) $item['label'],
                'input_type'        => (string) $item['input_type'],
                'is_active'         => $cfg !== null ? (int) $cfg['is_active'] : 0,
                'is_required'       => $cfg !== null ? (int) $cfg['is_required'] : 1,
                'sort_order'        => $cfg !== null ? (int) $cfg['sort_order'] : (int) $item['sort_order'],
            ];
        }

        usort($configRows, static function (array $a, array $b): int {
            return ($a['sort_order'] <=> $b['sort_order'])
                ?: ($a['checklist_item_id'] <=> $b['checklist_item_id']);
        });

        return view('audit_mc_admin/config', [
            'title'        => 'Konfigurasi Checklist Audit MC',
            'areas'        => $availableAreas,
            'selectedArea' => $selectedArea,
            'configRows'   => $configRows,
        ]);
    }

    public function storeItem(): ResponseInterface
    {
        $areaCode  = trim((string) ($this->request->getPost('area_code') ?? ''));
        $code      = strtoupper(trim((string) ($this->request->getPost('code') ?? '')));
        $category  = trim((string) ($this->request->getPost('category') ?? ''));
        $label     = trim((string) ($this->request->getPost('label') ?? ''));
        $inputType = strtoupper(trim((string) ($this->request->getPost('input_type') ?? 'CHECK')));

        if (preg_match('/^[A-Z0-9_]{1,50}$/', $code) !== 1) {
            return redirect()->back()->withInput()
                ->with('error', 'Kode parameter hanya boleh huruf A-Z, angka 0-9, dan underscore (_), maksimal 50 karakter.');
        }

        if ($category === '' || mb_strlen($category) > 80) {
            return redirect()->back()->withInput()
                ->with('error', 'Kategori wajib diisi (maksimal 80 karakter).');
        }

        if ($label === '' || mb_strlen($label) > 120) {
            return redirect()->back()->withInput()
                ->with('error', 'Label parameter wajib diisi (maksimal 120 karakter).');
        }

        if (! in_array($inputType, ['CHECK', 'TEXT'], true)) {
            return redirect()->back()->withInput()
                ->with('error', 'Tipe input harus CHECK atau TEXT.');
        }

        $itemModel = new ChecklistItemModel();
        if ($itemModel->where('code', $code)->first() !== null) {
            return redirect()->back()->withInput()
                ->with('error', "Kode parameter {$code} sudah terdaftar.");
        }

        $maxRow   = $itemModel->selectMax('sort_order')->first();
        $nextSort = ((int) ($maxRow['sort_order'] ?? 0)) + 10;

        $itemModel->insert([
            'code'       => $code,
            'category'   => $category,
            'label'      => $label,
            'input_type' => $inputType,
            'sort_order' => $nextSort,
            'is_active'  => 1,
        ]);

        $target = '/audit-mc/admin/config' . ($areaCode !== '' ? '?area=' . urlencode($areaCode) : '');

        return redirect()->to($target)
            ->with('success', "Parameter {$code} berhasil ditambahkan ke master checklist.");
    }

    public function saveAreaConfig(): ResponseInterface
    {
        $areaCode       = trim((string) ($this->request->getPost('area_code') ?? ''));
        $availableAreas = $this->getAvailableAreaCodes();

        if ($areaCode === '' || mb_strlen($areaCode) > 20 || ! in_array($areaCode, $availableAreas, true)) {
            return redirect()->back()
                ->with('error', 'Area konfigurasi tidak valid.');
        }

        $rawItems    = $this->request->getPost('items');
        $rawItems    = is_array($rawItems) ? $rawItems : [];
        $masterItems = (new ChecklistItemModel())->where('is_active', 1)->findAll();
        $configModel = new AreaChecklistConfigModel();

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            foreach ($masterItems as $item) {
                $itemId = (int) $item['id'];
                $row    = is_array($rawItems[$itemId] ?? null) ? $rawItems[$itemId] : [];

                $isActive   = ! empty($row['is_active']) ? 1 : 0;
                $isRequired = ! empty($row['is_required']) ? 1 : 0;
                $sortOrder  = isset($row['sort_order']) && is_numeric($row['sort_order'])
                    ? max(0, (int) $row['sort_order'])
                    : (int) $item['sort_order'];

                $existing = $configModel->where('area_code', $areaCode)
                    ->where('checklist_item_id', $itemId)
                    ->first();

                if ($existing !== null) {
                    $configModel->update((int) $existing['id'], [
                        'is_active'   => $isActive,
                        'is_required' => $isRequired,
                        'sort_order'  => $sortOrder,
                    ]);
                } elseif ($isActive === 1 || isset($rawItems[$itemId])) {
                    $configModel->insert([
                        'area_code'         => $areaCode,
                        'checklist_item_id' => $itemId,
                        'is_active'         => $isActive,
                        'is_required'       => $isRequired,
                        'sort_order'        => $sortOrder,
                    ]);
                }
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan konfigurasi checklist area.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();

            return redirect()->back()
                ->with('error', 'Gagal menyimpan konfigurasi checklist area: ' . $e->getMessage());
        }

        return redirect()->to('/audit-mc/admin/config?area=' . urlencode($areaCode))
            ->with('success', "Konfigurasi checklist area {$areaCode} berhasil disimpan.");
    }

    /**
     * Gabungkan daftar area aktif dari tabel areas dengan area_code terkonfigurasi.
     *
     * @return list<string>
     */
    private function getAvailableAreaCodes(): array
    {
        $codes = [];

        $activeAreas = (new AreaModel())
            ->where('is_active', 1)
            ->orderBy('code', 'ASC')
            ->findAll();

        foreach ($activeAreas as $area) {
            $code = trim((string) ($area['code'] ?? ''));
            if ($code !== '') {
                $codes[$code] = $code;
            }
        }

        $configuredRows = (new AreaChecklistConfigModel())
            ->select('area_code')
            ->distinct()
            ->findAll();

        foreach ($configuredRows as $row) {
            $code = trim((string) ($row['area_code'] ?? ''));
            if ($code !== '') {
                $codes[$code] = $code;
            }
        }

        $result = array_values($codes);
        sort($result);

        return $result;
    }

    /**
     * @param list<string> $availableAreas
     */
    private function resolveSelectedArea(string $requestedArea, array $availableAreas): string
    {
        if ($requestedArea !== '') {
            foreach ($availableAreas as $area) {
                if (strcasecmp($area, $requestedArea) === 0) {
                    return $area;
                }
            }
        }

        $configuredAreas = (new AreaChecklistConfigModel())->getConfiguredAreas();
        if ($configuredAreas !== []) {
            return (string) $configuredAreas[0]['code'];
        }

        return $availableAreas[0] ?? '';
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
