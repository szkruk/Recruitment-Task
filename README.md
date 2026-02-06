# User Management REST API

REST API dla zarządzania użytkownikami z wieloma adresami email. Zbudowane w Laravel 12.

## Funkcjonalności

- ✅ CRUD użytkowników (imię, nazwisko, telefon)
- ✅ Wiele adresów email przypisanych do użytkownika
- ✅ Wysyłka maili powitalnych na wszystkie adresy użytkownika
- ✅ Walidacja danych wejściowych
- ✅ REST API z JSON

## Wymagania

- PHP 8.2+
- Composer
- Docker & Docker Compose

## Instalacja

### 1. Sklonuj repozytorium

```bash
git clone <repo-url>
cd recruitment-task
```

### 2. Zainstaluj zależności

```bash
composer install
```

### 3. Skonfiguruj środowisko

```bash
cp .env.example .env
php artisan key:generate
```

### 4. Uruchom Docker (PostgreSQL + MailHog)

```bash
docker-compose up -d
```

### 5. Uruchom migracje

```bash
php artisan migrate
```

### 6. Uruchom serwer

```bash
php artisan serve
```

Aplikacja dostępna pod: `http://localhost:8000`

## Uruchamianie testów

### Szybki sposób (z Docker)

```bash
./scripts/run-tests.sh
```

Skrypt automatycznie:
1. Uruchamia testową bazę PostgreSQL
2. Wykonuje migracje
3. Uruchamia testy
4. Zatrzymuje kontener testowy

### Ręcznie

```bash
php artisan test
```

## Endpointy API

| Metoda | Endpoint | Opis |
|--------|----------|------|
| GET | `/api/users` | Lista wszystkich użytkowników |
| POST | `/api/users` | Stwórz nowego użytkownika |
| GET | `/api/users/{id}` | Pobierz użytkownika |
| PUT | `/api/users/{id}` | Zaktualizuj użytkownika |
| DELETE | `/api/users/{id}` | Usuń użytkownika |
| POST | `/api/users/{id}/send-welcome-emails` | Wyślij maile powitalne |

## Przykłady cURL

### Stwórz użytkownika

```bash
curl -X POST http://localhost:8000/api/users \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "first_name": "Jan",
    "last_name": "Kowalski",
    "phone": "123456789",
    "emails": ["jan@example.com", "jan.kowalski@example.com"]
  }'
```

**Odpowiedź (201 Created):**
```json
{
  "data": {
    "id": 1,
    "first_name": "Jan",
    "last_name": "Kowalski",
    "phone": "123456789",
    "emails": ["jan@example.com", "jan.kowalski@example.com"]
  }
}
```

### Pobierz listę użytkowników

```bash
curl http://localhost:8000/api/users \
  -H "Accept: application/json"
```

### Pobierz jednego użytkownika

```bash
curl http://localhost:8000/api/users/1 \
  -H "Accept: application/json"
```

### Zaktualizuj użytkownika

```bash
curl -X PUT http://localhost:8000/api/users/1 \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "first_name": "Janusz",
    "emails": ["nowy@example.com"]
  }'
```

### Usuń użytkownika

```bash
curl -X DELETE http://localhost:8000/api/users/1 \
  -H "Accept: application/json"
```

**Odpowiedź:** `204 No Content`

### Wyślij maile powitalne

```bash
curl -X POST http://localhost:8000/api/users/1/send-welcome-emails \
  -H "Accept: application/json"
```

**Odpowiedź:**
```json
{
  "message": "Emails were sent successfully."
}
```

## MailHog (podgląd maili)

Otwórz w przeglądarce: `http://localhost:8025`

Wszystkie wysłane maile są widoczne w interfejsie MailHog.

## Technologie

- Laravel 12
- PostgreSQL
- MailHog (dev mail server)
- PHPUnit (testy)
