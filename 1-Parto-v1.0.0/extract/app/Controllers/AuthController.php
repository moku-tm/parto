<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\RateLimiter;
use App\Core\Response;
use App\Core\Session;
use App\Models\User;
use App\Services\Subscription;
use App\Services\Verification;

final class AuthController extends Controller
{
    protected ?string $layout = 'auth';

    private const MAX_ATTEMPTS = 5;
    private const WINDOW = 600;

    public function showLogin(): Response
    {
        return $this->view('auth/login', ['title' => 'ورود']);
    }

    public function login(): Response
    {
        $key = 'login:' . $this->request->ip();
        $email = mb_strtolower(trim((string) $this->request->input('email', '')));
        $password = (string) $this->request->input('password', '');

        if (RateLimiter::tooMany($key, self::MAX_ATTEMPTS, self::WINDOW)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($key, self::WINDOW) / 60));
            Flash::error(fa_digits("تلاش‌های ناموفق زیاد بود. {$minutes} دقیقهٔ دیگر دوباره امتحان کنید."));
            Flash::withInput(['email' => $email]);
            return $this->redirect('/login');
        }

        $user = ($email !== '' && $password !== '') ? Auth::attempt($email, $password) : null;
        if ($user === null) {
            RateLimiter::hit($key, self::WINDOW);
            Flash::error('ایمیل یا رمز عبور درست نیست.');
            Flash::withInput(['email' => $email]);
            return $this->redirect('/login');
        }

        RateLimiter::clear($key);
        Auth::login($user);
        Flash::success('خوش آمدید، ' . $user['name']);

        $intended = (string) Session::pull('intended', '');
        $target = match (true) {
            $user['role'] === 'admin'        => '/admin',
            Verification::due($user)         => '/panel/verify',
            Subscription::isStaff($user)     => '/panel',
            default                          => '/',
        };
        if ($intended !== '' && str_starts_with($intended, '/') && !str_starts_with($intended, '//')) {
            $target = $intended;
        }
        return $this->redirect($target);
    }

    public function showRegister(): Response
    {
        return $this->view('auth/register', ['title' => 'ثبت‌نام']);
    }

    public function register(): Response
    {
        $in = [
            'name'      => trim((string) $this->request->input('name', '')),
            'email'     => mb_strtolower(trim((string) $this->request->input('email', ''))),
            'job'       => (string) $this->request->input('job', ''),
        ];
        $password = (string) $this->request->input('password', '');
        $confirm = (string) $this->request->input('password_confirmation', '');

        $errors = [];
        if (mb_strlen($in['name']) < 2 || mb_strlen($in['name']) > 60) {
            $errors[] = 'نام باید بین ۲ تا ۶۰ حرف باشد.';
        }
        if (!filter_var($in['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($in['email']) > 190) {
            $errors[] = 'ایمیل معتبر نیست.';
        } elseif (User::findByEmail($in['email'])) {
            $errors[] = 'با این ایمیل قبلاً ثبت‌نام شده است.';
        }
        if (mb_strlen($password) < 8) {
            $errors[] = 'رمز عبور باید دست‌کم ۸ کاراکتر باشد.';
        } elseif ($password !== $confirm) {
            $errors[] = 'تکرار رمز عبور یکسان نیست.';
        }
        if (!isset(Subscription::JOBS[$in['job']])) {
            $errors[] = 'نقش خود را انتخاب کنید.';
        }

        if ($errors) {
            foreach ($errors as $err) {
                Flash::error($err);
            }
            Flash::withInput($in);
            return $this->redirect('/register');
        }

        $staff = $in['job'] !== 'citizen';
        $id = User::insert([
            'email'         => $in['email'],
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'name'          => $in['name'],
            'role'          => 'user',
            'job'           => $in['job'],
            'trial_ends_at' => $staff ? Subscription::trialEnd() : null,
            'doc_status'    => 'none',
            'doc_deadline'  => $staff ? Verification::newDeadline() : null,
        ]);
        Auth::login(User::find($id));
        if (!$staff) {
            Flash::success('حساب شما ساخته شد.');
            return $this->redirect('/');
        }
        $days = Subscription::trialDays();
        Flash::success(($days > 0 ? fa_number($days) . ' روز استفادهٔ رایگان از پنل تخصصی فعال شد. ' : 'حساب شما ساخته شد. ') . 'مدارک شناسایی را تا ۲۴ ساعت آینده بفرستید.');
        return $this->redirect('/panel/verify');
    }

    public function logout(): Response
    {
        Auth::logout();
        Flash::success('از حساب خارج شدید.');
        return $this->redirect('/');
    }
}
