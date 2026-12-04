# Сервис расчёта корзины (тестовое задание)

Сервис расчёта корзины магазина спортпита и мерча. Принимает корзину, считает цены по строкам, итог, доставку, подарок и разбивает оплату между двумя юрлицами. Каталог хранится в JSON-файле.

**Стек:** PHP 8.2+, Yii2 (2.0.55), Vue 3 + Vite + TypeScript, PHPUnit, PHPStan, Playwright, Docker.

Всё запускается через Docker — локальная установка PHP/Node не нужна.

## Запуск через Docker (make)

Нужен только Docker Desktop (или Docker Engine + Docker Compose). Локальные PHP/Node не требуются — всё собирается и работает в контейнере.

### Первый запуск

```bash
make up
```

Соберёт образ и поднимет приложение:
- фронт (Vue) — http://localhost:8080
- API — http://localhost:8080/api/v1/health

Первый `make up` идёт дольше (скачиваются зависимости Composer/npm), повторные запуски быстрые за счёт кеша слоёв.

### Все команды

| Команда | Что делает |
|---|---|
| `make up` | Собрать образ и запустить приложение (фронт + API) |
| `make down` | Остановить и удалить контейнеры |
| `make ps` | Показать статус контейнеров |
| `make build` | Только собрать образ, без запуска |
| `make test` | Все PHP-тесты (unit + контрактные API) внутри Docker |
| `make test-unit` | Только unit-тесты |
| `make test-api` | Только контрактные тесты API |
| `make stan` | PHPStan — статический анализ |
| `make cs` | PHP-CS-Fixer — проверка стиля (dry-run) |
| `make e2e` | e2e Playwright внутри Docker (сам поднимает приложение и гоняет тесты) |

`make test`, `make stan`, `make cs` при необходимости дособирают образ (`--build`, кешируется) и запускают инструмент в одноразовом контейнере — поэтому всегда проверяют актуальный код.

### Если `make` недоступен (например, Windows)

Те же команды напрямую через `docker compose`:

```bash
docker compose up -d --build                        # = make up
docker compose down                                 # = make down
docker compose ps                                   # = make ps
docker compose build                                # = make build

docker compose run --build --rm app php vendor/bin/phpunit                        # = make test
docker compose run --build --rm app php vendor/bin/phpunit --testsuite unit        # = make test-unit
docker compose run --build --rm app php vendor/bin/phpunit --testsuite api         # = make test-api
docker compose run --build --rm app php vendor/bin/phpstan analyse --memory-limit=512M            # = make stan
docker compose run --build --rm app php vendor/bin/php-cs-fixer fix --dry-run --diff --allow-risky=yes   # = make cs

# = make e2e (двумя командами)
docker compose up -d --build
docker compose --profile test run --rm e2e
```

Образ multi-stage: Composer-зависимости → сборка Vue → php-fpm + nginx + supervisord в одном контейнере.

## Структура

```
src/
  Domain/            # чистая бизнес-логика, без фреймворка
    Catalog/         # value objects каталога + Catalog (агрегат)
    Cart/            # CartRequest, CartItem, фабрика/валидация
    Pricing/         # PricingService, округление, PaymentSplitter
    Time/            # Clock (инъектируемое время для тестов)
    Exception/       # CartException, CatalogSchemaException
  Infrastructure/
    Catalog/         # CatalogBuilder (валидация схемы), JsonCatalogRepository
  Api/               # модуль api: контроллеры, обработчик ошибок
config/              # web.php, console.php, test.php, params.php
data/catalog.json    # каталог (товары, категории, акции, промокоды, доставка, подарок)
web/                 # входная точка и роутер для `php -S`
frontend/            # Vue 3 приложение (собирается в образе)
tests/               # Unit (PHPUnit) + Api (контракт)
e2e/                 # Playwright
docker/              # nginx.conf, supervisord.conf
Dockerfile, docker-compose.yml, Makefile
```

## API

### `POST /api/v1/cart/calculate`

Запрос:

```json
{
  "customer": { "registered": true },
  "promoCode": "SPORT10",
  "deliveryMethod": "standard",
  "items": [ { "productId": "p1", "quantity": 2 } ]
}
```

`customer.registered` и `promoCode` — опциональны, `deliveryMethod` и `items` — обязательны, `items` непустой.

Ответ `200`:

```json
{
  "lines": [
    {
      "productId": "p1", "name": "Протеин 1 кг", "quantity": 2,
      "unitPriceRub": 1999, "baseAmountRub": 3998,
      "categoryDiscount": { "percent": 15, "amountRub": 600 },
      "personalDiscount": { "percent": 5, "amountRub": 170 },
      "promoCodeDiscount": { "percent": 10, "amountRub": 322 },
      "lineTotalRub": 2906
    }
  ],
  "summary": {
    "goodsBaseRub": 3998,
    "categoryDiscountRub": 600,
    "personalDiscountRub": 170,
    "promoCodeDiscountRub": 322,
    "goodsTotalRub": 2906,
    "delivery": { "method": "standard", "name": "Стандартная", "priceRub": 300, "free": false },
    "gift": null,
    "totalRub": 3206,
    "payments": [ { "entityId": "e1", "entityName": "ООО СпортПит", "amountRub": 3206 } ]
  }
}
```

Ошибки — `{ "error": { "code": "...", "message": "..." } }` с кодами:
`400 BAD_REQUEST`, `422 EMPTY_CART / PRODUCT_NOT_FOUND / QUANTITY_INVALID / DELIVERY_METHOD_INVALID / PROMO_CODE_NOT_FOUND / PROMO_CODE_EXPIRED / PROMO_CODE_MIN_ORDER`, `404 NOT_FOUND`, `500 INTERNAL`.

### `GET /api/v1/catalog`

Возвращает каталог для фронта (товары, категории, юрлица, акции категорий, доставку, подарок). Промокоды **не отдаются** (секрет).

### `GET /api/v1/health`

Проверка живости.

## Правила расчёта

- **Акция категории** распространяется на вложенные категории; скидки нескольких акций не суммируются — берётся максимум. Скрытая категория отключает только свою акцию, товары из неё продаются.
- **Скидки** применяются последовательно (мультипликативно): акция категории → личные 5% → промокод. Порядок на итог не влияет.
- **Округление** — внутри целые копейки, цена строки округляется half-up один раз. Итог = сумма строк; для каждой строки `base − lineTotal = Σ discount`.
- **Пороги** (бесплатная доставка, подарок, мин. сумма промокода) — от суммы товаров после всех скидок, без доставки. Границы включительные (`>=`). Экспресс-доставка не бывает бесплатной.
- **Платежи** — товары по юрлицу + доставка пропорционально, остаток по методу наибольших остатков; сумма платежей всегда равна итогу.
- **Даты** — `Europe/Moscow`, границы включительные; время инъектируется через `Clock` (в тестах — `FixedClock`).
- **Промокод** — регистронезависимый; невалидный → `422` с конкретным кодом.

## Принятые решения по неоднозначностям

| Вопрос | Решение |
|---|---|
| Объём | API + Vue-страница + e2e + Docker |
| Скрытая категория | Только отключает свою акцию; товары покупаются |
| Комбинирование скидок | Последовательно, каждая к текущей сумме |
| Округление | Копейки внутри, half-up один раз по строке |
| База порогов | Сумма товаров после скидок, без доставки |
| Деление платежей | Пропорционально + largest remainder |
| Хранение каталога | JSON через интерфейс репозитория |
| Невалидный промокод | 422 с кодом и причиной |
| Подарок | Один фиксированный при пороге, цена 0, в платежи не входит |

### Дополнительные допущения

- Проценты — только целые (0–100).
- Мин. сумма промокода проверяется по сумме товаров **после** акции категории и личной скидки, **до** применения промокода (иначе циклическая зависимость).
- Дубли товаров в корзине объединяются; `quantity` 1..999.
- Остаток округления строки относится на последнюю применённую скидку.
- Функциональные/контрактные тесты API написаны на PHPUnit (диспатч Yii-приложения в процессе), а не на Codeception, чтобы уменьшить количество зависимостей.
- e2e обращается к приложению через `host.docker.internal:8080` (проброс порта Docker Desktop), так как асинхронный DNS-резолвер Chromium не разрешает имена сервисов через Docker DNS.
- Если в корзине товары только одного юрлица, возвращается один платёж (оплата делится между юрлицами, чьи товары есть в заказе).
- Порог подарка и порог бесплатной доставки — два независимых настраиваемых порога (формулировка «от определённой суммы» допускает оба чтения).

## Что не сделано / как бы сделал

Не сделано (сознательно, в рамках тестового): нет БД (каталог в JSON, корзина в памяти фронта); нет авторизации/CSRF (API stateless); проценты только целые.

Как бы сделал при расширении: корзину и заказы — в PostgreSQL/SQLite за интерфейсом репозитория (JSON оставить источником каталога); авторизацию — JWT + rate limiting; проценты — с двумя знаками (деньги внутри уже в копейках); e2e — добавить кейсы на граничные даты и два юрлица.

## Использование ИИ

ИИ-ассистент использовался для проработки архитектуры и спеки, генерации кода, тестов и Docker-конфигурации, а также ревью. Самостоятельно (вручную) сделано и исправлено:

- бизнес-правила и математика расчёта: последовательное применение скидок, округление half-up и реконсиляция, чтобы `base − lineTotal = Σ скидок` всегда сходилось;
- ошибки, найденные тестами и статанализом: распределение «largest remainder», типы параметров валидатора каталога, регистро-зависимые пути тестов (`tests/Api`, `tests/Unit`);
- баг фронтенда: скрытая категория «протекала» в каталог;
- окружение: ACL каталога, включение PHP-расширений, CA-бандл для Composer;
- Docker: единый образ, e2e-контейнер, обход DNS Chromium (`host.docker.internal`);
- финальное ревью всего кода и прогон всех проверок.

## Затраченное время

~2 часов (проектирование, backend, тесты, фронтенд, Docker, e2e, документация).
