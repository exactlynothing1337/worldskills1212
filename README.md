# WorldSkills Event Platform

## Запуск
1. Создать БД `laravel12` и импортировать дамп: `mysql -u root laravel12 < database/sql/db-dump.sql`
2. `composer install`
3. `php artisan migrate` (таблицы оценок и пароли demo1/demo2)
4. `php artisan serve` → http://127.0.0.1:8000/login

Вход: demo1@worldskills.org / demopass1, demo2@worldskills.org / demopass2.

## Тесты
`php artisan test` (SQLite в памяти, рабочая БД не меняется; нужно расширение pdo_sqlite).

API: `/api/v1/...`. `/events` отдаёт только будущие мероприятия: все даты в дампе прошедшие.
