<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Response;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\User;
use App\Services\AssistantQuota;
use App\Services\Subscription;
use App\Services\Zarinpal;

/** مدیریت اشتراک‌ها، پلن‌ها و درگاه زرین‌پال (فقط ادمین اصلی) */
final class AdminSubscriptionController extends Controller
{
    protected ?string $layout = 'admin';

    public function index(): Response
    {
        $edit = null;
        $editId = (string) $this->request->query('edit', '');
        if (ctype_digit($editId)) {
            $edit = $this->safe(fn () => Plan::find((int) $editId), null);
        }
        return $this->view('admin/subscriptions', [
            'title'    => 'اشتراک‌ها',
            'active'   => 'subscriptions',
            'plans'    => $this->safe(fn () => Plan::all('sort ASC, id ASC')),
            'payments' => $this->safe(fn () => Payment::recent(40)),
            'totals'   => $this->safe(fn () => Payment::totals(), ['count' => 0, 'sum' => 0, 'month' => 0]),
            'counts'   => $this->safe(fn () => $this->counts(), ['active' => 0, 'trial' => 0, 'expired' => 0]),
            'edit'     => $edit,
            'cfg'      => [
                'merchant'  => $this->safe(fn () => Zarinpal::merchant(), ''),
                'sandbox'   => $this->safe(fn () => Zarinpal::sandbox(), false),
                'enabled'   => Subscription::enabled(),
                'trialDays' => Subscription::trialDays(),
                'aiLimit'   => AssistantQuota::limit(),
                'callback'  => absolute_url('/payment/callback'),
            ],
        ]);
    }

    public function saveSettings(): Response
    {
        $merchant = trim((string) $this->request->input('zarinpal_merchant', ''));
        if ($merchant !== '' && !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $merchant)) {
            Flash::error('مرچنت زرین‌پال باید یک کد ۳۶ کاراکتری مثل xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx باشد.');
            return $this->redirect('/admin/subscriptions');
        }
        Setting::put('zarinpal_merchant', $merchant);
        Setting::put('zarinpal_sandbox', $this->flag('zarinpal_sandbox'));
        Setting::put('sub_enabled', $this->flag('sub_enabled'));
        Setting::put('trial_days', (string) max(0, min(90, (int) en_digits((string) $this->request->input('trial_days', '3')))));
        Setting::put('assistant_daily_limit', (string) max(1, min(1000, (int) en_digits((string) $this->request->input('assistant_daily_limit', '30')))));
        Flash::success('تنظیمات اشتراک ذخیره شد.');
        return $this->redirect('/admin/subscriptions');
    }

    public function savePlan(): Response
    {
        $id = (string) $this->request->input('id', '');
        $data = [
            'title'       => mb_substr(trim((string) $this->request->input('title', '')), 0, 80),
            'tagline'     => mb_substr(trim((string) $this->request->input('tagline', '')), 0, 160),
            'days'        => (int) en_digits((string) $this->request->input('days', '30')),
            'price'       => (int) en_digits(str_replace([',', '٬', ' '], '', (string) $this->request->input('price', '0'))),
            'features'    => mb_substr(trim((string) $this->request->input('features', '')), 0, 2000),
            'sort'        => (int) en_digits((string) $this->request->input('sort', '0')),
            'is_featured' => (int) $this->flag('is_featured'),
            'is_active'   => (int) $this->flag('is_active'),
        ];
        $errors = [];
        if (mb_strlen($data['title']) < 2) {
            $errors[] = 'عنوان پلن را بنویسید.';
        }
        if ($data['days'] < 1 || $data['days'] > 3650) {
            $errors[] = 'مدت پلن باید بین ۱ تا ۳۶۵۰ روز باشد.';
        }
        if ($data['price'] < 1000 || $data['price'] > 500000000) {
            $errors[] = 'قیمت باید دست‌کم ۱٬۰۰۰ تومان باشد.';
        }
        if ($errors) {
            foreach ($errors as $err) {
                Flash::error($err);
            }
            return $this->redirect('/admin/subscriptions' . (ctype_digit($id) ? '?edit=' . $id : ''));
        }
        if ($data['is_featured'] === 1) {
            Database::query('UPDATE plans SET is_featured = 0');
        }
        if (ctype_digit($id) && Plan::find((int) $id) !== null) {
            Plan::update((int) $id, $data);
            Flash::success('پلن «' . $data['title'] . '» ویرایش شد.');
        } else {
            Plan::insert($data);
            Flash::success('پلن «' . $data['title'] . '» اضافه شد.');
        }
        return $this->redirect('/admin/subscriptions');
    }

    public function togglePlan(string $id): Response
    {
        $plan = ctype_digit($id) ? Plan::find((int) $id) : null;
        if ($plan === null) {
            Flash::error('پلن پیدا نشد.');
            return $this->redirect('/admin/subscriptions');
        }
        $on = (int) $plan['is_active'] === 1 ? 0 : 1;
        Plan::update((int) $id, ['is_active' => $on]);
        Flash::success('پلن «' . $plan['title'] . '» ' . ($on ? 'فعال شد.' : 'غیرفعال شد و دیگر به کاربران نمایش داده نمی‌شود.'));
        return $this->redirect('/admin/subscriptions');
    }

    public function grant(): Response
    {
        $email = mb_strtolower(trim((string) $this->request->input('email', '')));
        $days = (int) en_digits((string) $this->request->input('days', '30'));
        $user = $email !== '' ? User::findByEmail($email) : null;
        if ($user === null) {
            Flash::error('کاربری با این ایمیل پیدا نشد.');
            return $this->redirect('/admin/subscriptions');
        }
        if ($days < 1 || $days > 3650) {
            Flash::error('تعداد روز باید بین ۱ تا ۳۶۵۰ باشد.');
            return $this->redirect('/admin/subscriptions');
        }
        Subscription::extend((int) $user['id'], $days);
        Flash::success(fa_digits((string) $days) . ' روز اشتراک به ' . ($user['name'] ?: $user['email']) . ' داده شد.');
        return $this->redirect('/admin/subscriptions');
    }

    private function counts(): array
    {
        $row = Database::query(
            "SELECT SUM(sub_ends_at > NOW()) AS active,
                    SUM((sub_ends_at IS NULL OR sub_ends_at <= NOW()) AND trial_ends_at > NOW()) AS trial,
                    SUM((sub_ends_at IS NULL OR sub_ends_at <= NOW()) AND (trial_ends_at IS NULL OR trial_ends_at <= NOW())) AS expired
             FROM users WHERE role <> 'admin' AND job <> 'citizen'"
        )->fetch();
        return ['active' => (int) ($row['active'] ?? 0), 'trial' => (int) ($row['trial'] ?? 0), 'expired' => (int) ($row['expired'] ?? 0)];
    }

    private function flag(string $name): string
    {
        return (string) $this->request->input($name, '0') === '1' ? '1' : '0';
    }

    private function safe(callable $fn, mixed $fallback = []): mixed
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            Logger::warning('admin subscriptions: ' . $e->getMessage());
            return $fallback;
        }
    }
}
