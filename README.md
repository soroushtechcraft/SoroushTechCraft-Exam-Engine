# SoroushTechCraft Exam Engine

Self-hosted examination platform by **SoroushTechCraft**.

[فارسی](README.fa.md) · [English](README.md) · [Русский](README.ru.md)

## فارسی
هسته مستقل آزمون آنلاین برای وب‌سایت‌های آموزشی؛ طراحی‌شده برای نصب روی هاست‌های PHP و پایگاه داده MySQL/MariaDB و توسعه به‌عنوان موتور مشترک محصولات SoroushTechCraft.

**پیش‌نیازها:** PHP 8.2+، PDO و PDO_MYSQL، MySQL 8+ یا MariaDB 10.6+، وب‌سرور Apache/Nginx.

### وضعیت توسعه
این مخزن در مرحله پایه‌گذاری معماری است. طرح پایگاه داده، پیکربندی نمونه، مستندات نصب و خط مبنای امنیتی ایجاد شده‌اند. این نسخه هنوز برای اطلاعات واقعی دانش‌آموزان یا استقرار عملیاتی تأیید نشده است.

### نصب اولیه
1. دیتابیس خالی و کاربر اختصاصی با حداقل دسترسی بسازید.
2. config.example.php را به config.php در ریشه پروژه کپی کنید و اطلاعات اتصال و کلید تصادفی را تنظیم کنید.
3. database/schema.sql را وارد کنید.
4. Document Root وب‌سرور را روی public/ قرار دهید.
5. فقط پس از فعال‌سازی HTTPS از داده واقعی استفاده کنید.

## English
A portable PHP/MySQL exam engine. This repository establishes the standalone application, relational schema, configuration boundary, security baseline and CI checks. The product roadmap includes question banks, timed exams, source attribution, server-side scoring, analytics and a versioned API.

## Русский
Самостоятельная платформа онлайн-тестирования на PHP и MySQL. Репозиторий формирует архитектуру приложения, схему базы данных, конфигурацию, требования безопасности и CI-проверки.

## Principles
- No framework lock-in or mandatory external SaaS.
- Correct answers and scoring remain server-side.
- Prepared SQL, CSRF protection, role-based authorization and output escaping.
- No obfuscated code, eval, hidden telemetry or remote code loading.
- Import educational content only from sources whose reproduction rights have been verified.
- Visible attribution: **Powered by SoroushTechCraft**.

See docs/SECURITY.md and docs/INSTALLATION.md. License: GPL-2.0-or-later.
