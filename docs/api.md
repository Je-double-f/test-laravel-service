# REST API v1

Локальный базовый адрес — `http://127.0.0.1:8080/api/v1`. Для тела запроса используйте `Content-Type: application/json`, для ответов `Accept: application/json`. Успех возвращается в поле `data`, ошибка в поле `error`. По умолчанию успешный ответ имеет статус 200. Значения в угловых скобках ниже заменяйте локально.

## Вход и привязка

Первого Super Admin создайте через `php artisan monitor:admin admin@example.org`, как описано в [инструкции](../readme.md). Для входа отправьте запрос из HTTP-клиента.

```http
POST /api/v1/auth/login
Content-Type: application/json

{"email":"admin@example.org","password":"<ваш_пароль>"}
```

Пример ответа

```json
{
  "data": {
    "access_token": "<JWT>",
    "token_type": "Bearer",
    "expires_in": 900,
    "refresh_token": "<одноразовый_токен_обновления>"
  }
}
```

Для методов аккаунта передавайте `Authorization: Bearer <JWT>`. Access JWT действует 15 минут. Сессия ограничена 30 днями с момента входа. При каждом обновлении используйте новый refresh-токен. Сервер хранит его хеш. Все проверки прав используют актуальное состояние аккаунта и сессии в PostgreSQL.

```http
POST /api/v1/telegram/link
Authorization: Bearer <JWT>
Accept: application/json
```

Скопируйте `data.code` и отправьте боту `/auth КОД` в личном чате. Для кода действуют ограничение в 300 секунд и однократное использование. Повторный запрос заменяет предыдущий код того же назначения. Одна учётная запись связывается с одним Telegram ID.

## Публичные методы

| Метод и путь | Входные поля | Результат |
|---|---|---|
| `GET /health` | Нет | `status` и `checks.postgres`, `checks.redis`. При DOWN статус HTTP 503 |
| `POST /auth/register` | `email`, `password`, `password_confirmation` | 201, профиль PENDING с ролью ADMIN |
| `POST /auth/login` | `email`, `password` | Пара токенов для ACTIVE |
| `POST /auth/refresh` | `refresh_token` | Новая пара токенов, предыдущий refresh недействителен |
| `POST /auth/reset` | `code` из Telegram, `password`, `password_confirmation` | Обновление своего пароля и отзыв всех сессий |

Пароль при регистрации и сбросе должен содержать 12–128 символов. Отправляйте пароль только через API. Для сброса выберите `/reset_password` и подтвердите запрос в личном чате. Бот выдаст отдельный одноразовый код. Он не подходит для привязки. После успешной смены пароля нужно войти снова.

## Методы аккаунта

| Метод и путь | Параметры | Результат |
|---|---|---|
| `GET /me` | Нет | Профиль текущего пользователя |
| `POST /auth/logout` | Необязательное булево `all` | Отзыв текущей сессии или всех при `true` |
| `POST /telegram/link` | Нет | `code` и `expires_in` |
| `DELETE /telegram/link` | JSON с полем `password` | Удаление привязки, отмена кодов и ожидающих уведомлений |
| `GET /users` | `page`, по 10 записей | Список аккаунтов. Только Super Admin |
| `PATCH /users/{id}/status` | `status` равен `ACTIVE` либо `BLOCKED` | Активация, разблокировка или блокировка Admin. Только Super Admin |
| `PATCH /users/{id}/role` | `role` равен `ADMIN` либо `SUPER_ADMIN` | Изменение роли другого активного аккаунта с отзывом сессий. Только Super Admin |
| `GET /logs` | `level`, `source`, `page`, `size` | Группы событий по убыванию времени последнего появления |
| `GET /errors` | Те же фильтры | Группы от ERROR до EMERGENCY |
| `GET /logs/{id}` | ID группы в пути | Подробные сведения и `trace` |
| `GET /stats` | `hours` от 1 до 72, по умолчанию 24 | Статистика за указанный период с шагом в минуту |

Профиль содержит `id`, `email`, `role`, `status` и `telegram_linked`. При блокировке сессии отзываются. Для восстановления входа после разблокировки запрашивается новая пара токенов.

### Пример активации

```http
PATCH /api/v1/users/2/status
Authorization: Bearer <JWT_SUPER_ADMIN>
Content-Type: application/json

{"status":"ACTIVE"}
```

### Пример просмотра ошибок

Значения `level` перечислены в [таблице хранения](architecture.md#журнал). Для `source` допустимы `laravel` и `bot`. Нумерация страниц начинается с 1. Размер страницы от 1 до 50, по умолчанию 10.

```http
GET /api/v1/errors?level=ERROR&source=laravel&page=1&size=10
Authorization: Bearer <JWT>
```

```json
{
  "data": [
    {
      "id": 12,
      "source": "laravel",
      "level": "ERROR",
      "code": "sample_event",
      "first_seen_at": "2026-12-23 09:03:13+00",
      "last_seen_at": "2026-12-23 09:04:58+00",
      "occurrences_count": 3
    }
  ]
}
```

Для `GET /logs/12` поле `data` содержит один объект и дополнительно `trace`, массив кадров с полями `file`, `line`, `function` без аргументов.

### Пример ответа статистики

```json
{
  "data": {
    "hours": 24,
    "total": 5,
    "levels": {
      "DEBUG": 0, "INFO": 2, "NOTICE": 0, "WARNING": 0,
      "ERROR": 3, "CRITICAL": 0, "ALERT": 0, "EMERGENCY": 0
    },
    "unique_errors": 1,
    "outages": 0
  }
}
```

## Служебные методы бота

Используются только Go-сервисом. `Authorization: Bearer <BOT_API_KEY>` содержит внутренний ключ. Токен от BotFather передаётся исключительно клиенту Telegram. Служебный ключ даёт боту право выполнять запросы от имени привязанного пользователя. Его нельзя публиковать или выдавать клиентам.

| Метод и путь | Параметры | Результат |
|---|---|---|
| `GET /bot/recipients` | Нет | Telegram ID активных администраторов для проверки доступности |
| `POST /bot/bind` | `telegram_id`, `code` | Привязанный профиль |
| `POST /bot/events` | `code`, необязательный массив `trace` до 12 кадров | Регистрация ошибки или события Go |
| `POST /bot/alerts/claim` | Нет | Резерв до пяти уведомлений на 120 секунд |
| `POST /bot/alerts/{id}/ack` | `lease` и необязательный `failed` | Завершение конкретной доставки |

В `/bot/events` разрешены коды `poll_failed`, `delivery_failed`, `api_failed`, `worker_failed`, `backend_unavailable` и `backend_recovered`. Кадр содержит только базовое имя файла Go, номер строки и при необходимости имя функции. Произвольные сообщения и содержимое входящих запросов не нужны.

При резервировании каждой доставки возвращаются поля `id`, `event_id`, `chat_id`, `kind`, `amount`, `source`, `level`, `code`, `last_seen_at` и `lease`. При успехе передайте `{"lease":"<полученное_значение>"}`. При окончательном отказе добавьте `"failed":true`. При временном сбое пропустите подтверждение.

### Служебные методы от имени администратора

Для следующих методов дополнительно требуется заголовок `X-Telegram-Id: <числовой_ID>`. Бот берёт ID из личного сообщения или нажатия кнопки. Laravel проверяет привязку, статус и права при каждом запросе.

| Метод и путь | Назначение |
|---|---|
| `GET /bot/me` | Профиль |
| `GET /bot/users` | Список администраторов для Super Admin |
| `PATCH /bot/users/{id}/status` | Изменение статуса для Super Admin |
| `GET /bot/logs` | Журнал |
| `GET /bot/errors` | Ошибки |
| `GET /bot/logs/{id}` | Сведения о событии |
| `GET /bot/stats` | Статистика |
| `POST /bot/reset` | Запрос кода восстановления текущего аккаунта на 5 минут |

Фильтры и ответы для общих операций совпадают с методами аккаунта.

## Обработка ошибок

| HTTP | Пример поля `error` | Действие |
|---|---|---|
| 401 | `invalid_credentials`, `invalid_token` | Проверить учётные данные или войти заново |
| 403 | `account_inactive`, `forbidden`, `not_linked` | Проверить статус, роль или привязку |
| 404 | `not_found` | Проверить ID |
| 409 | `email_taken`, `already_bound`, `stale_lease` | Уточнить текущее состояние |
| 422 | `validation`, `invalid_code` | Проверить имена полей в `fields` или запросить новый код |
| 429 | `http_429` | Повторить после задержки, указанной в `Retry-After` |
| 500 | `internal_error` | Проверить журнал и состояние зависимостей |
| 503 | `data.status` равен `DOWN` на маршруте health | Проверить PostgreSQL и доступность Laravel |

Общий лимит публичных методов авторизации составляет 15 запросов в минуту с одного IP. Создание кода привязки и кода сброса ограничено 10 запросами в минуту для каждого из этих маршрутов, подтверждение привязки — 20. Для бота учитывается адрес его HTTP-клиента.
