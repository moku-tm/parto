<?php
$suggest = [
    ['ti-bolt', 'الان لباسشویی روشن کنم؟'],
    ['clock', 'امروز کی اتو کنم؟'],
    ['ti-wind', 'هوای الان برای بیرون رفتن خوبه؟'],
    ['gauge', 'وضع برق استانم چطوره؟'],
    ['flame', 'بخاری رو چند درجه بذارم؟'],
    ['ti-heart-handshake', 'اگه ۲۰٪ خونه‌ها همراهی کنن چقدر کم می‌شه؟'],
];
$home = \App\Services\Locator::current();
$authed = \App\Core\Auth::check();
?>
<div class="page full" data-mod="assistant">
    <div class="chat" data-ui="assistant" data-q="<?= e($q) ?>">
        <aside class="chat-side" aria-label="گفتگوها" data-chat-side>
            <div class="top">
                <div class="row side-head">
                    <button class="btn ghost grow" type="button" data-chat-new><?= hi('message-square-plus', 'sm') ?>گفتگوی تازه</button>
                    <button class="btn icon show-m" type="button" aria-label="بستن فهرست" data-chat-close><?= hi('x') ?></button>
                </div>
                <input class="inp" placeholder="جست‌وجوی گفتگوها" aria-label="جست‌وجوی گفتگوها" type="search" data-chat-search>
            </div>
            <div class="conv-list" role="list" data-chat-list></div>
        </aside>
        <div class="chat-scrim" data-chat-scrim></div>
        <div class="chat-main is-empty" data-chat-main>
            <div class="chat-top">
                <button class="btn icon show-m" type="button" aria-label="فهرست گفتگوها" data-chat-toggle><?= hi('history') ?></button>
                <div class="title" data-chat-title>گفتگوی تازه</div>
                <?php if ($authed): $qLimit = \App\Services\AssistantQuota::limit(); $qLeft = \App\Services\AssistantQuota::remaining((int) \App\Core\Auth::id()); ?>
                <span class="conn quota<?= $qLeft === 0 ? ' off' : '' ?>" data-chat-conn data-left="<?= e((string) $qLeft) ?>" data-limit="<?= e((string) $qLimit) ?>" title="پیام‌های باقی‌ماندهٔ امروز"><i></i><span class="num"><?= e(fa_number($qLeft)) ?> از <?= e(fa_number($qLimit)) ?> پیام امروز</span></span>
                <?php else: ?>
                <span class="conn" data-chat-conn><i></i><span>روزانه <?= e(fa_number(\App\Services\AssistantQuota::limit())) ?> پیام رایگان</span></span>
                <?php endif; ?>
                <button class="btn icon show-m" type="button" aria-label="گفتگوی تازه" data-chat-new><?= hi('message-square-plus') ?></button>
                <button class="btn icon hidden" type="button" aria-label="گزینه‌های گفتگو" data-chat-menu><?= hi('ellipsis') ?></button>
            </div>
            <div class="msgs" role="log" aria-live="polite" aria-relevant="additions" data-chat-msgs>
                <div class="msgs-inner" data-chat-inner></div>
            </div>
            <div class="composer-wrap">
                <?php if (!$authed): ?>
                <div class="chat-empty">
                    <div class="chat-mark"><?= hi('ti-login') ?></div>
                    <h2>برای گپ زدن با دستیار وارد شو</h2>
                    <p>دستیار فقط به کاربرهایی که وارد شدن جواب می‌ده. حساب نداری؟ چند ثانیه‌ای می‌سازیش.</p>
                    <div class="row">
                        <a class="btn" href="<?= e(url('/login')) ?>"><?= hi('ti-login', 'sm') ?>ورود</a>
                        <a class="btn ghost" href="<?= e(url('/register')) ?>"><?= hi('ti-user', 'sm') ?>ثبت‌نام</a>
                    </div>
                </div>
                <?php else: ?>
                <form class="composer" data-chat-form>
                    <textarea rows="1" placeholder="یه سؤال بپرس… مثلاً الان ظرفشویی روشن کنم؟" aria-label="پیام" dir="auto" maxlength="300" data-chat-input></textarea>
                    <div class="bar">
                        <div class="grow"></div>
                        <span class="count small muted num" data-chat-count></span>
                        <button class="btn send" type="submit" aria-label="ارسال" title="ارسال" data-chat-send><?= hi('send', 'sm') ?></button>
                    </div>
                </form>
                <div class="composer-hint">جواب‌ها از دادهٔ لحظه‌ای ساخته می‌شن؛ عددهای برآوردی علامت دارن</div>
                <div class="suggest" data-chat-suggest>
                    <?php foreach ($suggest as [$ic, $text]): ?>
                        <button type="button" data-chat-sample><?= hi($ic, 'sm') ?><span><?= e($text) ?></span></button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <dialog class="modal" data-chat-dialog aria-label="گفتگو">
        <form method="dialog" class="col" data-chat-dialog-form>
            <div class="modal-head"><h3 data-chat-dialog-title></h3><button class="btn icon" type="button" data-close-modal aria-label="بستن"><?= hi('x') ?></button></div>
            <div class="modal-body">
                <p class="text-2" data-chat-dialog-text></p>
                <label class="fld hidden" data-chat-dialog-field><span>عنوان</span><input class="inp" type="text" maxlength="60" data-chat-dialog-input></label>
            </div>
            <div class="modal-foot">
                <button class="btn ghost" type="button" data-close-modal>انصراف</button>
                <button class="btn" type="submit" value="ok" data-chat-dialog-ok>تأیید</button>
            </div>
        </form>
    </dialog>

    <script type="application/json" data-chat-data><?= json_encode(['home' => $home], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</div>
