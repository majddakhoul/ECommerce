# دليل المشروع وخطوات كل طلب

[Repository](../README.md) · [Documentation index](README.md) · [Environment setup](environment-setup.md) · [Environments](environments.md) · [Tools reference](tools-reference.md) · [Testing guide](testing-guide.md) · [Ideas and design](ideas-and-design.md) · [Requirement 1](requirement-1.md) · [Requirements 2 and 3](requirement-2-3.md) · [Requirement 4](requirement-4.md) · [Requirement 5](requirement-5.md) · [Requirement 6](requirement-6.md) · [Commands](commands.md) · [Results](results.md) · [Troubleshooting](troubleshooting.md) · [Complete reference](complete-reference.md)

هذا الدليل مكتوب لمن يريد أن يفهم المشروع ثم يشغّل كل طلب بنفسه. أوله شرح المشروع بالكامل، وبعده خطوات كل طلب بالترتيب. الأوامر الدقيقة مكتوبة في صفحة كل طلب، وأضع رابطها تحت كل قسم.

## ما هو المشروع

متجر إلكتروني بنيناه على ست مراحل. كل مرحلة تُبقي ما قبلها يعمل وتضيف شيئاً جديداً، ولذلك كل مجلد `FReq_0x` نسخة كاملة تعمل وحدها.

| المرحلة | ماذا أُضيف | بكلمات بسيطة |
| --- | --- | --- |
| 1 | واجهة برمجية بـ Laravel وتطبيق Flutter | تسجيل الدخول، المنتجات، السلة، الطلبات، الأدوار والأمان |
| 2 | خدمة المخزون بلغة Go | المخزون صار خدمة مستقلة يكلّمها Laravel عبر gRPC، فلا يُباع أكثر مما هو موجود |
| 3 | الأداء والتخزين المؤقت | جعلنا القراءة أسرع، وقسنا الفرق بالأرقام |
| 4 | الطوابير والتحديث الفوري | الأعمال البطيئة (مثل البريد) تجري في الخلفية عبر RabbitMQ، والمتصفح يرى التغيير فوراً عبر WebSocket، مع واجهة React |
| 5 | التوسّع | ثلاث نسخ من التطبيق خلف nginx، وثلاثة عمال للطوابير، وRedis يجعلها كلها متفقة |
| 6 | المراقبة | أرقام ولوحة Grafana وثلاثة تنبيهات وسجلات يمكن تتبّع طلب واحد فيها، مع إخفاء الأسرار |

الصورة الكاملة: العميل (Flutter أو React) يكلّم Laravel. Laravel يحفظ في MySQL، ويسأل خدمة المخزون عن الكميات، ويضع الأعمال البطيئة في RabbitMQ، ويبثّ التغييرات عبر Reverb. من المرحلة الخامسة يقف nginx أمام ثلاث نسخ من Laravel. من السادسة تُراقَب كل الأجزاء بـ Prometheus وGrafana وLoki. الشرح الأعمق في [ideas-and-design.md](ideas-and-design.md).

## قبل أي شيء

1. ثبّت الأدوات حسب [environment-setup.md](environment-setup.md). لمسار Docker يكفي Git وDocker Desktop.
2. شغّل مجلداً واحداً في كل مرة. بعض المجلدات تستخدم المنافذ نفسها، والجدول في [environment-setup.md](environment-setup.md#ports-used-by-each-stack). أوقف ما يعمل بـ `docker compose down` قبل أن تبدأ غيره.
3. في كل مجلد انسخ `.env.example` إلى `.env` واملأ الأسرار الفارغة. لا ترفع ملف `.env` إلى GitHub أبداً.
4. أنشئ قيمة سرية عشوائية بهذا الأمر:

```powershell
docker run --rm php:8.3-cli php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
```

الحسابات التجريبية في كل المراحل: `admin@example.com` و`user@example.com`، وكلمة المرور `password`.

## الطلب الأول: الواجهة البرمجية وتطبيق الموبايل

**الهدف:** واجهة آمنة لإدارة المستخدمين والمنتجات والسلة والطلبات.

1. ادخل إلى `FReq_01/ECBackend`.
2. انسخ ملف البيئة: `Copy-Item .env.example .env`
3. شغّل: `docker compose up --build`
4. افتح `http://localhost:8000` للواجهة البرمجية، و`http://localhost:8080` لإدارة قاعدة البيانات.
5. للاختبار استورد `Requirement-1-v1.postman_collection.json` من مجلد `postman` وجرّب: تسجيل الدخول، المنتجات، السلة، إتمام الطلب.
6. لتطبيق الموبايل شغّل Flutter من `FReq_01/ECFrontend` على محاكي أندرويد.
7. لتشغيل الاختبارات الآلية: `php artisan test` داخل `ECBackend`.

التفاصيل: [requirement-1.md](requirement-1.md).

## الطلبان الثاني والثالث: خدمة المخزون والأداء

**الهدف:** خدمة مخزون مستقلة بلغة Go (الطلب 2)، وتسريع القراءة مع إثبات ذلك بالأرقام (الطلب 3).

1. ادخل إلى `FReq_02_03`، وانسخ `.env.example` إلى `.env` واملأ الأسرار.
2. شغّل `docker compose up --build`.
3. جرّب `/api/v2` للتأكد أن الطلب لا يتجاوز المخزون. المجموعة `Requirement-2-v2` في Postman فيها خطوات: إنشاء منتج مخزونه 1، طلب أكثر من المتاح (يرفض)، طلب الوحدة الأخيرة (ينجح)، ثم طلب آخر (يرفض).
4. جرّب `/api/v3` وقارنه بـ `/api/v2` بمجموعة `Requirement-3-v3`. مجلد "Performance lab" فيه تشغيل الميزات وإيقافها وقياس الفرق.
5. لإثبات عدم البيع الزائد تحت الضغط شغّل سيناريو k6 المسمى `race.js` كما في الصفحة.
6. اسجّل أرقامك في `PERFORMANCE.md` من مجلد الطلب.

التفاصيل: [requirement-2-3.md](requirement-2-3.md).

## الطلب الرابع: الطوابير والتحديث الفوري

**الهدف:** مساران لنفس الواجهة، `sync` بلا طوابير و`async` معها، وتحديث فوري في المتصفح.

1. ادخل إلى `FReq_04`، وانسخ `.env.example` إلى `.env` واملأ الأسرار الأربعة (`APP_KEY` و`JWT_SECRET` و`REVERB_APP_KEY` و`REVERB_APP_SECRET`).
2. شغّل `docker compose up --build`.
3. افتح العميل على `http://localhost:5173` وسجّل الدخول. افتح نافذتين، واحدة مدير وواحدة مستخدم، وأجرِ طلباً من الثانية: يجب أن يراه المدير فوراً.
4. استخدم `/api/v4/sync` و`/api/v4/async` في Postman، وقارن زمن الاستجابة. السكربت `loadtest/orders.js` يفعل ذلك بالأرقام.
5. لتتأكد أن الطوابير تعمل افتح RabbitMQ على `http://localhost:15672` (guest, guest) وانظر إلى الطابورين `emails` و`broadcasts`.
6. جرّب سيناريوهات الأعطال الستة في [reliability.md](../FReq_04/docs/reliability.md): إيقاف عامل، قتله، إعادة المحاولة، رسالة تالفة، تكرار، انقطاع الوسيط.

التفاصيل: [requirement-4.md](requirement-4.md).

## الطلب الخامس: التوسّع وتوزيع الحمل

**الهدف:** ثلاث نسخ من التطبيق وثلاثة عمال خلف nginx، وإثبات أن الحمل يتوزع وأن الأمور تبقى صحيحة.

1. ادخل إلى `FReq_05`، وانسخ `.env.example` إلى `.env` واملأ الأسرار.
2. شغّل `docker compose up --build`، وانتظر حتى تصبح كل الحاويات سليمة. أول بناء بطيء لأنه يترجم إضافة gRPC.
3. افحص التوزيع: كرّر طلباً على `http://localhost:8000/api/v5/async/products` وانظر إلى الترويسة `X-Served-By`، يجب أن تتناوب `app1` و`app2` و`app3`.
4. أثبت التوزيع بالأرقام: `docker compose --profile tools run --rm k6 run /scripts/scale.js` (500 طلب خلال دقيقتين، يُطبع عدد كل نسخة).
5. أثبت أن السلة واحدة على كل النسخ بـ `cart.js`.
6. أثبت أن الرسالة لا تصل مرتين مع ثلاثة عمال: شغّل المكدس مع `--profile mail` و`MAIL_MAILER=smtp` ثم `mail.js` وراجع Mailpit على `http://localhost:8025`.
7. أثبت أن النظام يصمد: `.\loadtest\failover.ps1` يوقف `app2` أثناء الحمل ثم يعيده.
8. استورد `Requirement-5-v5.postman_collection.json` (مساراته `/api/v5`).

التفاصيل: [requirement-5.md](requirement-5.md).

## الطلب السادس: المراقبة والتنبيهات والسجلات

**الهدف:** أن تعرف حال النظام من لوحة واحدة، وتصلك تنبيهات، وتتتبّع أي طلب بمعرّف واحد.

1. ادخل إلى `FReq_06`، وانسخ `.env.example` إلى `.env` واملأ الأسرار الأربعة. تنبيهات الإيميل تصل تلقائياً إلى Mailpit على `http://localhost:8025` دون أي إعداد إضافي، وإيميلات الطلبات تصل إليه أيضاً. وإن أردت Gmail حقيقياً فاملأ `ALERT_SMTP_HOST` و`ALERT_SMTP_REQUIRE_TLS` و`ALERT_SMTP_USER` و`ALERT_SMTP_PASSWORD` (كلمة مرور تطبيق جديدة من حساب Google) و`ALERT_EMAIL_TO`. وفي كل الأحوال يصل التنبيه إلى السجل وصفحة الأدمن.
2. شغّل `docker compose up --build -d`.
3. افتح Grafana على `http://localhost:3000` (admin / admin). ستجد لوحة "Is the system OK?" وفيها الأقسام الأربعة المطلوبة.
4. **البرهان الأول (الحمل):** `.\scripts\proof-1-load-and-dashboard.ps1` وراقب اللوحة تتحرك.
5. **البرهان الثاني (التنبيه):** `.\scripts\proof-2-trigger-down-alert.ps1` يوقف `app2`، فيظهر التنبيه في صفحة الأدمن `http://localhost:5173/admin/alerts` وفي السجل وفي البريد إن ضبطته. ثم يعيد التشغيل.
6. **البرهان الثالث (التتبّع):** `.\scripts\proof-3-trace-one-request.ps1` يضع طلباً بمعرّف معيّن ويعرض كل سطر سجل خاص به من nginx حتى العامل.
7. **البرهان الرابع (الأسرار):** `.\scripts\proof-4-no-secrets-in-logs.ps1` يتأكد أن كلمة المرور والرمز لا يظهران في السجلات.
8. قبلها شغّل `Set-ExecutionPolicy -Scope Process -ExecutionPolicy Bypass` مرة واحدة في نافذة PowerShell.
9. استورد `Requirement-6-v6.postman_collection.json`، واضبط `alertToken` بقيمة `ALERT_WEBHOOK_TOKEN`.

التفاصيل: [requirement-6.md](requirement-6.md) والوثائق في [FReq_06/docs](../FReq_06/docs/README.md). شُغّلت هذه الخطوات على Docker Desktop ونجحت البراهين الأربعة، وسجل التشغيل الكامل في [run-log.md](../FReq_06/docs/run-log.md). إن فشلت خطوة فاقرأ [troubleshooting.md](../FReq_06/docs/troubleshooting.md#requirement-6) وأخبرني.

## ماذا بعد

- ما قيس وما لم يُقَس: [results.md](results.md).
- أي مشكلة: [troubleshooting.md](troubleshooting.md).
