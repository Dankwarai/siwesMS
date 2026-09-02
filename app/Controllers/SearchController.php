<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;

class SearchController extends Controller
{
    public function index(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $results = [];
        if ($q !== '') {
            if (is_admin() || has_role('manager')) {
                $results['students'] = Database::fetchAll(
                    'SELECT id, student_id, first_name, last_name, course, training_status FROM students
                     WHERE deleted_at IS NULL AND (student_id LIKE :q1 OR first_name LIKE :q2 OR last_name LIKE :q3 OR matric_no LIKE :q4 OR course LIKE :q5)
                     LIMIT 10',
                    ['q1' => '%' . $q . '%', 'q2' => '%' . $q . '%', 'q3' => '%' . $q . '%', 'q4' => '%' . $q . '%', 'q5' => '%' . $q . '%']
                );
            }
            if (is_admin()) {
                $results['managers'] = Database::fetchAll(
                    'SELECT id, full_name, manager_code, specialization FROM managers
                     WHERE deleted_at IS NULL AND (full_name LIKE :q1 OR manager_code LIKE :q2 OR email LIKE :q3) LIMIT 8',
                    ['q1' => '%' . $q . '%', 'q2' => '%' . $q . '%', 'q3' => '%' . $q . '%']
                );
                $results['subjects'] = Database::fetchAll(
                    'SELECT id, name, code FROM subjects WHERE deleted_at IS NULL AND (name LIKE :q1 OR code LIKE :q2) LIMIT 8',
                    ['q1' => '%' . $q . '%', 'q2' => '%' . $q . '%']
                );
            }
        }
        $this->view('search/index', [
            'pageTitle' => 'Search',
            'q'         => $q,
            'results'   => $results,
        ]);
    }

    /**
     * Lightweight JSON suggestions for the topbar search box.
     * Shape: [{url, icon, label, sub}] consumed by app.js renderSearchResults().
     */
    public function api(): never
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        if ($q === '' || mb_strlen($q) < 2) {
            $this->json([]);
        }
        $items = [];
        if (is_admin() || has_role('manager')) {
            foreach (Database::fetchAll(
                'SELECT id, first_name, last_name, student_id FROM students
                 WHERE deleted_at IS NULL AND (first_name LIKE :q1 OR last_name LIKE :q2 OR student_id LIKE :q3)
                 LIMIT 6',
                ['q1' => '%' . $q . '%', 'q2' => '%' . $q . '%', 'q3' => '%' . $q . '%']
            ) as $s) {
                $items[] = [
                    'url'   => url('students/' . $s['id']),
                    'icon'  => 'fa-solid fa-user-graduate',
                    'label' => $s['first_name'] . ' ' . $s['last_name'],
                    'sub'   => $s['student_id'],
                ];
            }
        }
        if (is_admin()) {
            foreach (Database::fetchAll(
                'SELECT id, full_name, manager_code FROM managers
                 WHERE deleted_at IS NULL AND (full_name LIKE :q1 OR manager_code LIKE :q2) LIMIT 5',
                ['q1' => '%' . $q . '%', 'q2' => '%' . $q . '%']
            ) as $m) {
                $items[] = [
                    'url'   => url('managers/' . $m['id']),
                    'icon'  => 'fa-solid fa-chalkboard-user',
                    'label' => $m['full_name'],
                    'sub'   => $m['manager_code'],
                ];
            }
            foreach (Database::fetchAll(
                'SELECT id, name, code FROM subjects WHERE deleted_at IS NULL AND name LIKE :q1 LIMIT 5',
                ['q1' => '%' . $q . '%']
            ) as $s) {
                $items[] = [
                    'url'   => url('curriculum/' . $s['id']),
                    'icon'  => 'fa-solid fa-book',
                    'label' => $s['name'],
                    'sub'   => $s['code'],
                ];
            }
        }
        $this->json($items);
    }
}