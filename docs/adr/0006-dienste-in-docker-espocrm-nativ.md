# paperless-ngx und ONLYOFFICE in Docker, EspoCRM nativ

paperless-ngx (mit Postgres und Redis) und ONLYOFFICE laufen per Compose in Docker (Colima auf macOS), EspoCRM nativ mit
Homebrew (nginx, PHP 8.4, MariaDB). Zugangsdaten liegen nur in `~/Library/Application Support/Betreuung/dienste.env`,
nie im Repository. ONLYOFFICE erreicht EspoCRM über `host.docker.internal`, deshalb `ALLOW_PRIVATE_IP_ADDRESS`.
