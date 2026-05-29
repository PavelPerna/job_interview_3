# PHP Paginator — task 2

Paginator nad plain PHP arrays s REST API backendem a cistym JS frontendem.
Veskera konfigurace je bud v `config.yaml` nebo v URL.

Vyzaduje Docker, vse se spousti pres `make`.

## Pozadavky

| Nastroj | Verze |
|---|---|
| [Docker Engine](https://docs.docker.com/engine/install/) + Docker Compose V2 | Docker ≥ 24, Compose plugin (ne `docker-compose` V1) |
| `make` | GNU make |
| `awk`, `sed` | POSIX (pouziva `make sync` pro generovani konfigurace) |

> **Docker Desktop** na macOS/Windows splnuje vsechny zavislosti automaticky.

## Rychly start

```bash
make build   # vygeneruje .env + nginx.conf z config.yaml, pak docker compose build
make up      # totez + spusti kontejnery na pozadi
```

Otevrit http://localhost:8765 (port lze zmenit v `config.yaml` pod `client.port`).

## Makefile — prehled prikazu

### Sprava kontejneru

```bash
make up        # spusti kontejnery (nejdriv sync config)
make down      # zastavi a odstrani kontejnery
make restart   # down + up
make rebuild   # down + build + up  ← pouzijte po zmene PHP souboru
```

> `make up` / `make build` vzdy nejdriv zavolaji `make sync`, takze `.env`
> a `nginx.conf` jsou vzdy aktualni pred startem.

### Konfigurace

```bash
make sync      # vygeneruje .env a nginx.conf z config.yaml
```

Generovane soubory jsou v `.gitignore`, do gitu patri jen `config.yaml`
a `nginx.conf.template`.

### Testy a analyza (bezi uvnitr Docker obrazu)

```bash
make test        # PHPUnit — testdox vystup (bez integration testu)
make coverage    # HTML report do coverage/index.html (pres PCOV) — vyzaduje bezici kontejnery (make up)
make phpstan     # staticka analyza src/ na urovni 6
make pint        # autofix code style (PSR-12)
make pint-check  # jen zkontroluje, nic neopravuje (vhodne pro CI)
```

### PHP built-in server (bez Dockeru)

```bash
make local-serve    # spusti PHP built-in server na http://localhost:8081
make local-stop     # zastavi bezici server
make local-restart  # local-stop + local-serve
```

## Konfigurace (`config.yaml`)

```yaml
server:
  port: 9000        # PHP-FPM FastCGI port (uvnitr Dockeru)
client:
  port: 8765        # nginx port dostupny z prohlizece

pagination:
  default_per_page: 10
  per_page_options: [10, 20, 50]

datasets:
  employees:
    label: Employees
    file: data/employees.php
    columns:
      name: { label: Name, sort_enabled: true }
      # ...
    search_columns: [name, city]
```

Pridat novy dataset = pridat zaznam do `datasets`, PHP soubor do `data/`
a zavolat `make restart`. Pokud dataset pridavate poprve, je potreba `make rebuild`,
protoze PHP soubory jsou v obrazu.

## Architektura

```
nginx:8765  ──►  static files (public/)
            ──►  /api/*  ──►  php-fpm:9000  ──►  api.php
```

**Backend** (`api.php` + `src/`):
- `GET  /api/datasets` — seznam datasetu
- `GET  /api/datasets/{id}/config` — sloupce, per_page options, search_columns
- `POST /api/datasets/{id}/config` — validace runtime stavu, vraci merged config (stateless)
- `GET  /api/datasets/{id}/data?page=&per_page=&sort=&dir=&q=` — stranovana data

**Frontend** (`public/`):
- cisty HTML + vanilla JS, zadny framework ani build step
- stav aplkiace zije v URL parametrech, funguje bcak/forward tlacitko
- config se cachuje per-dataset, data se fetchuji pri kazde interakci

## Struktura projektu

```
api.php                 – REST API entry point (mimo webroot)
src/
  Paginator.php
  PaginatorSort.php
  PaginatorSearch.php
  SortOrder.php
  Router.php
  Api/
    DatasetController.php
data/                   – PHP soubory vracejici array[]
public/
  index.html            – staticky shell
  app.js                – JS klient
  style.css
tests/
config.yaml             – jediny konfiguraci soubor
nginx.conf.template     – template, nginx.conf se generuje pres make sync
```

## Bez Dockeru

Vsechny `make` targety pro testy a analyzu interně volají `docker run` nebo `docker compose exec`.
Pro provoz bez Dockeru je potreba:
- PHP 8.3+ CLI + php-fpm
- PCOV extension (`pecl install pcov`) — pro coverage
- `php8.3-xml`, `php8.3-mbstring`, `php8.3-curl`
- nginx s FastCGI proxy (viz `nginx.conf.template`)

Primé příkazy bez Makefile:

```bash
composer install
vendor/bin/phpunit --exclude-group integration     # unit testy
vendor/bin/phpunit --coverage-html coverage         # coverage (PCOV musi byt enabled)
vendor/bin/phpstan analyse src
vendor/bin/pint
```

Pro spusteni aplikace bez Dockeru pouzijte PHP built-in server:

```bash
make local-serve    # spusti server na http://localhost:8081
make local-stop     # zastavi server
make local-restart  # restart
```

> `make sync` (.env + nginx.conf generovani) bezi lokálně bez Dockeru — potrebuje pouze `awk` a `sed`.

## Co by slo doplnit

- stranovaci okno (1 … 4 5 6 … 20) misto vypsani vsech stranek
- abstrakce datovego zdroje pres interface (ted jen in-memory arrays)
- multi-column sort
