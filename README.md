# Blogy — PHP + Smarty + MySQL blog

Учебный блог на чистом PHP (без фреймворков): категории, статьи, пагинация, сортировка, похожие материалы, JSON API, сидер и Docker-окружение.

## Стек

- PHP **8.4** (Apache) — в Docker; Composer требует PHP **≥ 8.2**
- Smarty 4
- MySQL 8
- SCSS → CSS (`sass`)
- PHPUnit 10 + Guzzle (тесты)

## Возможности

- Главная: категории с опубликованными статьями, по 3 последних, ссылка **View All**
- Страница категории: описание, сортировка (`published_at` / `views`), пагинация
- Страница статьи: полный текст, просмотры, до 3 похожих
- JSON API для категорий и статей
- CLI-сидер с разнообразными данными и edge cases
- Заголовки безопасности Apache/PHP, экранирование Smarty, whitelist для `sort`/`order`

## Быстрый старт

1. Установите и запустите [Docker Desktop](https://www.docker.com/products/docker-desktop/).
2. Скопируйте окружение и при необходимости смените пароли:

```bash
cp .env.example .env
```

3. Поднимите стек и зависимости:

```bash
docker compose up --build -d
docker compose exec php composer install
```

4. Заполните базу демо-данными:

```bash
docker compose exec php php database/seed.php
```

5. Откройте сайт: **http://localhost:8080**

> MySQL с хоста проброшен на порт **3307** (внутри Docker — `mysql:3306`).  
> Схема таблиц применяется из `database/schema.sql` при **первом** создании volume. Если volume уже был без схемы:  
> `docker compose down` → `docker volume rm phptest_mysql_data` → `docker compose up -d` → снова сидер.

## Основные URL

| URL | Описание |
|-----|----------|
| `/` | Главная |
| `/category/php` | Категория (есть пагинация) |
| `/category/php?sort=views&page=2` | Сортировка и страница |
| `/article/singleton-only-article` | Статья |

Примеры API:

```http
GET /api/categories
GET /api/categories/{slug}
GET /api/categories/{slug}/articles?sort=views&order=desc&page=1&per_page=10
GET /api/articles
GET /api/articles/{slug}
GET /api/articles/{slug}/related
```

Параметры списка: `sort=published_at|views`, `order=asc|desc`, `page≥1`, `per_page` 1–50.

## Стили (SCSS)

Исходники в `scss/`, сборка в `public/assets/css/app.css`:

```bash
docker compose --profile tools run --rm node install
docker compose --profile tools run --rm node run build:css
```

Следить за изменениями: `docker compose --profile tools run --rm node run watch:css`  
Локально (если есть Node): `npm install` && `npm run build:css`.

## Тесты

Контейнеры должны быть запущены:

```bash
docker compose exec -T php vendor/bin/phpunit
docker compose exec -T php vendor/bin/phpunit --group unit
docker compose exec -T php vendor/bin/phpunit --group e2e
docker compose exec -T php vendor/bin/phpunit --group security
```

Или через Composer-скрипты: `composer test`, `composer test:unit`, `composer test:e2e`.

## Структура проекта

```text
public/                 # document root (index.php, assets)
src/
  Controllers/          # HTML + Api
  Repositories/         # SQL через PDO
  Http/                 # ListQuery, JsonResponse, …
  Router.php
  Database.php
  ErrorHandler.php
templates/              # Smarty
scss/                   # исходники стилей
database/
  schema.sql            # таблицы
  seed.php              # CLI-сидер
  seed_data.php         # данные сидера
tests/                  # Unit + E2E
docker/                 # Dockerfile, Apache, php.ini
```

## Сидинг

Идемпотентный CLI (не HTTP):

```bash
docker compose exec php php database/seed.php
```

Очищает таблицы и заново вставляет категории/статьи/связи. Картинки-заглушки: `public/assets/seed/`.

## Безопасность (кратко)

- Document root только `public/`; листинг каталогов отключён
- PDO prepared statements; `sort`/`order` только из whitelist (`ListQuery`)
- Smarty: HTML-escape по умолчанию
- PHP: `display_errors=Off`, `expose_php=Off`
- Apache: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, CSP
- Пароли БД только из `.env` (файл в `.gitignore`); в `.env.example` — плейсхолдеры

## Остановка

```bash
docker compose down
```
