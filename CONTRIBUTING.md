# مشارکت در Anvil Framework

از اینکه تصمیم گرفتید به Anvil Framework مشارکت کنید، سپاسگزاریم! 🎉

## راهنمای مشارکت

### گزارش باگ

قبل از گزارش باگ، لطفاً بررسی کنید که آیا قبلاً گزارش شده یا خیر.

باگ رپورت باید شامل موارد زیر باشد:
- توضیح واضح و مختصر باگ
- مراحل تکثیر (Reproduction steps)
- رفتار مورد انتظار
- اسکرین‌شات (در صورت امکان)
- محیط اجرا (PHP version, OS, Database)

### درخواست ویژگی (Feature Request)

برای درخواست ویژگی جدید:
- چرا این ویژگی مفید است؟
- جزئیات پیاده‌سازی پیشنهادی
- هرگونهobrazy یا مثال

### فرآیند Pull Request

1. **Fork** مخزن را انجام دهید
2. یک **Feature Branch** بسازید: `git checkout -b feature/AmazingFeature`
3. تغییرات خود را **Commit** کنید: `git commit -m 'Add some AmazingFeature'`
4. به Branch خود **Push** کنید: `git push origin feature/AmazingFeature`
5. یک **Pull Request** باز کنید

### استانداردهای کدنویسی

- **PSR-12** برای سبک کد
- **Strict Types** در تمام فایل‌های PHP (`declare(strict_types=1);`)
- **Type Hints** کامل برای تمام متدها و پراپرتی‌ها
- **PHPDoc** برای کلاس‌ها و متدهای public
- نام‌گذاری کلاس‌ها: `PascalCase`
- نام‌گذاری متدها/متغیرها: `camelCase`
- نام‌گذاری ثابت‌ها: `UPPER_SNAKE_CASE`

### اجرای تست‌ها

```bash
# اجرای کل تست‌ها
php tests/run-all.php

# یا با Composer script
composer test
```

### استایل کد (Code Style)

```bash
# بررسی استایل
composer lint

# اصلاح خودکار
composer lint:fix
```

### تحلیل استاتیک (Static Analysis)

```bash
# اجرای PHPStan
composer analyse
```

### کامیت‌ها

پیام‌های کامیت باید:
- مختصر و توصیفی باشند
- به زبان انگلیسی یا فارسی
- فرمت: `type(scope): description`

Types:
- `feat`: ویژگی جدید
- `fix`: رفع باگ
- `docs`: تغییرات مستندات
- `style`: فرمت‌بندی، نقطه‌گذاری و...
- `refactor`: بازنویسی کد بدون تغییر رفتار
- `test`: اضافه/تغییر تست‌ها
- `chore`: کارهای نگهداری

مثال:
```
feat(auth): add remember me functionality
fix(db): resolve soft delete cascade issue
docs(readme): update installation guide
```

### تست‌نویسی

- برای هر ویژگی جدید تست بنویسید
- تست‌ها باید مستقل و تکرارپذیر باشند
- از fixtures موجود در `tests/fixtures/` استفاده کنید
- تست‌های edge case را فراموش نکنید

### امنیت

اگر آسیب‌پذیری امنیتی یافتید، **لطفاً عمومی نکنید**. به جای آن:
- ایمیل بفرستید به: security@anvil-framework.ir
- یا از GitHub Security Advisories استفاده کنید

## راهنمای توسعه

### پیش‌نیازها

- PHP >= 8.2
- Composer
- MySQL 5.7+ / MariaDB 10.3+ یا PostgreSQL 13+
- Extensions: pdo, pdo_mysql, mbstring, json, openssl, gd

### راه‌اندازی محیط توسعه

```bash
# کلون مخزن
git clone https://github.com/heydar/anvil.git
cd anvil

# نصب وابستگی‌ها
composer install

# کپی فایل env
cp .env.example .env
# تنظیم دیتابیس در .env

# اجرای مایگریشن‌ها
php bin/console migrate run

# اجرای سیدر (اختیاری)
php bin/console seed

# اجرای سرور توسعه
composer serve
# یا
php -S localhost:8000 -t public
```

### ساختار پروژه

```
Anvil_Framework/
├── App/                  # لاجیک برنامه شما
│   ├── Controllers/
│   ├── Models/
│   ├── Services/
│   └── Database/Seeds/
├── Core/                 # هسته فریمورک (تغییر ندهید)
│   ├── Auth/
│   ├── Cache/
│   ├── Console/
│   ├── Database/
│   ├── Errors/
│   ├── Exceptions/
│   ├── Logging/
│   ├── Middleware/
│   ├── Queue/
│   ├── Session/
│   ├── Storage/
│   ├── Support/
│   ├── Validation/
│   └── View/
├── Config/               # فایل‌های کانفیگ
├── database/
│   └── migrations/
├── public/               # Entry point و assets
├── routes/
├── Storage/              # Logs, cache, uploads
├── tests/                # تست‌ها
└── vendor/
```

## موارد پیشنهادی برای مشارکت

- بهبود مستندات
- ترجمه به زبان‌های دیگر
- تست‌های بیشتر (به‌ویژه edge cases)
- بهینه‌سازی عملکرد
- ویژگی‌های جدید برای Core (با Issue اول)
- رفع باگ‌های گزارش شده

## سوالات؟

- Issue باز کنید برای سوالات عمومی
- Discussions برای بحث‌های باز
- ایمیل: heydar@anvil-framework.ir

---

**یادتان باشد**: تمام مشارکت‌ها تحت مجوز MIT منتشر می‌شوند.