<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\RateLimiter;
use App\Core\Response;
use App\Models\Payment;
use App\Models\Plan;
use App\Services\Subscription;
use App\Services\Zarinpal;

final class SubscriptionController extends Controller
{
    public function index(): Response
    {
        $user = Auth::user();
        if (!Subscription::isStaff($user)) {
            return $this->redirect(Auth::isAdmin() ? '/admin/subscriptions' : '/');
        }
        $plans = [];
        try {
            $plans = Plan::active();
        } catch (\Throwable $e) {
            Logger::warning('plans: ' . $e->getMessage());
        }
        return $this->view('public/subscribe', [
            'title'    => 'اشتراک من',
            'tab'      => 'subscribe',
            'active'   => 'my-sub',
            'inPanel'  => true,
            'status'   => Subscription::status($user),
            'plans'    => $plans,
            'payments' => $user ? $this->safe(fn () => Payment::forUser((int) $user['id'], 5)) : [],
            'ready'    => $this->safe(fn () => Zarinpal::ready(), false),
            'sandbox'  => $this->safe(fn () => Zarinpal::sandbox(), false),
        ], 'admin');
    }

    /** نشانی قدیمی ‎/subscribe‎ */
    public function legacy(): Response
    {
        $paid = (string) $this->request->query('paid', '');
        return $this->redirect('/panel/subscribe' . (ctype_digit($paid) ? '?paid=' . $paid : ''));
    }

    public function checkout(string $id): Response
    {
        $user = Auth::user();
        $plan = ctype_digit($id) ? Plan::find((int) $id) : null;
        if (!Subscription::isStaff($user)) {
            return $this->redirect('/');
        }
        if ($plan === null || (int) $plan['is_active'] !== 1) {
            Flash::error('این اشتراک در دسترس نیست.');
            return $this->redirect('/panel/subscribe');
        }
        if (!Zarinpal::ready()) {
            Flash::error('درگاه پرداخت هنوز راه‌اندازی نشده است. کمی بعد دوباره سر بزنید.');
            return $this->redirect('/panel/subscribe');
        }
        $key = 'pay:' . $user['id'];
        if (RateLimiter::tooMany($key, 6, 600)) {
            Flash::error('چند بار پشت سر هم تلاش کردید. چند دقیقه بعد دوباره امتحان کنید.');
            return $this->redirect('/panel/subscribe');
        }
        RateLimiter::hit($key, 600);

        $toman = (int) $plan['price'];
        $paymentId = (int) Payment::insert([
            'user_id'    => (int) $user['id'],
            'plan_id'    => (int) $plan['id'],
            'plan_title' => (string) $plan['title'],
            'days'       => (int) $plan['days'],
            'amount'     => $toman,
            'status'     => 'pending',
        ]);
        $res = Zarinpal::request(
            $toman * 10,
            'اشتراک پرتو: ' . $plan['title'],
            absolute_url('/payment/callback'),
            ['email' => (string) $user['email'], 'order_id' => (string) $paymentId]
        );
        if (!$res['ok']) {
            Payment::update($paymentId, ['status' => 'failed', 'message' => mb_substr((string) $res['error'], 0, 190)]);
            Flash::error((string) $res['error']);
            return $this->redirect('/panel/subscribe');
        }
        Payment::update($paymentId, ['authority' => $res['authority']]);
        return $this->redirect(Zarinpal::startUrl((string) $res['authority']));
    }

    public function callback(): Response
    {
        $authority = trim((string) $this->request->query('Authority', ''));
        $status = (string) $this->request->query('Status', '');
        if (!preg_match('/^[A-Za-z0-9]{10,64}$/', $authority)) {
            Flash::error('اطلاعات بازگشت از درگاه معتبر نیست.');
            return $this->redirect('/panel/subscribe');
        }

        $result = Database::transaction(function () use ($authority, $status): array {
            $pay = Database::query('SELECT * FROM payments WHERE authority = ? FOR UPDATE', [$authority])->fetch();
            if (!$pay) {
                return ['ok' => false, 'error' => 'این پرداخت پیدا نشد.'];
            }
            if ($pay['status'] === 'paid') {
                return ['ok' => true, 'pay' => $pay, 'again' => true];
            }
            if ($pay['status'] !== 'pending') {
                return ['ok' => false, 'error' => (string) ($pay['message'] ?: 'این پرداخت ناموفق بوده است.')];
            }
            if ($status !== 'OK') {
                Payment::update((int) $pay['id'], ['status' => 'failed', 'message' => 'پرداخت لغو شد یا ناموفق بود.']);
                return ['ok' => false, 'error' => 'پرداخت لغو شد یا ناموفق بود. مبلغی از حسابتان کم نشده است؛ اگر کم شده، تا ۷۲ ساعت برمی‌گردد.'];
            }
            $v = Zarinpal::verify((int) $pay['amount'] * 10, $authority);
            if (!$v['ok']) {
                Payment::update((int) $pay['id'], ['status' => 'failed', 'message' => mb_substr((string) $v['error'], 0, 190)]);
                return ['ok' => false, 'error' => (string) $v['error']];
            }
            Payment::update((int) $pay['id'], [
                'status'   => 'paid',
                'ref_id'   => $v['ref_id'] ?? null,
                'card_pan' => $v['card_pan'] ?? null,
                'paid_at'  => date('Y-m-d H:i:s'),
            ]);
            Subscription::extend((int) $pay['user_id'], (int) $pay['days']);
            $pay['ref_id'] = $v['ref_id'] ?? '';
            return ['ok' => true, 'pay' => $pay, 'again' => false];
        });

        if (!$result['ok']) {
            Flash::error((string) $result['error']);
            return $this->redirect('/panel/subscribe');
        }
        $pay = $result['pay'];
        Flash::success('اشتراک «' . $pay['plan_title'] . '» فعال شد. کد پیگیری: ' . fa_digits((string) $pay['ref_id']));
        return $this->redirect('/panel/subscribe?paid=' . (int) $pay['id']);
    }

    private function safe(callable $fn, mixed $fallback = []): mixed
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            Logger::warning('subscribe: ' . $e->getMessage());
            return $fallback;
        }
    }
}
