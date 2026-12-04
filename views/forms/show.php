<?php $values = operation_form_print_values($form); ?>
<section class="page-head no-print">
    <div class="page-head-copy">
        <img class="operation-form-heading-logo" src="<?= e(kona_official_logo_url()) ?>" alt="KONA Jeddah Marine Sports Club">
        <p class="eyebrow">Forms · DJ Operating Form</p><h3 class="page-head-title"><?= e($form['order_number']) ?></h3>
    </div>
    <div class="page-actions">
        <a class="ghost-button" href="<?= e(url('/forms')) ?>"><?= ui_icon('back') ?><span>All forms</span></a>
        <a class="ghost-button" href="<?= e(url('/forms/' . $form['id'] . '/download')) ?>"><?= ui_icon('export') ?><span>Download Word</span></a>
        <?php if (empty($form['superseded_by'])): ?>
            <a class="primary-button" href="<?= e(url('/forms/' . $form['id'] . '/pdf')) ?>" <?= query('download') === '1' ? 'data-operation-form-download' : '' ?>><?= ui_icon('export') ?><span>Download PDF to Sign</span></a>
            <button class="ghost-button" type="button" data-operation-form-print><?= ui_icon('document') ?><span>Print</span></button>
        <?php endif; ?>
    </div>
</section>
<section class="panel no-print">
    <div class="field-row">
        <label class="field"><span>Order number (locked)</span><input value="<?= e($form['order_number']) ?>" readonly class="operation-form-locked"></label>
        <label class="field"><span>Operating date (locked)</span><input type="date" value="<?= e($form['operating_date']) ?>" readonly class="operation-form-locked"></label>
    </div>
    <p class="muted">Issued by <?= e($form['issuer_name']) ?> · <?= e($form['created_at']) ?>. <?= $form['recipient_name'] ? 'Return assigned to ' . e($form['recipient_name']) . '.' : 'The issuer handles the signed return.' ?></p>
    <?php if (!empty($form['superseded_by'])): ?>
        <p>This order was rescheduled. <a href="<?= e(url('/forms/' . $form['superseded_by'])) ?>">Open the replacement order</a> to print and sign.</p>
    <?php elseif ($documents === [] && operation_form_can_manage($form)): ?>
        <details><summary>Reschedule</summary>
            <form class="stack-form" method="post" action="<?= e(url('/forms/' . $form['id'] . '/reschedule')) ?>">
                <?= csrf_field() ?>
                <label class="field"><span>New operating date</span><input type="date" name="operating_date" min="2000-01-01" max="2099-12-31" required></label>
                <p class="muted">Issues a new order with the same details and assignee. The old order is kept for reference only.</p>
                <button class="ghost-button" type="submit">Issue Replacement</button>
            </form>
        </details>
    <?php endif; ?>
</section>
<?php if (empty($form['superseded_by'])): ?>
<?php // shortcut: one fixed template version; add versioned assets before introducing another form design. ?>
<div class="operation-form-pages" aria-label="Operating form print preview">
    <figure class="operation-form-sheet" dir="rtl">
        <img src="<?= e(asset_url('images/forms/dj-operating-1.png')) ?>" alt="Page 1: Arabic DJ operating instructions and agreement" width="1414" height="2000">
        <img class="operation-form-sheet-logo" src="<?= e(kona_official_logo_url()) ?>" alt="KONA Jeddah Marine Sports Club">
        <?php foreach ($values as $key => $value): ?>
            <span class="operation-form-value operation-form-value-<?= e($key) ?>" dir="auto"><?= e($value) ?></span>
        <?php endforeach; ?>
    </figure>
    <figure class="operation-form-sheet">
        <img src="<?= e(asset_url('images/forms/dj-operating-2.png')) ?>" alt="Page 2: equipment condition checklist, handwritten signatures, and receipt / delivery times" width="1414" height="2000">
        <img class="operation-form-sheet-logo" src="<?= e(kona_official_logo_url()) ?>" alt="KONA Jeddah Marine Sports Club">
    </figure>
</div>
<?php endif; ?>
<section class="panel no-print">
    <div class="section-head"><div><p class="eyebrow">Signed return</p><h4>Signed copies</h4></div></div>
    <?php if (operation_form_can_upload($form)): ?>
        <form class="stack-form" method="post" enctype="multipart/form-data" action="<?= e(url('/forms/' . $form['id'] . '/signed')) ?>">
            <?= csrf_field() ?>
            <label class="field"><span>Upload the completed, signed form</span><input type="file" name="signed_copy" accept="application/pdf,image/jpeg,image/png,image/webp" required><small>PDF, JPG, PNG, or WebP, up to 15 MB. Previous signed copies are kept.</small></label>
            <div class="page-actions"><button class="primary-button" type="submit">Submit Signed Copy</button></div>
        </form>
    <?php endif; ?>
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Signed copy</th><th>Uploaded by</th><th>Uploaded at</th><th>Review</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($documents as $index => $document): ?>
            <?php $documentUrl = url('/forms/' . $form['id'] . '/documents/' . $document['id']); ?>
            <tr><td><?= e($document['original_filename']) ?></td><td><?= e($document['uploader_name']) ?></td><td><?= e($document['created_at']) ?></td>
                <td><?= $document['confirmed_at'] ? e('Confirmed by ' . ($document['confirmer_name'] ?? 'former user') . ' · ' . $document['confirmed_at']) : 'Not confirmed' ?></td>
                <td><div class="page-actions"><a class="ghost-button" href="<?= e($documentUrl) ?>" target="_blank" rel="noopener">View / Print</a><a class="ghost-button" href="<?= e($documentUrl . '?download=1') ?>">Download</a>
                    <?php if ($index === 0 && !$document['confirmed_at'] && operation_form_can_manage($form)): ?>
                        <form method="post" action="<?= e($documentUrl . '/confirm') ?>"><?= csrf_field() ?><button class="primary-button" type="submit">Confirm Signed Copy</button></form>
                    <?php endif; ?>
                </div></td></tr>
        <?php endforeach; ?>
        <?php if ($documents === []): ?><tr><td colspan="5" class="empty-state"><?= empty($form['superseded_by']) ? 'Awaiting signed copy.' : 'Replaced before signing.' ?></td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
