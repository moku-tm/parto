<?php
use App\Services\DatasetImport;
?>
<div class="a-table-wrap mt-16">
    <table class="a-table data-table">
        <thead>
            <tr>
                <th scope="col">فایل</th>
                <th scope="col">منبع</th>
                <th scope="col">تازه</th>
                <th scope="col">به‌روز</th>
                <th scope="col">ردشده</th>
                <th scope="col">زمان</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($uploads as $u): ?>
                <tr>
                    <td>
                        <b class="a-title ellipsis" dir="auto"><?= e($u['file_name']) ?></b>
                        <small class="muted"><?= e(DatasetImport::LABELS[$u['kind']] ?? $u['kind']) ?><?= !empty($u['user_name']) ? '، ' . e($u['user_name']) : '' ?></small>
                    </td>
                    <td><span dir="auto"><?= e($u['source']) ?></span><small class="muted">دریافت <?= e(jdate('long', $u['fetched_at'])) ?></small></td>
                    <td class="num"><?= e(fa_number((int) $u['rows_added'])) ?></td>
                    <td class="num"><?= e(fa_number((int) $u['rows_updated'])) ?></td>
                    <td class="num"><?= e(fa_number((int) $u['rows_skipped'])) ?></td>
                    <td class="num"><?= e(jdate('datetime', $u['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
