<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Services\AuditService;

class AuditController extends Controller
{
    public function index(): void
    {
        $filters = [
            'module' => $_GET['module'] ?? '',
            'action' => trim((string) ($_GET['action'] ?? '')),
            'page'   => (int) ($_GET['page'] ?? 1),
        ];
        $pagination = AuditService::paginate(25, $filters['page'], $filters);
        $modules = \App\Database::fetchAll('SELECT DISTINCT module FROM audit_logs ORDER BY module');

        $this->view('audit/index', [
            'pageTitle'  => 'Audit Log',
            'pagination' => $pagination,
            'filters'    => $filters,
            'modules'    => $modules,
        ]);
    }
}