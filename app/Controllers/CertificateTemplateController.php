<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Services\CertificateRenderer;

class CertificateTemplateController extends Controller
{
    public function serveImage(array $params): never
    {
        $template = CertificateTemplate::getActive();
        if (!$template || (int)$template['id'] !== (int)$params['id']) {
            abort(404, 'Template unavailable.');
        }
        $path = STORAGE_PATH . '/' . $template['file_path'];
        if (!is_file($path)) {
            abort(404, 'Template file unavailable.');
        }
        header('Content-Type: image/png');
        header('Cache-Control: private, no-cache');
        readfile($path);
        exit;
    }

    public function index(): void
    {
        $template = CertificateTemplate::getActive();
        $this->view('certificates/template_index', [
            'pageTitle' => 'Certificate Template', 'template' => $template,
            'fields' => $template ? CertificateTemplate::getFields((int)$template['id']) : [],
        ]);
    }

    public function replace(): void
    {
        $this->upload();
    }

    public function upload(): void
    {
        $this->requireCsrf();
        $file = $_FILES['template_file'] ?? [];
        $size = ($file['error'] ?? 1) === UPLOAD_ERR_OK ? @getimagesize($file['tmp_name']) : false;
        if (!$size || $size[2] !== IMAGETYPE_PNG || $file['size'] > 5242880
            || $size[0] * $size[1] > 8000000 || !@imagecreatefrompng($file['tmp_name'])) {
            flash('error', 'Choose a valid PNG up to 5 MB and 8 megapixels.');
            redirect('certificates/template');
        }
        $path = 'certificates/templates/' . bin2hex(random_bytes(16)) . '.png';
        $dest = STORAGE_PATH . '/' . $path;
        if (!is_dir(dirname($dest))) {
            mkdir(dirname($dest), 0700, true);
        }
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            flash('error', 'Could not save the template.');
            redirect('certificates/template');
        }
        try {
            $id = Database::transaction(static function () use ($path, $size) {
                $previous = CertificateTemplate::getActive();
                Database::execute('UPDATE certificate_templates SET is_active=0 WHERE is_active=1');
                $id = Database::insert('certificate_templates', [
                    'name' => 'Certificate ' . date('Y-m-d'), 'file_path' => $path,
                    'image_width' => $size[0], 'image_height' => $size[1], 'is_active' => 1,
                ]);
                CertificateTemplate::createDefaultFields($id, $previous);
                return $id;
            });
        } catch (\Throwable $error) {
            unlink($dest);
            throw $error;
        }
        $this->audit('certificates.template.upload', 'CertificateTemplate', $id, 'Uploaded new artwork');
        flash('success', 'Template uploaded. Check the field positions before issuing.');
        redirect('certificates/template');
    }

    public function delete(array $params): void
    {
        $this->requireCsrf();
        $id = (int)$params['id'];
        $template = CertificateTemplate::getActive();
        if (!$id || $id !== (int)($template['id'] ?? 0)) {
            abort(404, 'Template unavailable.');
        }
        Database::execute('DELETE FROM certificate_templates WHERE id=?', [$id]);
        if ($template['file_path'] !== CertificateTemplate::DEFAULT_FILE) {
            $file = STORAGE_PATH . '/' . $template['file_path'];
            if (is_file($file)) {
                unlink($file);
            }
        }
        $this->audit('certificates.template.reset', 'CertificateTemplate', $id, 'Restored default artwork');
        redirect('certificates/template');
    }

    private function requestData(): array
    {
        if (!csrf_verify($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? null)) {
            $this->json(['success' => false, 'message' => 'Refresh this page to continue.'], 419);
        }
        if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
            $body = json_decode(file_get_contents('php://input'), true);
            return is_array($body) ? $body : [];
        }
        return $_POST;
    }

    public function updateFields(): void
    {
        $body = $this->requestData();
        $template = CertificateTemplate::getActive();
        $id = (int)($body['template_id'] ?? -1);
        if (!$template || ($id !== (int)$template['id'] && !($id === 0 && $template['file_path'] === CertificateTemplate::DEFAULT_FILE))) {
            $this->json(['success' => false, 'message' => 'Template changed. Refresh and try again.'], 409);
        }
        $id = (int)$template['id'];
        $fields = $body['fields'] ?? [];
        if (!is_array($fields) || !$fields) {
            $this->json(['success' => false, 'message' => 'No fields submitted.'], 422);
        }
        $current = array_column(CertificateTemplate::getFields($id), null, 'field_key');
        foreach ($fields as $key => $patch) {
            if (!isset($current[$key]) || !is_array($patch)) {
                $this->json(['success' => false, 'message' => 'Unknown field.'], 422);
            }
            $row = array_replace($current[$key], $patch);
            foreach (['x_position' => $template['image_width'], 'y_position' => $template['image_height'],
                'font_size' => 300, 'max_width' => $template['image_width']] as $name => $limit) {
                if ($name === 'max_width' && $row[$name] === null) {
                    continue;
                }
                if (!is_numeric($row[$name]) || $row[$name] < ($name === 'font_size' ? 1 : 0) || $row[$name] > $limit) {
                    $this->json(['success' => false, 'message' => 'Check the position, width and font size.'], 422);
                }
            }
            if (!in_array($row['text_align'], ['left','center','right'], true)
                || !in_array($row['font_weight'], ['normal','bold'], true)
                || !preg_match('/^#[a-f0-9]{6}$/iD', $row['text_color'])
                || !in_array($row['is_enabled'], [0,1,'0','1'], true)) {
                $this->json(['success' => false, 'message' => 'Invalid field style.'], 422);
            }
            $fields[$key] = $row;
        }
        $id = Database::transaction(static function () use ($id, $template, $fields) {
            if (!$id) {
                unset($template['id']);
                $id = Database::insert('certificate_templates', $template);
                CertificateTemplate::createDefaultFields($id);
            }
            CertificateTemplate::updateFields($id, $fields);
            return $id;
        });
        $this->audit('certificates.template.update_fields', 'CertificateTemplate', $id, 'Updated positions');
        $this->json(['success' => true, 'template_id' => $id]);
    }

    public function preview(): void
    {
        $this->view('certificates/template_preview', [
            'pageTitle' => 'Certificate preview',
            'students' => Database::fetchAll(
                'SELECT s.id, s.student_id, s.first_name, s.last_name, s.training_status, c.certificate_number
                 FROM students s LEFT JOIN certificates c ON c.student_id=s.id
                 WHERE s.deleted_at IS NULL ORDER BY s.first_name, s.last_name'
            ),
        ]);
    }

    public function previewRender(): void
    {
        $student = Database::fetch('SELECT * FROM students WHERE id=? AND deleted_at IS NULL',
            [(int)($this->requestData()['student_id'] ?? 0)]);
        if (!$student) {
            $this->json(['message' => 'Student not found.'], 404);
        }
        $png = CertificateRenderer::png($student, ['certificate_number' => 'SAMPLE'], true);
        $this->json(['success' => true, 'image' => 'data:image/png;base64,' . base64_encode($png)]);
    }

    public function generate(): never
    {
        $this->export(false);
    }

    public function bulkGenerate(): never
    {
        $this->export(true);
    }

    private function export(bool $bulk): never
    {
        $this->requireCsrf();
        $ids = $bulk ? (array)($_POST['student_ids'] ?? []) : [$_POST['student_id'] ?? 0];
        $ids = array_unique(array_map('intval', $ids));
        if (!$ids || count($ids) > 100) {
            $this->json(['message' => 'Select between 1 and 100 issued certificates.'], 422);
        }
        $format = ($_POST['format'] ?? '') === 'png' ? 'png' : 'pdf';
        $records = [];
        foreach ($ids as $student) {
            $id = Database::scalar('SELECT id FROM certificates WHERE student_id=?', [$student]);
            if (!$id || !($record = Certificate::issued((int)$id))) {
                $this->json(['message' => 'Issue a certificate before downloading.'], 422);
            }
            $records[] = $record;
        }
        header('Cache-Control: private, no-store');
        if (!$bulk) {
            $data = Certificate::contents($records[0], $format);
            header('Content-Type: ' . ($format === 'png' ? 'image/png' : 'application/pdf'));
            header('Content-Disposition: attachment; filename="' . basename($records[0]['certificate_number']) . '.' . $format . '"');
            echo $data;
            exit;
        }
        $path = tempnam(sys_get_temp_dir(), 'siwes-zip-');
        try {
            $zip = new \ZipArchive();
            if ($zip->open($path, \ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Cannot open archive.');
            }
            foreach ($records as $record) {
                $name = basename($record['certificate_number']) . '.' . $format;
                if (!$zip->addFromString($name, Certificate::contents($record, $format))) {
                    throw new \RuntimeException('Cannot add certificate.');
                }
            }
            if (!$zip->close()) {
                throw new \RuntimeException('Cannot finish archive.');
            }
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="certificates-' . $format . '.zip"');
            readfile($path);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
        exit;
    }
}
