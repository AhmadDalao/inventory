<section class="page-head">
    <div class="page-head-copy">
        <img class="operation-form-heading-logo" src="<?= e(kona_official_logo_url()) ?>" alt="KONA Jeddah Marine Sports Club">
        <p class="eyebrow">Operations</p><h3 class="page-head-title"><?= ui_icon('files') ?><span>Forms</span></h3>
    </div>
    <?php if (Auth::hasPermission('forms.create')): ?>
        <a class="primary-button" href="<?= e(url('/forms/create')) ?>"><?= ui_icon('plus') ?><span>Issue DJ Operating Form</span></a>
    <?php endif; ?>
</section>
<section class="panel">
    <form class="filter-grid" method="get" action="<?= e(url('/forms')) ?>">
        <label class="field"><span>Search forms</span><input type="search" name="search" maxlength="100" value="<?= e($search) ?>" placeholder="Order number or coordinator"></label>
        <div class="page-actions"><button class="primary-button" type="submit">Search</button><a class="ghost-button" href="<?= e(url('/forms')) ?>">Reset</a></div>
    </form>
    <p class="muted">Issued details are read-only. Rescheduling an unsigned form creates a replacement order.</p>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Order number</th><th>Operating date</th><th>Coordinator</th><th>Issued by</th><th>Return assigned to</th><th>Signed copy</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($forms as $form): ?>
                <tr>
                    <td><a href="<?= e(url('/forms/' . $form['id'])) ?>"><?= e($form['order_number']) ?></a></td>
                    <td><?= e($form['operating_date']) ?></td><td><?= e($form['coordinator_name'] ?: 'Left blank') ?></td>
                    <td><?= e($form['issuer_name']) ?></td><td><?= e($form['recipient_name'] ?: 'Issuer handles return') ?></td>
                    <td><span class="status-pill <?= $form['signed_confirmed_at'] ? 'status-approved' : 'status-pending' ?>"><?= !empty($form['superseded_by']) ? 'Rescheduled' : ($form['signed_confirmed_at'] ? 'Confirmed' : ((int) $form['signed_count'] > 0 ? 'Returned · needs review' : 'Awaiting signed copy')) ?></span></td>
                    <td><div class="page-actions"><a class="ghost-button" href="<?= e(url('/forms/' . $form['id'])) ?>">View</a><?php if (empty($form['superseded_by'])): ?><a class="ghost-button" href="<?= e(url('/forms/' . $form['id'] . '/pdf')) ?>">PDF</a><?php endif; ?></div></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($forms === []): ?><tr><td colspan="7" class="empty-state">No operating forms found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="page-actions">
        <span class="muted"><?= number_format($total) ?> forms · Page <?= number_format($page) ?></span>
        <?php if ($page > 1): ?><a class="ghost-button" href="<?= e(url('/forms?' . http_build_query(['search' => $search, 'page' => $page - 1]))) ?>">Previous</a><?php endif; ?>
        <?php if ($page * 50 < $total): ?><a class="ghost-button" href="<?= e(url('/forms?' . http_build_query(['search' => $search, 'page' => $page + 1]))) ?>">Next</a><?php endif; ?>
    </div>
</section>
