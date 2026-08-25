<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## ابزار تبدیل صوت به نت موسیقی (Audio → MIDI → Sheet)

این پروژه علاوه بر اسکلت پیش‌فرض Laravel، یک قابلیت داره که فایل صوتی رو می‌گیره و به
**MIDI** و **صفحه نت (PDF + نمایش تعاملی وب)** تبدیل می‌کنه — برای کسی که می‌خواد موسیقی رو
گوش بده، ببینه، با سرعت دلخواه تمرین کنه و از روی نت بنوازه.

### خط لوله
```
صوت → (ffmpeg) WAV مونو ۱۶kHz → (basic-pitch) MIDI
     → (music21) MusicXML → (MuseScore) PDF
     → (abcjs در مرورگر) نمایش تعاملی با پخش / سرعت / لوپ / هایلایت نُت
```

### پیش‌نیازهای سیستم
- Python 3.11 (برای کتابخونه‌های پردازش صوت — روی نسخه‌های جدیدتر TensorFlow پشتیبانی نمی‌شه)
- `ffmpeg` (تبدیل صوت)
- `MuseScore` (رندر PDF): `brew install musescore`
- Node.js + npm (برای بیلد فرانت‌اند)

### راه‌اندازی
```bash
# ۱) محیط پایتون
python3.11 -m venv scripts/python/venv
./scripts/python/venv/bin/pip install -r scripts/python/requirements.txt

# ۲) MuseScore
brew install musescore

# ۳) پکیج‌های فرانت‌اند
npm install

# ۴) دیتابیس (از SQLite استفاده می‌شه — در .env تنظیم شده)
touch database/database.sqlite
php artisan migrate

# ۵) اجرا
php artisan serve          # ترمینال ۱
npm run dev                # ترمینال ۲ (یا: npm run build)
```

فایل `.env` باید شامل این خطوط باشه:
```
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
PYTHON_BIN=scripts/python/venv/bin/python
```

### استفاده
۱. برو به `/transcribe` و یک فایل صوتی آپلود کن.
۲. منتظر بمون تا پردازش تموم بشه (نوار پیشرفت رو ببینی).
۳. نت رو در مرورگر ببین، با دکمه پخش گوش بده، سرعت (tempo) رو تنظیم کن،
   لوپ رو روشن کن، و نُت جاری هایلایت می‌شه.
۴. نسخه PDF (برای چاپ) یا MIDI رو دانلود کن.

### نکات
- دقتِ basic-pitch روی قطعات چندصدایی متراکم ۱۰۰٪ نیست؛ خروجی رو می‌تونی در
  MuseScore باز کنی و اصلاح کنی.
- زمان پردازش روی فایل‌های چند دقیقه‌ای ممکنه ۱-۲ دقیقه طول بکشه.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
