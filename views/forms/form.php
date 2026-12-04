<section class="page-head">
    <div class="page-head-copy">
        <img class="operation-form-heading-logo" src="<?= e(kona_official_logo_url()) ?>" alt="KONA Jeddah Marine Sports Club">
        <p class="eyebrow">Forms</p><h3 class="page-head-title">Issue DJ Operating Form</h3>
    </div>
    <a class="ghost-button" href="<?= e(url('/forms')) ?>"><?= ui_icon('back') ?><span>Back</span></a>
</section>
<section class="panel operation-form-editor">
    <p>Only the first section is filled digitally. Leave optional fields empty to complete them by hand. The equipment checks, notes, and signatures stay blank.</p>
    <form class="stack-form" method="post" action="<?= e(url('/forms/create')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="submission_token" value="<?= e($submissionToken) ?>">
        <div class="field-row">
            <label class="field"><span>رقم أمر التشغيل · Order number</span><input value="Assigned automatically when saved" disabled><small>System-generated and cannot be edited.</small></label>
            <label class="field"><span>تاريخ التشغيل · Operating date</span><input type="date" name="operating_date" min="2000-01-01" max="2099-12-31" required value="<?= e((string) old('operating_date', date('Y-m-d'))) ?>"><small>Defaults to today. This date is locked after saving.</small></label>
        </div>
        <div class="field-row">
            <label class="field"><span>اسم المنسق · Coordinator name</span><input name="coordinator_name" maxlength="80" dir="auto" value="<?= e((string) old('coordinator_name', '')) ?>" placeholder="Optional"></label>
            <label class="field"><span>رقم الهوية / الإقامة · ID / Iqama</span><input name="identity_number" maxlength="40" dir="auto" value="<?= e((string) old('identity_number', '')) ?>" placeholder="Optional"></label>
        </div>
        <div class="field-row">
            <label class="field"><span>من · Operating time from</span><input type="time" name="time_from" value="<?= e((string) old('time_from', '')) ?>"></label>
            <label class="field"><span>إلى · Operating time to</span><input type="time" name="time_to" value="<?= e((string) old('time_to', '')) ?>"></label>
        </div>
        <label class="field"><span>المقابل اليومي · Daily rate</span><input type="number" name="daily_rate" min="0" max="99999999.99" step="0.01" value="<?= e((string) old('daily_rate', '')) ?>" placeholder="Optional"></label>
        <label class="field"><span>Responsible for signing and returning (optional, not printed)</span>
            <select name="recipient_user_id" data-combobox-select data-combobox-class="filter-search-combobox" data-combobox-placeholder="Search employee">
                <option value="">I will upload the signed copy</option>
                <?php foreach ($recipients as $recipient): ?>
                    <option value="<?= (int) $recipient['id'] ?>" <?= selected((string) $recipient['id'], (string) old('recipient_user_id', '')) ?>><?= e($recipient['name'] . ' · ' . $recipient['email']) ?></option>
                <?php endforeach; ?>
            </select>
            <small>Pick an admin or employee with Forms access. Assignment gives an admin access to this order, not other people's forms.</small>
        </label>
        <div class="page-actions"><button class="primary-button" type="submit"><?= ui_icon('export') ?><span>Save & Download PDF</span></button></div>
    </form>
</section>
