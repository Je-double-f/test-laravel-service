# monitor-api

REST API на Laravel 13 и PHP 8.4. Репозиторий содержит сервер, миграции PostgreSQL 17, ограничения частоты запросов через Redis 8 и планировщик. Сервис запускается самостоятельно. Go, токен Telegram и исходники бота для этого не нужны.

[Справочник REST API](docs/api.md) · [Архитектура и эксплуатация](docs/architecture.md)

## Запуск

Понадобятся Docker с Compose v2, POSIX shell и OpenSSL. Выполняйте команды в корне этого репозитория. В Windows можно использовать WSL.

```sh
sh scripts/init.sh
sh scripts/local.sh up -d --build --wait
sh scripts/local.sh exec backend php artisan monitor:admin admin@example.org
curl -fsS http://127.0.0.1:8080/api/v1/health
```

Вместо `admin@example.org` укажите свой email. Команда создания Super Admin запросит пароль длиной от 12 до 128 символов. Скрипт инициализации создаёт локальный `.env` со случайными ключами и сохраняет существующий файл при повторном запуске. Если порт занят, измените `API_PORT` до запуска.

Ожидаемый ответ

```json
{"data":{"status":"UP","checks":{"postgres":true,"redis":true}}}
```

Команда `sh scripts/local.sh` запускает Compose с дополнительной сетью `monitor-rest-v1` для локального взаимодействия двух независимых проектов. Сеть создаётся автоматически. В неё входит только HTTP-контейнер этого репозитория. PostgreSQL и Redis доступны в приватной сети API. Исходники второго проекта могут находиться в любом каталоге.

Для работы без дополнительной Docker-сети используйте `docker compose up -d --build --wait`. Порт хоста привязан к `127.0.0.1`. Для подключения с другой машины настройте HTTPS на обратном прокси и ограничьте доступ к `/api/v1/bot/*` на уровне сети.

## Подключение клиента Telegram

1. В конфигурацию бота перенесите только значение `BOT_API_KEY`. Оно используется для служебных запросов. Храните ключ в секретах развёртывания.
2. В общей локальной сети бот обращается к `http://monitor-api/api/v1`. Для другой машины настройте у бота адрес опубликованного API.
3. После [входа](docs/api.md#вход-и-привязка) запросите `POST /api/v1/telegram/link` с пользовательским JWT. Передайте полученный код боту в личном чате через `/auth КОД`.
4. Запустите `sh scripts/local.sh exec backend php artisan monitor:sample ERROR`. Уведомления получают активные привязанные администраторы.

Открытая регистрация создаёт `ADMIN` со статусом `PENDING`. Суперадминистратор активирует аккаунт через `PATCH /api/v1/users/{id}/status` или команду `/users` бота. Сброс пароля завершается через `POST /api/v1/auth/reset`. Пароль остаётся в API.

## Тесты без Go и Telegram

```sh
sh scripts/test.sh
```

Тестовый Compose-проект получает временные секреты, свободный порт и пустые тома. Проверяются разделение слоёв, доменные правила, группировка ошибок, очистка, повторная доставка, HTTP-аутентификация и доступ по Telegram ID. Скрипт удаляет созданные им тестовые тома после проверки.

Если PHP и Composer установлены локально, можно отдельно проверить доменный слой

```sh
composer install
php tests/run.php --unit
```

Для PHP нужны mbstring, PDO PostgreSQL и Argon2id. Классы со строчными именами файлов загружаются через Composer classmap. После добавления классов обновите карту командой `composer dump-autoload -o` либо пересоберите образ.

## Управление локальным экземпляром

```sh
sh scripts/local.sh ps
sh scripts/local.sh logs --tail 50 backend
sh scripts/local.sh exec backend php artisan route:list
sh scripts/local.sh exec backend php artisan monitor:prune
sh scripts/local.sh down
```

Обычная остановка сохраняет тома. Бот продолжит работать независимо. При обновлении API сохраняйте локальный файл настроек и тома БД.
