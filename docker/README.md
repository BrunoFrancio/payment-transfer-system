# Docker Setup - PicPay Simplificado

## 📋 Pré-requisitos

-   Docker Engine 20.10+
-   Docker Compose 2.0+

## 🚀 Início Rápido

### 1. Configurar variáveis de ambiente

Copie o arquivo `.env.example` para `.env` (se não existir) e configure:

```bash
cp .env.example .env
```

Edite o `.env` com as seguintes configurações:

```env
APP_NAME="PicPay Simplificado"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=picpay
DB_USERNAME=picpay
DB_PASSWORD=picpay

REDIS_HOST=redis
REDIS_PORT=6379
QUEUE_CONNECTION=redis
```

### 2. Construir e iniciar os containers

```bash
# Construir e iniciar todos os serviços
docker-compose up -d --build

# Ver logs
docker-compose logs -f
```

### 3. Instalar dependências e configurar aplicação

```bash
# Entrar no container da aplicação
docker-compose exec app sh

# Dentro do container:
composer install
php artisan key:generate
php artisan migrate
php artisan db:seed  # Se houver seeders
```

Ou execute tudo de uma vez:

```bash
docker-compose exec app composer install
docker-compose exec app php artisan key:generate
docker-compose exec app php artisan migrate
```

### 4. Acessar a aplicação

-   **API**: http://localhost:8000
-   **Health Check**: http://localhost:8000/up

## 🛠️ Comandos Úteis

### Gerenciamento de containers

```bash
# Iniciar serviços
docker-compose up -d

# Parar serviços
docker-compose stop

# Parar e remover containers
docker-compose down

# Parar, remover containers e volumes
docker-compose down -v

# Reconstruir containers
docker-compose up -d --build

# Ver logs
docker-compose logs -f app
docker-compose logs -f queue
```

### Comandos Artisan

```bash
# Executar comandos artisan
docker-compose exec app php artisan migrate
docker-compose exec app php artisan db:seed
docker-compose exec app php artisan test

# Tinker
docker-compose exec app php artisan tinker
```

### Comandos Composer

```bash
# Instalar dependências
docker-compose exec app composer install

# Atualizar dependências
docker-compose exec app composer update

# Instalar pacote
docker-compose exec app composer require vendor/package
```

### Queue Worker

```bash
# Ver logs do queue worker
docker-compose logs -f queue

# Reiniciar queue worker
docker-compose restart queue
```

### Banco de Dados

```bash
# Acessar MySQL
docker-compose exec db mysql -u picpay -ppicpay picpay

# Backup do banco
docker-compose exec db mysqldump -u picpay -ppicpay picpay > backup.sql

# Restaurar backup
docker-compose exec -T db mysql -u picpay -ppicpay picpay < backup.sql
```

### Redis

```bash
# Acessar Redis CLI
docker-compose exec redis redis-cli

# Limpar cache Redis
docker-compose exec redis redis-cli FLUSHALL
```

## 📁 Estrutura de Arquivos Docker

```
docker/
├── nginx/
│   └── default.conf      # Configuração do Nginx
├── php/
│   └── local.ini         # Configurações PHP
└── mysql/
    └── my.cnf            # Configurações MySQL
```

## 🔧 Serviços Disponíveis

-   **app**: Aplicação Laravel (PHP-FPM)
-   **nginx**: Servidor web
-   **db**: MySQL 8.0
-   **redis**: Redis para cache e queue
-   **queue**: Worker de filas

## 🧪 Executar Testes

```bash
# Todos os testes
docker-compose exec app php artisan test

# Testes específicos
docker-compose exec app php artisan test --filter=TransferTest

# Com cobertura
docker-compose exec app php artisan test --coverage
```

## 🐛 Debug

### Ver logs da aplicação

```bash
docker-compose logs -f app
```

### Entrar no container

```bash
docker-compose exec app sh
```

### Verificar conexão com banco

```bash
docker-compose exec app php artisan tinker
>>> DB::connection()->getPdo();
```

## 📝 Notas

-   Os volumes são persistidos, então dados do banco e cache não são perdidos ao reiniciar
-   Para desenvolvimento, use `docker-compose.dev.yml` para override de configurações
-   O queue worker reinicia automaticamente em caso de falha
-   Portas padrão podem ser alteradas no `.env`
