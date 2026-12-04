<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\RateLimiter;
use App\Core\Response;
use App\Models\User;
use App\Services\Subscription;
use App\Services\Verification;

/** ارسال مدارک شناسایی توسط نقش‌های تخصصی */
final class VerificationController extends Controller
{
    public function index(): Response
    {
        $user = Auth::user();
        if (!Verification::required($user)) {
            return $this->redirect(Auth::isAdmin() ? '/admin/verifications' : '/');
        }
        return $this->view('public/verify', [
            'title'     => 'مدارک شناسایی',
            'tab'       => 'verify',
            'active'    => 'my-docs',
            'inPanel'   => true,
            'u'         => $user,
            'locked'    => Verification::locked($user),
            'hoursLeft' => Verification::hoursLeft($user),
            'sub'       => Subscription::status($user),
        ], 'admin');
    }

    /** نشانی قدیمی ‎/verify‎ */
    public function legacy(): Response
    {
        return $this->redirect('/panel/verify');
    }

    public function upload(): Response
    {
        $user = Auth::user();
        if (!Verification::required($user)) {
            return $this->redirect('/');
        }
        if (($user['doc_status'] ?? '') === 'approved') {
            Flash::add('info', 'مدارک شما قبلاً تأیید شده است.');
            return $this->redirect('/panel/verify');
        }
        $key = 'doc:' . $user['id'];
        if (RateLimiter::tooMany($key, 8, 3600)) {
            Flash::error('چند بار پشت سر هم فایل فرستادید. یک ساعت دیگر دوباره امتحان کنید.');
            return $this->redirect('/panel/verify');
        }
        RateLimiter::hit($key, 3600);

        $type = (string) $this->request->input('doc_type', '');
        if (!isset(Verification::TYPES[$type])) {
            Flash::error('نوع مدرک را انتخاب کنید.');
            return $this->redirect('/panel/verify');
        }
        $file = $_FILES['doc'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            Flash::error('فایل مدرک را انتخاب کنید.');
            return $this->redirect('/panel/verify');
        }
        if ((int) $file['size'] > Verification::MAX_BYTES) {
            Flash::error('حجم فایل باید حداکثر ۵ مگابایت باشد.');
            return $this->redirect('/panel/verify');
        }
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
        $ext = Verification::MIMES[$mime] ?? null;
        if ($ext === null) {
            Flash::error('فقط عکس (JPG، PNG، WEBP) یا PDF پذیرفته می‌شود.');
            return $this->redirect('/panel/verify');
        }

        $name = (int) $user['id'] . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $dir = Verification::dir();
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $name)) {
            Logger::error('doc upload failed for user ' . $user['id']);
            Flash::error('ذخیرهٔ فایل انجام نشد. دوباره تلاش کنید.');
            return $this->redirect('/panel/verify');
        }
        $old = (string) ($user['doc_path'] ?? '');
        if ($old !== '' && is_file($dir . '/' . basename($old))) {
            @unlink($dir . '/' . basename($old));
        }
        User::update((int) $user['id'], [
            'doc_status'       => 'pending',
            'doc_type'         => $type,
            'doc_path'         => $name,
            'doc_submitted_at' => date('Y-m-d H:i:s'),
            'doc_note'         => null,
        ]);
        Flash::success('مدارک شما رسید و پس از بررسی، نتیجه همین‌جا نمایش داده می‌شود.');
        return $this->redirect('/panel/verify');
    }
}
