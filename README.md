# Sistema de Transferências - Desafio Backend

API RESTful para transferências de dinheiro entre usuários.

## 📋 Sobre o Desafio

Sistema de transferências monetárias com as seguintes características:

-   **Usuários**: Comuns (Customer) e Lojistas (Retailer)
-   **Regras de Transferência**:
    -   Usuários comuns podem enviar dinheiro para outros usuários comuns e para lojistas
    -   Lojistas **não podem** enviar dinheiro
    -   Validação de saldo antes da transferência
-   **Integrações Externas**:
    -   Autorizador externo (GET `https://util.devi.tools/api/v2/authorize`)
    -   Notificação assíncrona (POST `https://util.devi.tools/api/v1/notify`)
-   **Garantias**:
    -   Transações atômicas com rollback automático
    -   Locks pessimistas para evitar condições de corrida
    -   Notificação assíncrona com retry automático

## 🏗️ Arquitetura e Decisões Técnicas

### Padrões Utilizados

-   **Use Cases**: Lógica de negócio isolada em `TransferMoneyUseCase`
-   **Services**: Serviços especializados (`AuthorizationService`, `LoggingService`)
-   **Repositories**: Abstração de acesso a dados com interfaces
-   **Jobs Assíncronos**: Notificações processadas em background com `afterCommit()`
-   **Form Requests**: Validação de entrada com regras customizadas

### Decisões Importantes

1. **Transações Atômicas**: Toda transferência é envolvida em `DB::transaction()` com 3 tentativas
2. **Locks Pessimistas**: Uso de `lockForUpdate()` nas wallets para evitar race conditions
3. **Jobs After Commit**: `SendTransferNotificationJob::dispatch()->afterCommit()` garante que a notificação só é enviada após commit da transação
4. **Retry Logic**: Autorizador externo tem retry com exponential backoff (máx 2 tentativas)
5. **Validação Unicidade Global**: Email e documento (CPF/CNPJ) são únicos entre `customers` e `retailers`

## 🚀 Como Rodar

### Pré-requisitos

-   Docker Engine 20.10+
-   Docker Compose 2.0+

### Setup Inicial

```bash
# Clone o repositório
git clone <repo-url>
cd <diretorio-do-projeto>

# Configure o ambiente (cria containers, instala dependências, roda migrations)
make setup
```

O comando `make setup` executa:

-   `docker-compose up -d --build` - Constrói e inicia os containers
-   `composer install` - Instala dependências PHP
-   `php artisan key:generate` - Gera chave de aplicação
-   `php artisan migrate` - Executa migrations

### Comandos Úteis (Makefile)

```bash
make help          # Lista todos os comandos disponíveis
make up            # Inicia os containers
make down          # Para e remove os containers
make logs          # Mostra logs dos containers
make shell         # Abre shell no container da aplicação
make test          # Executa os testes
make migrate       # Executa as migrations
make migrate-fresh # Recria o banco de dados (apaga tudo)
make seed          # Executa os seeders
make queue         # Inicia o queue worker manualmente
make db            # Acessa o MySQL via CLI
make redis         # Acessa o Redis CLI
make clean         # Remove containers, volumes e imagens
```

### Acessar a Aplicação

-   **API**: http://localhost:8000
-   **Health Check**: http://localhost:8000/up

## 📡 Endpoint Principal

### POST `/transfer`

Realiza uma transferência de dinheiro entre usuários.

**Rate Limit**: 10 requisições por minuto (middleware `throttle:10,1`)

#### Request

```bash
curl -X POST http://localhost:8000/transfer \
  -H "Content-Type: application/json" \
  -d '{
    "value": 100.50,
    "payer": "019ba5a7-326d-71c2-addf-81d11c11e996",
    "payee": "019ba5a7-327a-72b0-a8af-8ce53a34ec09"
  }'
```

**Body (JSON):**

```json
{
    "value": 100.5,
    "payer": "uuid-do-pagador",
    "payee": "uuid-do-recebedor"
}
```

**Validações:**

-   `value`: obrigatório, numérico, maior que 0, até 2 casas decimais
-   `payer`: obrigatório, UUID válido, deve ser um Customer (não pode ser Retailer)
-   `payee`: obrigatório, UUID válido, diferente de `payer`, pode ser Customer ou Retailer

#### Response

**Sucesso (201 Created):**

```json
{
    "transactionId": "019ba5a7-328b-73c1-b9bf-9df64b45fa10",
    "status": "completed",
    "amount_cents": 10050,
    "notification_status": "pending"
}
```

**Erros Comuns:**

-   **422 Unprocessable Entity**: Validação falhou (saldo insuficiente, lojista tentando enviar, etc.)

    ```json
    {
        "error": "Saldo insuficiente",
        "message": "Saldo insuficiente. Saldo disponível: R$ 50,00, valor necessário: R$ 100,50"
    }
    ```

-   **403 Forbidden**: Transferência não autorizada pelo serviço externo

    ```json
    {
        "error": "Transferência não autorizada",
        "message": "Transferência não autorizada pelo serviço externo."
    }
    ```

-   **404 Not Found**: Payer ou payee não encontrado
    ```json
    {
        "error": "Recebedor não encontrado",
        "message": "Recebedor não encontrado: uuid-invalido"
    }
    ```

## 🧪 Testes

### Executar Todos os Testes

```bash
# Via Makefile
make test

# Ou diretamente
docker-compose exec app php artisan test
```

### Executar Testes Específicos

```bash
# Testes de Feature (integração)
docker-compose exec app php artisan test --filter=TransferTest

# Testes Unitários
docker-compose exec app php artisan test --filter=TransferMoneyUseCaseTest

# Testes de Unicidade
docker-compose exec app php artisan test --filter=CustomerRetailerUniquenessTest
```

### Cobertura de Testes

-   ✅ Transferência customer → customer
-   ✅ Transferência customer → retailer
-   ✅ Validação de saldo insuficiente
-   ✅ Lojista não pode enviar dinheiro
-   ✅ Autorização externa falhando
-   ✅ Payee não encontrado
-   ✅ Valores inválidos (zero, negativo, formato)
-   ✅ Atomicidade da transação
-   ✅ Valores decimais corretos
-   ✅ Unicidade de email e documento entre tabelas

## 🔌 Integrações Externas

### Autorizador Externo

**Endpoint**: `GET https://util.devi.tools/api/v2/authorize`

-   **Retry**: Máximo 2 tentativas com exponential backoff
-   **Timeout**: 3 segundos por tentativa
-   **Resposta Esperada**: `{ "data": { "authorization": true/false } }`
-   **Comportamento**: Se falhar após retries, transferência é rejeitada (403)

### Notificação

**Endpoint**: `POST https://util.devi.tools/api/v1/notify`

-   **Processamento**: Assíncrono via Queue (Redis)
-   **Garantia**: Job só executa após commit da transação (`afterCommit()`)
-   **Retry**: 3 tentativas com backoff [10s, 30s, 60s, 120s, 300s]
-   **Status**: `pending` → `sent` (sucesso) ou `failed` (após esgotar tentativas)
-   **Observação**: Serviço pode estar instável, mas não bloqueia a transferência

## 📁 Estrutura do Projeto

```
app/
├── Exceptions/          # Exceções customizadas
├── Http/
│   ├── Actions/         # Actions (Single Action Controllers)
│   └── Requests/        # Form Requests de validação
├── Jobs/                # Jobs assíncronos
├── Models/              # Models Eloquent
├── Providers/           # Service Providers
├── Repositories/        # Repositories com interfaces
├── Rules/               # Regras de validação customizadas
├── Services/            # Serviços de domínio
└── UseCases/            # Casos de uso (lógica de negócio)

database/
├── factories/           # Factories para testes
├── migrations/          # Migrations do banco
└── seeders/            # Seeders

tests/
├── Feature/             # Testes de integração
└── Unit/                # Testes unitários
```

## 🔒 Segurança e Validações

-   **Senha**: Campo obrigatório, mínimo 8 caracteres, hash automático
-   **Email**: Único globalmente (customers + retailers)
-   **CPF/CNPJ**: Único globalmente respeitando tipo (cpf/cnpj)
-   **Rate Limiting**: 10 requisições/minuto no endpoint de transferência
-   **Transações Atômicas**: Rollback automático em caso de erro
-   **Locks**: Prevenção de race conditions em atualizações de saldo

## 📝 Notas Importantes

1. **Valores Monetários**: Armazenados em centavos (inteiros) para evitar problemas de precisão
2. **Jobs Assíncronos**: Queue worker deve estar rodando (`make queue` ou container `queue`)
3. **Banco de Dados**: MySQL 8.0 com suporte a transações e locks
4. **Cache/Queue**: Redis para filas e cache
5. **Logs**: Todas as operações importantes são logadas via `LoggingService`

## 📊 Logging Estruturado (JSON)

O sistema suporta logging em formato JSON para melhor observabilidade em produção, mantendo logs legíveis em desenvolvimento.

### Ativação

O formato JSON é ativado automaticamente em **produção** (`APP_ENV=production`). Para ativar manualmente em qualquer ambiente, configure:

```env
# Opção 1: Usar LOG_FORMAT
LOG_FORMAT=json

# Opção 2: Usar LOG_JSON
LOG_JSON=true
```

### Formato dos Logs

**Desenvolvimento (formato legível):**

```
[2026-01-10 14:30:45] local.INFO: Transaction created {"transaction_id":"019ba5a7-328b-73c1-b9bf-9df64b45fa10","amount_cents":10050,"payer_id":"019ba5a7-326d-71c2-addf-81d11c11e996","payee_id":"019ba5a7-327a-72b0-a8af-8ce53a34ec09","type":"transaction.created"}
```

**Produção (formato JSON):**

```json
{
    "message": "Transaction created",
    "context": {
        "transaction_id": "019ba5a7-328b-73c1-b9bf-9df64b45fa10",
        "amount_cents": 10050,
        "payer_id": "019ba5a7-326d-71c2-addf-81d11c11e996",
        "payee_id": "019ba5a7-327a-72b0-a8af-8ce53a34ec09",
        "type": "transaction.created"
    },
    "level": 200,
    "level_name": "INFO",
    "channel": "local",
    "datetime": {
        "date": "2026-01-10 14:30:45.123456",
        "timezone_type": 3,
        "timezone": "UTC"
    },
    "extra": {}
}
```

### Benefícios do JSON

-   **Parsing automático**: Ferramentas como ELK, CloudWatch, Datadog podem processar automaticamente
-   **Estrutura consistente**: Facilita queries e filtros em sistemas de log aggregation
-   **Contexto preservado**: Todos os metadados são mantidos de forma estruturada
-   **Compatibilidade**: Funciona com ferramentas modernas de observabilidade

## 🐛 Troubleshooting

### Queue não processa jobs

```bash
# Verificar se o container queue está rodando
docker-compose ps

# Iniciar queue worker manualmente
make queue

# Ver logs do queue
make queue-logs
```

### Erro de conexão com banco

```bash
# Verificar se o banco está saudável
docker-compose exec db mysqladmin ping -h localhost -u root -proot

# Ver logs do banco
docker-compose logs db
```

### Testes falhando

```bash
# Recriar banco de dados
make migrate-fresh

# Executar testes novamente
make test
```

## 📄 Licença

Este projeto foi desenvolvido como parte de um desafio técnico backend.

---

**Desenvolvido com Laravel 12** 🚀
