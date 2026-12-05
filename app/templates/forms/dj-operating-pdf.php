<?php
$field = static function (string $label, string $key) use ($values): void {
    $value = $values[$key];
    $latin = !preg_match('/\p{Arabic}/u', $value);
    ?>
    <strong><?= e($label) ?></strong><?php if ($value !== ''): ?>&nbsp;
        <?php if ($latin): ?><bdo dir="ltr"><?= e($value) ?></bdo><?php else: ?><?= e($value) ?><?php endif; ?>
    <?php endif; ?>
<?php };
?>
<style>
body { color: #202020; font-size: 11pt; line-height: 1.4; }
table { width: 100%; border-collapse: collapse; }
h1 { font-size: 18pt; text-align: center; margin: 0 0 4mm; }
h2 { font-size: 12pt; margin: 3mm 0 2mm; color: #fff; background: #202020; padding: .7mm 1.5mm; }
h3 { font-size: 11pt; margin: 2mm 0 1mm; }
p { margin: 0 0 1.6mm; }
ol { margin: 0 0 1mm; padding-right: 6mm; }
li { margin-bottom: 1.5mm; }
.fields td { border: .2mm solid #bdbdbd; height: 7mm; padding: 2mm; vertical-align: middle; font-size: 10.5pt; }
.guide { font-size: 10.5pt; line-height: 1.35; }
.note { margin: 2mm 0; color: #555; font-size: 9pt; }
.equipment th { background: #202020; color: #fff; text-align: center; }
.equipment th, .equipment td, .signatures td { border: .2mm solid #bdbdbd; padding: 3mm; }
.equipment td { vertical-align: middle; }
.check { line-height: 1.7; }
.notes { font-size: 10pt; }
.signatures td { width: 50%; vertical-align: top; height: 20mm; font-weight: bold; }
</style>
<div dir="rtl">
    <h1>أمر تشغيل يومي لمنسق الموسيقى (<span dir="ltr">DJ</span>)</h1>
    <table class="fields" dir="rtl">
        <tr><td colspan="2" width="50%"><?php $field('رقم أمر التشغيل:', 'order'); ?></td><td width="50%"><?php $field('تاريخ التشغيل:', 'date'); ?></td></tr>
        <tr><td colspan="2"><?php $field('اسم المنسق:', 'coordinator'); ?></td><td><?php $field('رقم الهوية / الإقامة:', 'identity'); ?></td></tr>
        <tr><td width="25%"><?php $field('ساعات التشغيل: من', 'from'); ?></td><td width="25%"><?php $field('إلى', 'to'); ?></td><td><?php $field('المقابل اليومي:', 'rate'); ?></td></tr>
    </table>
    <h2>١. تقديم الخدمة</h2>
    <p>تشمل خدمة تنسيق الموسيقى اختيار وتشغيل المقاطع الموسيقية المناسبة لأجواء نادي كونا والفعالية، وتنسيقها طوال فترة التشغيل، مع متابعة مستوى الصوت وجودته باستخدام معدات الصوت المتوفرة في النادي.</p>
    <h2>٢. نطاق التشغيل</h2>
    <p>يُكلَّف منسق الموسيقى باختيار وتشغيل الموسيقى في نادي كونا خلال الفترة المحددة أعلاه، وفق برنامج الفعالية وتعليمات مسؤول التشغيل بالنادي. ويوفر النادي السماعات ومعدات الصوت اللازمة وفق بيان الاستلام والتسليم أدناه.</p>
    <h2>٣. تعليمات استخدام السماعات ومعدات الصوت</h2>
    <p><strong>يلتزم منسق الموسيقى بالتعليمات الآتية طوال فترة التشغيل:</strong></p>
    <ol dir="rtl">
        <li>فحص الحالة الظاهرة للسماعات والأجهزة والكابلات قبل التشغيل، وتسجيل أي ملاحظات في بيان الاستلام وإبلاغ مسؤول التشغيل بها.</li>
        <li>الالتزام بمستوى الصوت بحد أقصى <span class="latin" dir="ltr">60%</span>، وخفض مستوى الإشارة عند ظهور مؤشر الحمل الزائد (<span class="latin" dir="ltr">CLIP</span>) أو سماع تشويش.</li>
        <li>عدم تغيير التوصيلات أو إعدادات النظام، أو توصيل أجهزة إضافية، إلا بعد موافقة مسؤول التشغيل.</li>
        <li>حماية الأجهزة من السوائل والرطوبة، وعدم وضع المشروبات بجوارها أو تغطية فتحات التهوية.</li>
        <li>عند حدوث عطل أو ظهور رائحة احتراق، يوقف استخدام الجهاز فورًا ويبلغ مسؤول التشغيل، دون محاولة فتح الجهاز أو إصلاحه.</li>
        <li>عند انتهاء التشغيل، إيقاف الأجهزة وفق تعليمات مسؤول التشغيل وتسليم المعدات وملحقاتها إليه، مع تسجيل أي ملاحظات في بيان التسليم.</li>
    </ol>
</div>
<pagebreak />
<div class="guide" dir="rtl">
    <h2 style="margin-top:0">٤. دليل تشغيل السماعات ومعدات الصوت (<span dir="ltr">Yamaha DZR315</span>)</h2>
    <h3>أولًا: قبل التشغيل</h3>
    <ol dir="rtl">
        <li>فحص السماعات والكابلات ومقابس الكهرباء والتأكد من سلامتها وجفافها، وتسجيل أي تلف قبل بدء التشغيل.</li>
        <li>خفض مستوى الصوت الرئيسي (<span class="latin" dir="ltr">MASTER</span>) في جهاز التحكم أو الميكسر إلى أدنى مستوى قبل التشغيل.</li>
        <li>التأكد من التوصيلات المعتمدة بواسطة مسؤول التشغيل، وعدم توصيل أو فصل كابلات الصوت أثناء تشغيل السماعات.</li>
        <li>تشغيل مصدر الصوت والميكسر أولًا، ثم تشغيل السماعات أخيرًا، واختبار الصوت تدريجيًا بمستوى منخفض.</li>
    </ol>
    <h3>ثانيًا: أثناء التشغيل</h3>
    <ol dir="rtl" start="5">
        <li>رفع الصوت تدريجيًا مع الالتزام بالحد الأقصى المعتمد من النادي (<span class="latin" dir="ltr">60%</span>)، وعدم تجاوز إعدادات النظام المحددة من مسؤول التشغيل.</li>
        <li>مراقبة مؤشر <span class="latin" dir="ltr">CLIP</span> في الميكسر ومؤشر <span class="latin" dir="ltr">LIMIT</span> في السماعات؛ عند ظهور حمل زائد أو تشويش، خفض مستوى الإشارة فورًا، وعدم الاستمرار عند إضاءة المؤشر بشكل مستمر.</li>
        <li>عدم تعديل إعدادات السماعة الداخلية أو إعدادات الحماية ومعالجة الصوت (<span class="latin" dir="ltr">DSP</span>)، أو زيادة الجهير بشكل مفرط، دون موافقة مسؤول التشغيل.</li>
        <li>حماية السماعات من الماء والرطوبة ورذاذ البحر، وإبقاء فتحات التهوية مكشوفة. عند ظهور رائحة احتراق أو صوت غير طبيعي أو عطل، إيقاف الاستخدام وإبلاغ مسؤول التشغيل فورًا.</li>
    </ol>
    <h3>ثالثًا: عند انتهاء التشغيل</h3>
    <ol dir="rtl" start="9">
        <li>إيقاف الموسيقى وخفض مستوى الصوت الرئيسي إلى أدنى مستوى.</li>
        <li>إطفاء السماعات أولًا، ثم إطفاء الميكسر ومصدر الصوت. فصل الكابلات بعد إطفاء الأجهزة، وفق تعليمات مسؤول التشغيل.</li>
        <li>تسليم المعدات وملحقاتها إلى مسؤول التشغيل وتسجيل أي ملاحظات أو أعطال في بيان التسليم.</li>
    </ol>
    <div class="note">
        <p><strong>ملاحظة:</strong> حد <span class="latin" dir="ltr">60%</span> هو ضابط تشغيلي خاص بالنادي وليس مقياسًا لقدرة السماعة أو ضمانًا ضد التلف. تُعتمد نقطة ضبطه على جهاز التحكم من مسؤول التشغيل.</p>
        <p><strong>مرجع فني:</strong> دليل استخدام <span class="latin" dir="ltr">Yamaha DZR Series</span>. يُراجع دليل التشغيل مع مسؤول التشغيل قبل اعتماده.</p>
    </div>
    <h2>٥. التعهد بالمحافظة على المعدات</h2>
    <p>أقرّ باستلام المعدات المبينة أدناه بالحالة الموضحة عند الاستلام، وأتعهد بالمحافظة عليها واستخدامها وفق تعليمات التشغيل، وعدم نقلها أو تسليمها للغير دون إذن مسؤول التشغيل. كما ألتزم بإبلاغه فورًا عن أي عطل أو تلف، وتسليم المعدات إليه عند انتهاء التشغيل بالحالة التي تسلمتها بها، مع مراعاة الاستهلاك المعتاد.</p>
    <h2>٦. تلف المعدات</h2>
    <p>إذا ثبت أن التلف نتج عن إهمالي أو سوء استخدامي أو مخالفتي لتعليمات التشغيل، أتحمل تكلفة الإصلاح الفعلية واللازمة بعد توثيق التلف وسببه وإثبات التكلفة بمستند. ويجوز خصم المبلغ من مستحقاتي بعد إشعاري بسبب الخصم وقيمته. ويُستثنى من ذلك العطل السابق للاستلام، والتلف الناتج عن الغير أو القوة القاهرة.</p>
</div>
<pagebreak />
<div dir="rtl">
    <h1>بيان معدات تنسيق الموسيقى لنادي كونا</h1>
    <table class="equipment" dir="rtl">
        <thead><tr><th width="27%">النوع</th><th width="7%">العدد</th><th width="33%">الحالة عند الاستلام<br>(منسق الموسيقى)</th><th width="33%">الحالة عند التسليم<br>(مسؤول التشغيل)</th></tr></thead>
        <tbody>
        <?php foreach ([['<span dir="ltr">Yamaha DZR315</span><br>سماعات نشطة', 8], ['كابل صوت <span dir="ltr">XLR</span>', 2]] as [$label, $quantity]): ?>
            <tr>
                <td style="text-align:center;height:38mm"><?= $label ?></td>
                <td style="text-align:center"><?= $quantity ?></td>
                <?php for ($side = 0; $side < 2; $side++): ?>
                    <td><div class="check">□ سليم<br>□ تالف<br>□ أخرى</div><p class="notes"><strong>ملاحظات:</strong><br>________________________</p></td>
                <?php endfor; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <h2>الاستلام والتسليم والتوقيعات</h2>
    <table class="signatures" dir="rtl">
        <tr><td style="height:33mm">توقيع منسق الموسيقى (<span dir="ltr">DJ</span>):</td><td>توقيع مسؤول التشغيل:</td></tr>
        <tr><td>وقت استلام المعدات:</td><td>وقت تسليم المعدات للمنسق:</td></tr>
        <tr><td>وقت إعادة المعدات:</td><td>وقت استلام المعدات من المنسق:</td></tr>
    </table>
</div>
