<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Flash;
use App\Core\HttpException;
use App\Core\Logger;
use App\Core\Response;
use App\Models\User;
use App\Services\Verification;

/** بررسی مدارک شناسایی نقش‌های تخصصی (فقط مدیر سامانه) */
final class AdminVerificationController extends Controller
{
    protected ?string $layout = 'admin';

    public function index(): Response
    {
        $filter = (string) $this->request->query('status', 'pending');
        if (!in_array($filter, ['pending', 'none', 'rejected', 'approved', 'locked'], true)) {
            $filter = 'pending';
        }
        $rows = [];
        $counts = ['pending' => 0, 'none' => 0, 'rejected' => 0, 'approved' => 0, 'locked' => 0];
        try {
            $where = $filter === 'locked'
                ? "doc_status IN ('none','rejected') AND doc_deadline < NOW()"
                : 'doc_status = ?';
            $rows = Database::query(
                "SELECT id, name, email, job, doc_status, doc_type, doc_path, doc_deadline, doc_submitted_at, doc_note, created_at
                 FROM users WHERE role <> 'admin' AND job <> 'citizen' AND {$where}
                 ORDER BY COALESCE(doc_submitted_at, created_at) DESC LIMIT 200",
                $filter === 'locked' ? [] : [$filter]
            )->fetchAll();
            $c = Database::query(
                "SELECT SUM(doc_status='pending') p, SUM(doc_status='none') n, SUM(doc_status='rejected') r, SUM(doc_status='approved') a,
                        SUM(doc_status IN ('none','rejected') AND doc_deadline < NOW()) l
                 FROM users WHERE role <> 'admin' AND job <> 'citizen'"
            )->fetch();
            $counts = ['pending' => (int) $c['p'], 'none' => (int) $c['n'], 'rejected' => (int) $c['r'], 'approved' => (int) $c['a'], 'locked' => (int) $c['l']];
        } catch (\Throwable $e) {
            Logger::warning('verifications: ' . $e->getMessage());
        }
        return $this->view('admin/verifications', [
            'title'  => 'مدارک شناسایی',
            'active' => 'verifications',
            'rows'   => $rows,
            'counts' => $counts,
            'filter' => $filter,
        ]);
    }

    public function file(string $id): Response
    {
        $user = ctype_digit($id) ? User::find((int) $id) : null;
        $name = basename((string) ($user['doc_path'] ?? ''));
        $path = Verification::dir() . '/' . $name;
        if ($name === '' || !is_file($path)) {
            throw new HttpException(404);
        }
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $mime = array_search($ext, Verification::MIMES, true) ?: 'application/octet-stream';
        return new Response((string) file_get_contents($path), 200, [
            'Content-Type'        => $mime,
            'Content-Disposition' => 'inline; filename="doc-' . (int) $user['id'] . '.' . $ext . '"',
            'Cache-Control'       => 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; object-src 'self'",
        ]);
    }

    public function approve(string $id): Response
    {
        $user = ctype_digit($id) ? User::find((int) $id) : null;
        if ($user === null) {
            throw new HttpException(404);
        }
        User::update((int) $user['id'], ['doc_status' => 'approved', 'doc_note' => null]);
        Flash::success('مدارک ' . $user['name'] . ' تأیید شد.');
        return $this->redirect('/admin/verifications');
    }

    public function reject(string $id): Response
    {
        $user = ctype_digit($id) ? User::find((int) $id) : null;
        if ($user === null) {
            throw new HttpException(404);
        }
        $note = mb_substr(trim((string) $this->request->input('note', '')), 0, 250);
        User::update((int) $user['id'], [
            'doc_status'   => 'rejected',
            'doc_note'     => $note !== '' ? $note : 'مدرک خوانا نبود یا با نقش انتخابی هم‌خوانی نداشت.',
            'doc_deadline' => Verification::newDeadline(),
        ]);
        Flash::success('مدارک ' . $user['name'] . ' رد شد. کاربر ۲۴ ساعت برای ارسال دوباره فرصت دارد.');
        return $this->redirect('/admin/verifications');
    }
}
