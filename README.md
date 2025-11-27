# Example App (Laravel 12 + Sail)

Проект на Laravel 12 с API для управления слотами и холдами.

## 🔹 Требования

- PHP 8.2+
- MySQL 8+
- Composer
- Docker + Docker Compose (для Sail)

## Установка

1. Клонируем проект:

```bash
git clone <repo-url> example-app
cd example-app
```

2. Устанавливаем зависимости:
```bash
composer install
```

3. Копируем .env файл:
```bash
cp .env.example .env
```

4. Вводим данные по ДБ

5. Собираем контейнеры:
```bash
./vendor/bin/sail up -d
```

6. Миграции:
```bash
./vendor/bin/sail artisan migrate
```

7. Тесты:
```bash
./vendor/bin/sail artisan test
```

### Примечание
Дополнительно к ТЗ сделаны функциональные HTTP-тесты.
Тесты запускаются в той же БД - в тестовом задание решил не усложнять 
и создавать отдельную БД.
