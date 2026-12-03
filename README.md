# Laravel API

مشروع مبني على **Laravel 12** لتوفير API للمصادقة وإدارة المستخدمين والأدوار والصلاحيات. يستخدم **Laravel Sanctum** للتوكنات، و**Spatie Laravel Permission** لإدارة الوصول، و**Redis** لكاش صلاحيات المستخدم.

التوثيق أدناه يصف الكود الموجود حالياً، بما فيه الأجزاء التي تحتاج إلى استكمال.

## المحتويات

- [التقنيات والمزايا](#التقنيات-والمزايا)
- [متطلبات التشغيل](#متطلبات-التشغيل)
- [التثبيت والتشغيل المحلي](#التثبيت-والتشغيل-المحلي)
- [إعدادات البيئة](#إعدادات-البيئة)
- [قواعد البيانات وملفات Migration](#قواعد-البيانات-وملفات-migration)
- [استخدام API](#استخدام-api)
- [المصادقة والتحقق](#المصادقة-والتحقق)
- [إدارة الأدوار والصلاحيات](#إدارة-الأدوار-والصلاحيات)
- [كاش الصلاحيات](#كاش-الصلاحيات)
- [الاختبارات](#الاختبارات)
- [هيكل المشروع](#هيكل-المشروع)
- [مشكلات تشغيل شائعة](#مشكلات-تشغيل-شائعة)

## التقنيات والمزايا

| المكوّن | الاستخدام |
| --- | --- |
| PHP `^8.2` وLaravel `^12.0` | التطبيق وواجهات API |
| Laravel Sanctum `^4.0` | إصدار توكنات الوصول وإلغاؤها |
| Spatie Laravel Permission `^6.25` | الأدوار والصلاحيات وفحص الوصول |
| Redis | تخزين صلاحيات كل مستخدم مؤقتاً |
| PHPUnit | اختبارات المصادقة وإصدارات API وإدارة الصلاحيات |
| Vite 7 وTailwind CSS 4 | بناء أصول الواجهة |

يشمل التطبيق التسجيل وتسجيل الدخول بالبريد أو اسم المستخدم أو الهاتف، والتحقق من البريد، واستعادة كلمة المرور عبر OTP، وإدارة توكنات الأجهزة. توجد حزمة Laravel Reverb وإعداداتها، لكن البث الافتراضي يستخدم `log`، وتشغيل Reverb ليس مطلوباً لتجربة API الحالية.

## متطلبات التشغيل

- PHP متوافق مع قيد `^8.2` في [composer.json](composer.json)، مع إضافات Laravel وPDO الخاصة بقاعدة البيانات المستخدمة.
- Composer لتثبيت حزم PHP.
- SQLite للتشغيل الافتراضي، أو MySQL أو MariaDB أو SQL Server مع إعداد الاتصال المناسب.
- خادم Redis وإضافة PHP `redis` عند استخدام الإعداد الافتراضي `REDIS_CLIENT=phpredis`.
- Node.js بإصدار متوافق مع Vite 7 وnpm عند بناء أصول الواجهة أو استخدام `composer dev`.

يمكن تشغيل خادم API وحده عبر `php artisan serve` دون بناء أصول الواجهة.

## التثبيت والتشغيل المحلي

نفّذ الأوامر التالية من مجلد المشروع:

```shell
composer install
php -r "file_exists('.env') || copy('.env.example', '.env');"
php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
```

عدّل `.env` حسب بيئتك. للتشغيل باستخدام SQLite والإعدادات الافتراضية:

```dotenv
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=sqlite

CACHE_STORE=database
QUEUE_CONNECTION=database
SESSION_DRIVER=database

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=null
PERMISSION_USER_CACHE_STORE=redis
PERMISSION_USER_CACHE_TTL_HOURS=10

MAIL_MAILER=log
```

ثم أنشئ الجداول وشغّل بيانات التطوير وخادم التطبيق:

```shell
php artisan migrate
php artisan db:seed
php artisan serve
```

أمر `db:seed` ينشئ الأدوار والصلاحيات وحساب تطوير بدور `super-admin`:

| الحقل | القيمة |
| --- | --- |
| البريد | `test@example.com` |
| كلمة المرور | `password` |

هذا الحساب مخصص للتطوير المحلي. ينشئ `DatabaseSeeder` المستخدم من جديد عند كل تشغيل، لذلك لا يُفترض أن تكرار تشغيله آمن من تعارض البريد. لإنشاء الأدوار والصلاحيات فقط، استخدم:

```shell
php artisan db:seed --class=RolesAndPermissionsSeeder
```

جرّب فحص حالة API:

```shell
curl http://127.0.0.1:8000/api/v1/status
```

الاستجابة المتوقعة:

```json
{
  "status": "ok",
  "version": "v1"
}
```

### أصول الواجهة وأوامر التطوير

```shell
npm install
npm run build
```

بعد تثبيت الحزم، يشغّل الأمر التالي خادم Laravel ومستمع الطوابير وعارض السجلات وVite معاً:

```shell
composer dev
```

يتوفر أيضاً `composer setup` لتثبيت الحزم وإنشاء `.env` إن لم يكن موجوداً وتوليد المفتاح وتنفيذ migrations وبناء الأصول. يعيد توليد `APP_KEY` حتى عند وجود ملف `.env`، ولا يشغّل seeders أو يضبط اتصال Redis؛ استخدم خطوات التثبيت اليدوية لضبط البيئة أولاً.

## إعدادات البيئة

| المتغير | الافتراضي | الوظيفة |
| --- | --- | --- |
| `APP_URL` | `http://localhost` | عنوان التطبيق المستخدم في توليد الروابط، ومنها روابط تحقق البريد |
| `DB_CONNECTION` | `sqlite` | اتصال قاعدة البيانات |
| `CACHE_STORE` | `database` | الكاش العام للتطبيق |
| `PERMISSION_USER_CACHE_STORE` | `redis` | مخزن كاش صلاحيات المستخدم، مستقل عن الكاش العام |
| `PERMISSION_USER_CACHE_TTL_HOURS` | `10` | مدة كاش المستخدم بالساعات؛ أقل قيمة فعّالة هي ساعة |
| `REDIS_CLIENT` | `phpredis` | عميل Redis؛ يحتاج إلى إضافة PHP المناسبة |
| `REDIS_HOST` / `REDIS_PORT` | `127.0.0.1` / `6379` | عنوان خادم Redis |
| `REDIS_CACHE_DB` | `1` | قاعدة Redis المستخدمة لاتصال الكاش |
| `QUEUE_CONNECTION` | `database` | مشغّل الطوابير |
| `SESSION_DRIVER` | `database` | مخزن الجلسات |
| `MAIL_MAILER` | `log` | يسجل الرسائل محلياً؛ عدّله مع إعدادات البريد للإرسال الفعلي |
| `API_DEFAULT_VERSION` | `v1` | الإصدار الافتراضي للمسارات دون إصدار في العنوان |

بعد تغيير الإعدادات، امسح كاش الإعدادات إن كان مفعّلاً:

```shell
php artisan config:clear
```

عند استخدام `MAIL_MAILER=log`، تظهر رسائل البريد في سجلات التطبيق، وعادةً في `storage/logs/laravel.log` مع الإعدادات الافتراضية.

## قواعد البيانات وملفات Migration

يحمّل `AppServiceProvider::loadDriverMigrations()` مجلد migrations المطابق لمشغّل الاتصال النشط:

| `DB_CONNECTION` | مجلد migrations |
| --- | --- |
| `sqlite` | `database/migrations/sqlite` |
| `mysql` | `database/migrations/mysql` |
| `mariadb` | `database/migrations/mariadb` |
| `sqlsrv` | `database/migrations/sqlserver` |

عند الانتقال إلى خادم قاعدة بيانات، أنشئ قاعدة البيانات واضبط `DB_HOST` و`DB_PORT` و`DB_DATABASE` و`DB_USERNAME` و`DB_PASSWORD` قبل تنفيذ `php artisan migrate`.

عند إضافة migration جديدة، اتبع [تعليمات migrations](database/migrations/AGENTS.md): أنشئ نسخة لكل مشغّل، بأسماء وتوقيتات متطابقة، مع مراعاة اختلاف أنواع الأعمدة والقيود. لا تضع migration خاصة بمشغّل داخل المجلد الجذر.

## استخدام API

العنوان الأساسي عند التشغيل المحلي هو:

```text
http://127.0.0.1:8000/api/v1
```

أرسل الترويسات التالية عند إرسال JSON، وأضف التوكن للمسارات المحمية:

```http
Accept: application/json
Content-Type: application/json
Authorization: Bearer <access_token>
```

المسارات المحمية تستخدم `auth:sanctum`. التوكن يصدر عند التسجيل أو تسجيل الدخول داخل `data.access_token`، ويكون `data.token_type` بقيمة `Bearer`.

### إصدارات API

الإصدار المتاح حالياً هو `v1`. يمكن استخدام `/api/v1/...` مباشرة، أو `/api/...` مع إحدى الترويستين:

```http
X-API-Version: v1
```

```http
Accept-Version: v1
```

تُقبل القيمة `1` أيضاً ويجري تحويلها إلى `v1`. للمسار دون إصدار أو ترويسة يُستخدم `API_DEFAULT_VERSION`. تعارض الإصدار بين العنوان والترويسة، أو طلب إصدار غير مدعوم، يعيد `400`. يضيف middleware الترويسة `X-API-Version` بعد معالجة الطلب للإصدار المقبول.

مسار التحقق الموقّع من البريد معرّف صراحةً تحت `/api/v1/auth/email/verify/{id}/{hash}`؛ استخدم الرابط المرسل كاملاً مع توقيعه ومعاملاته.

### أمثلة الطلبات

جسم طلب `POST /api/v1/auth/register`:

```json
{
  "name": "Example User",
  "username": "example_user",
  "email": "user@example.com",
  "password": "ExamplePassword123!",
  "password_confirmation": "ExamplePassword123!",
  "device_name": "local-client"
}
```

جسم طلب `POST /api/v1/auth/login`:

```json
{
  "login": "user@example.com",
  "password": "ExamplePassword123!",
  "device_name": "local-client"
}
```

الحقل `login` يقبل البريد أو اسم المستخدم أو رقم الهاتف المرتبط بالحساب. يقبل الطلب أيضاً `email` أو `username` أو `phone` كبديل عند غياب `login`.

## المصادقة والتحقق

المسارات في الجدول نسبية إلى `/api/v1`. الحقول المذكورة مطلوبة إلا عندما يُشار إلى أنها اختيارية.

| الطريقة | المسار | الحقول / الوظيفة | الحماية |
| --- | --- | --- | --- |
| `GET` | `/status` | حالة API والإصدار | عام |
| `POST` | `/auth/register` | `name`, `email`, `password`, `password_confirmation`؛ `username` و`device_name` اختياريان | عام |
| `POST` | `/auth/login` | `login`, `password`؛ `device_name` اختياري | عام |
| `POST` | `/auth/forgot-password` | `email`؛ إرسال OTP لاستعادة كلمة المرور إن وُجد الحساب | عام |
| `POST` | `/auth/reset-password` | `email`, `code`, `password`, `password_confirmation` | عام |
| `POST` | `/auth/resend-otp` | `email` أو `phone`؛ `type` اختياري | عام |
| `POST` | `/auth/verify-otp` | `email` أو `phone`, `code`؛ `type` اختياري | عام |
| `GET` | `/auth/email/verify/{id}/{hash}` | رابط تحقق البريد الموقّع | توقيع صالح، وحد `6` طلبات/دقيقة |
| `GET` | `/auth/me` | بيانات المستخدم الحالي | توكن |
| `GET` | `/user` | بيانات المستخدم الحالي | توكن |
| `POST` | `/auth/email/verification-notification` | إعادة إرسال رابط تحقق البريد | توكن، وحد `6` طلبات/دقيقة |
| `POST` | `/auth/phone/send-otp` | `phone` | توكن ومزوّد OTP مربوط |
| `POST` | `/auth/phone/verify-otp` | `phone`, `code`؛ ربط الرقم بعد التحقق | توكن |
| `POST` | `/auth/logout` | إلغاء التوكن الحالي | توكن |
| `POST` | `/auth/logout-all` | إلغاء جميع توكنات المستخدم | توكن |
| `PUT` | `/auth/change-password` | `current_password`, `password`, `password_confirmation` | توكن |
| `DELETE` | `/auth/delete-account` | `password`؛ حذف الحساب وتوكناته ورموزه | توكن |

### سلوك البريد وOTP

- التسجيل يرسل رابط تحقق بريد قياسياً ويصدر توكن وصول؛ المسارات الحالية لا تشترط `verified` للدخول إلى API المحمية.
- رموز OTP مكوّنة من ست خانات، تُخزّن بشكل مجزّأ، وتنتهي بعد عشر دقائق. إصدار رمز جديد من النوع نفسه وللمعرّف نفسه يُبطل الرموز السابقة غير المستخدمة.
- قيم `type` المقبولة هي `email_verification` و`phone_verification` و`password_reset`. عند غيابه، تختار طلبات التحقق وإعادة الإرسال `email_verification` للبريد، و`phone_verification` عند تمرير الهاتف وحده.
- استعادة كلمة المرور تستخدم رمز `password_reset`. أرسل الرمز مباشرةً إلى `/auth/reset-password`؛ `/auth/verify-otp` يستهلك الرمز، فلا يُستخدم كخطوة قبله بالرمز نفسه.
- إعادة تعيين كلمة المرور تلغي جميع التوكنات، أما تغيير كلمة المرور عبر الحساب فلا يلغيها تلقائياً.
- إرسال OTP للهاتف يحتاج إلى تنفيذ وربط [OtpServiceInterface](app/Contracts/OtpServiceInterface.php) داخل حاوية Laravel. لا يوجد مزوّد SMS جاهز مربوط في المشروع؛ من دونه يفشل مسار الإرسال.
- مسار `/auth/resend-otp` يستخدم إشعار البريد حالياً حتى عند تمرير هاتف أو نوع `phone_verification`؛ ليس بديلاً عن مسار إرسال OTP للهاتف.

## إدارة الأدوار والصلاحيات

المسارات التالية نسبية إلى `/api/v1/admin`، وكلها تحتاج إلى توكن. الوصول يعتمد على الصلاحية المحددة لكل مسار، وليس على اسم دور `admin` وحده.

| الطريقة | المسار | الصلاحية المطلوبة |
| --- | --- | --- |
| `GET` | `/me/access` | توكن فقط؛ ملخص أدوار وصلاحيات المستخدم الحالي |
| `GET` | `/roles` | `roles.view` |
| `POST` | `/roles` | `roles.create` |
| `GET` | `/roles/{role}` | `roles.view` |
| `PUT` / `PATCH` | `/roles/{role}` | `roles.update` |
| `DELETE` | `/roles/{role}` | `roles.delete` |
| `PUT` | `/roles/{role}/permissions` | `roles.update` |
| `GET` | `/permissions` | `permissions.view` |
| `POST` | `/permissions` | `permissions.create` |
| `GET` | `/permissions/{permission}` | `permissions.view` |
| `PUT` / `PATCH` | `/permissions/{permission}` | `permissions.update` |
| `DELETE` | `/permissions/{permission}` | `permissions.delete` |
| `GET` | `/users` | `users.access.view` |
| `GET` | `/users/{user}/access` | `users.access.view` |
| `PUT` | `/users/{user}/roles` | `users.roles.assign` |
| `POST` | `/users/{user}/roles` | `users.roles.assign` |
| `DELETE` | `/users/{user}/roles/{role}` | `users.roles.assign` |
| `PUT` | `/users/{user}/permissions` | `users.permissions.assign` |
| `POST` | `/users/{user}/permissions` | `users.permissions.assign` |
| `DELETE` | `/users/{user}/permissions/{permission}` | `users.permissions.assign` |

`{user}` و`{role}` و`{permission}` هي معرّفات السجلات. إنشاء أو تعديل دور أو صلاحية يحتاج إلى `name`؛ `guard_name` اختياري، والـguard الافتراضي للمستخدم هو `web` رغم استخدام Sanctum للمصادقة.

ينشئ seeder دورَي `admin` و`super-admin`. يحصل `admin` على صلاحيات الإدارة الإحدى عشرة المذكورة في الجدول، بينما يتجاوز `super-admin` فحوص الصلاحيات عبر كاش المستخدم وLaravel Gate. يمنع `RoleService` حذف دور `super-admin` أو تغيير اسمه.

### أجسام الطلبات والقوائم

مثال لإنشاء دور، مع صلاحيات موجودة مسبقاً:

```json
{
  "name": "editor",
  "guard_name": "web",
  "permissions": ["roles.view", "permissions.view"]
}
```

لربط أدوار المستخدم أرسل `{"roles": ["editor"]}`. لربط صلاحيات المستخدم أو الدور أرسل `{"permissions": ["roles.view"]}`. القيم داخل المصفوفات أسماء موجودة مسبقاً وليست IDs.

`PUT` على مسارات ربط الأدوار والصلاحيات يستبدل المجموعة الحالية، و`POST` يضيف إليها حيث يتوفر. قواعد طلبات المزامنة الحالية تستخدم `required|array`، ولذلك ترفض المصفوفة الفارغة؛ استخدم مسارات الحذف لسحب ارتباط مستخدم محدد. عند تعديل دور عبر `/roles/{role}` يمكن تمرير `permissions: []` لتفريغ صلاحياته.

تقبل قوائم الأدوار والصلاحيات والمستخدمين `search` و`per_page`، مع `page` للتنقل. القيمة الافتراضية لـ`per_page` هي `15`، والحد الأعلى `100`. تقبل قوائم الأدوار والصلاحيات أيضاً `guard_name` للتصفية. تستعمل القوائم استجابة pagination مع `data` و`links` و`meta`.

## كاش الصلاحيات

تستخدم [UserPermissionCacheService](app/Services/AccessControl/UserPermissionCacheService.php) السلوك التالي:

1. عند أول فحص، تقرأ أدوار المستخدم وصلاحياته المباشرة والموروثة من قاعدة البيانات.
2. تحفظ أسماء الأدوار والصلاحيات تحت المفتاح المنطقي `user_permissions:{id}` لمدة عشر ساعات افتراضياً؛ تضاف إليه بادئات Laravel وRedis المعرّفة في الإعدادات.
3. تستخدم فحوص `Gate` و`can()` و`checkPermissionTo()` الكاش في المسارات المرتبطة به، وتُعاد القراءة بعد انتهاء المدة أو حذف المفتاح. الاستدعاء المباشر لـ`hasPermissionTo()` يبقى ضمن منطق Spatie الأصلي.

كاش المستخدم مستقل عن كاش Spatie العام `spatie.permission.cache`، الذي مدته الافتراضية 24 ساعة ويستخدم مخزن الكاش العام.

### حالة إبطال الكاش الحالية

**حذف كاش المستخدم بعد تعديل الصلاحيات غير موصول حالياً بخدمات الإدارة.** خدمات `UserAccessService` و`RoleService` و`PermissionService` تحدث قاعدة البيانات وتمسح كاش Spatie العام، لكنها لا تستدعي `forgetForUser()` أو `forgetForUsers()`.

لذلك قد تبقى الصلاحية المسحوبة مسموحة، أو الصلاحية المضافة مرفوضة، حتى انتهاء كاش المستخدم. تعديل دور أو حذف صلاحية يؤثر أيضاً في المستخدمين الذين سبق تخزين صلاحياتهم. قد يعرض ملخص الصلاحيات بيانات قاعدة البيانات الجديدة بينما يبقى قرار السماح مبنياً على الكاش القديم.

لاستكمال هذا السلوك، يجب حذف كاش المستخدم المتأثر بعد نجاح تحديث قاعدة البيانات، وحذف كاش جميع المستخدمين المتأثرين عند تعديل دور أو صلاحية. الدوال المساعدة موجودة، لكن الربط التلقائي لم يُنفّذ بعد. أمر `php artisan permission:cache-reset` يخص كاش Spatie العام ولا يحل محل حذف كاش المستخدم.

## الاختبارات

```shell
composer test
```

لتشغيل اختبارات إدارة الصلاحيات فقط:

```shell
php artisan test --filter=SpatieDashboardApiTest
```

تستخدم إعدادات [phpunit.xml](phpunit.xml) قاعدة SQLite داخل الذاكرة، وكاش `array` للتطبيق وصلاحيات المستخدم؛ لا تختبر اتصال Redis الفعلي.

آخر تحقق أثناء إعداد هذا التوثيق، بتاريخ **2026-12-03**: نُفّذ 26 اختباراً؛ نجح 25 وفشل اختبار `test_authorization_is_enforced_on_spatie_dashboard_endpoints` في [SpatieDashboardApiTest](tests/Feature/SpatieDashboardApiTest.php). يتوقع الاختبار `200` بعد منح صلاحية سبق فحصها، لكنه يتلقى `403` بسبب بقاء كاش المستخدم القديم.

## هيكل المشروع

```text
app/
  Contracts/                    واجهة مزوّد OTP الخارجي
  DTOs/                         نقل بيانات المصادقة وإدارة الوصول
  Http/Controllers/Api/V1/       نقاط دخول API
  Http/Middleware/              اختيار إصدار API والتحقق منه
  Http/Requests/Api/V1/          التحقق من المدخلات
  Http/Resources/v1/             تشكيل استجابات JSON
  Models/                       نماذج المستخدم ورموز OTP
  Providers/                    تحميل migrations وربط فحوص Gate
  Services/                     منطق المصادقة
  Services/AccessControl/       إدارة الأدوار والصلاحيات والكاش
config/                         إعدادات التطبيق وAPI وRedis وSpatie
database/migrations/            migrations منفصلة حسب مشغّل قاعدة البيانات
database/seeders/               الأدوار والصلاحيات وبيانات التطوير
routes/api.php                  تسجيل المسارات بالإصدار وفي المسار الافتراضي
routes/api/v1.php               تعريف مسارات الإصدار الأول
tests/Feature/                  اختبارات API
```

## مشكلات تشغيل شائعة

| المشكلة | ما يجب التحقق منه |
| --- | --- |
| `Class "Redis" not found` | فعّل إضافة `redis` في إعدادات نسخة PHP المستخدمة فعلياً؛ افحص `php --ini` و`php -m` |
| تعذّر الاتصال بـRedis | شغّل الخادم وراجع `REDIS_HOST` و`REDIS_PORT` وبيانات الاتصال |
| صلاحية جديدة لا تعمل أو صلاحية مسحوبة ما زالت تعمل | راجع قسم كاش الصلاحيات؛ مسح كاش Spatie وحده لا يمسح كاش المستخدم |
| `401 Unauthorized` | أرسل توكن Sanctum صالحاً في `Authorization: Bearer ...` |
| `403 Forbidden` | تحقق من صلاحيات المستخدم والكاش، أو صلاحية توقيع رابط تحقق البريد |
| `422 Unprocessable Content` | راجع `errors` في استجابة JSON؛ بعض الحقول والمصفوفات مطلوبة |
| رسائل البريد لا تصل | الإعداد الافتراضي `MAIL_MAILER=log` يسجلها محلياً؛ الإرسال الفعلي يحتاج إلى إعداد البريد |
| `No OtpServiceInterface implementation is bound.` | نفّذ واجهة مزوّد OTP واربطها داخل حاوية Laravel |
| لم تُنشأ الجداول المطلوبة | راجع اتصال قاعدة البيانات ثم شغّل `php artisan migrate`؛ يُحمَّل مجلد المشغّل النشط فقط |
