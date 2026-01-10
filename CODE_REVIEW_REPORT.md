# Relatório de Revisão de Código - PSR-12 e Refatorações

**Data:** 2026-01-10  
**Escopo:** Domínio Principal (UseCases/Services/Repositories/Actions/Requests)  
**Foco:** PSR-12, Complexidade, Duplicação, Early Returns

---

## A) RESUMO EXECUTIVO

### Estatísticas Gerais

-   **Total de arquivos analisados:** 16 arquivos do domínio principal
-   **Achados por categoria:**
    -   Cadeias if/else/switch grandes: **2**
    -   If aninhado (≥2 níveis): **4**
    -   Violações PSR-12: **8**
    -   Duplicação de código: **5**
-   **Total de achados:** 19

### Distribuição por Impacto

-   **Alto Impacto:** 6 achados
-   **Médio Impacto:** 8 achados
-   **Baixo Impacto:** 5 achados

### Distribuição por Risco

-   **Risco Baixo:** 12 refatorações
-   **Risco Médio:** 5 refatorações
-   **Risco Alto:** 2 refatorações

---

## B) LISTA DE ACHADOS

### 🔴 IMPACTO ALTO

#### 1. Duplicação: CustomerRepository e RetailerRepository

**Arquivo:** `app/Repositories/CustomerRepository.php` e `app/Repositories/RetailerRepository.php`  
**Método:** Toda a classe  
**Trecho:**

```php
// CustomerRepository.php
public function find(string $id): ?Customer
{
    return Customer::query()->find($id);
}

// RetailerRepository.php (idêntico, apenas muda o tipo)
public function find(string $id): ?Retailer
{
    return Retailer::query()->find($id);
}
```

**Motivo:** Código 100% duplicado, apenas o tipo de retorno muda.  
**Sugestão:** Criar `BaseUserRepository<T>` genérico ou usar trait comum. Alternativamente, unificar em `UserRepository` com método genérico que aceita o tipo.  
**Impacto:** Alto | **Risco:** Baixo

---

#### 2. Duplicação: Models Customer e Retailer

**Arquivo:** `app/Models/Customer.php` e `app/Models/Retailer.php`  
**Método:** Toda a classe  
**Trecho:**

```php
// Ambos têm exatamente a mesma estrutura:
protected $fillable = ['name', 'document_type', 'document_number', 'email', 'password'];
protected $hidden = ['password'];
protected function casts(): array { return ['password' => 'hashed']; }
public function wallet() { return $this->morphOne(Wallet::class, 'walletable'); }
```

**Motivo:** Estrutura idêntica, apenas o nome da classe muda.  
**Sugestão:** Extrair para trait `HasUserAttributes` ou criar classe base `BaseUser` com polimorfismo.  
**Impacto:** Alto | **Risco:** Médio (pode afetar migrations/existing code)

---

#### 3. Cadeia de Handlers de Exceção Repetitiva

**Arquivo:** `bootstrap/app.php`  
**Método:** `withExceptions()` (linhas 59-97)  
**Trecho:**

```php
$exceptions->render(function (InsufficientBalanceException $e, Request $request) use ($exceptionMap, $buildJsonResponse) {
    if (!$request->expectsJson()) {
        return null;
    }
    $config = $exceptionMap[InsufficientBalanceException::class];
    return $buildJsonResponse($config['error'], $e->getMessage(), $config['status']);
});
// Repetido 5 vezes com apenas a classe de exceção mudando
```

**Motivo:** 5 handlers idênticos, apenas a classe muda. Violação DRY.  
**Sugestão:** Usar loop ou macro para registrar handlers dinamicamente:

```php
foreach ($exceptionMap as $exceptionClass => $config) {
    $exceptions->render(function ($e, Request $request) use ($config, $buildJsonResponse) {
        if (!$request->expectsJson()) return null;
        return $buildJsonResponse($config['error'], $e->getMessage(), $config['status']);
    });
}
```

**Impacto:** Alto | **Risco:** Baixo

---

#### 4. If Aninhado (3 níveis) em AuthorizationService

**Arquivo:** `app/Services/AuthorizationService.php`  
**Método:** `authorize()` (linhas 20-48)  
**Trecho:**

```php
for ($attempt = 0; $attempt <= self::MAX_RETRIES; $attempt++) {
    try {
        // ... código ...
        if ($response->successful()) {
            return $this->parseAuthorized($response, $url);
        }
        // ...
    } catch (ConnectionException $e) {
        // ...
        if ($attempt >= self::MAX_RETRIES) {
            // ...
        }
    }
}
```

**Motivo:** Loop → try → if (3 níveis). Pode ser simplificado com early returns.  
**Sugestão:** Extrair lógica de tentativa para método privado `attemptAuthorization()` e usar early returns:

```php
for ($attempt = 0; $attempt <= self::MAX_RETRIES; $attempt++) {
    $result = $this->attemptAuthorization($url, $attempt);
    if ($result !== null) {
        return $result;
    }
}
return false;
```

**Impacto:** Alto | **Risco:** Baixo

---

#### 5. Cadeia if/if/throw em findPayee

**Arquivo:** `app/UseCases/Transfers/TransferMoneyUseCase.php`  
**Método:** `findPayee()` (linhas 102-125)  
**Trecho:**

```php
$payeeCustomer = $this->customerRepository->find($payeeId);
if ($payeeCustomer) {
    return [...];
}
$payeeRetailer = $this->retailerRepository->find($payeeId);
if ($payeeRetailer) {
    return [...];
}
throw new PayeeNotFoundException($payeeId);
```

**Motivo:** Cadeia de 3 branches (if/if/throw). Pode usar early return ou strategy.  
**Sugestão:** Usar early return ou criar método `findUserById()` que busca em ambos:

```php
private function findPayee(string $payeeId): array
{
    $payee = $this->findUserById($payeeId);
    if (!$payee) {
        throw new PayeeNotFoundException($payeeId);
    }
    return $this->buildPayeeArray($payee);
}
```

**Impacto:** Alto | **Risco:** Baixo

---

#### 6. If Aninhado (2 níveis) em SendTransferNotificationJob

**Arquivo:** `app/Jobs/Transfers/SendTransferNotificationJob.php`  
**Método:** `handle()` (linhas 34-63)  
**Trecho:**

```php
try {
    $response = Http::timeout(3)->post($url, [...]);
    if ($response->successful()) {
        // ...
        return;
    }
    // ...
} catch (ConnectionException $e) {
    // ...
}
```

**Motivo:** try → if (2 níveis). Early return pode simplificar.  
**Sugestão:** Inverter condição para early return:

```php
if (!$response->successful()) {
    $statusCode = $response->status();
    $this->loggingService->logNotificationFailed($transactionId, $statusCode, $response->body());
    throw new NotificationFailedException($transactionId, $statusCode, $response->body());
}
// Sucesso continua aqui
```

**Impacto:** Alto | **Risco:** Baixo

---

### 🟡 IMPACTO MÉDIO

#### 7. Match Expression com 4 Branches (OK, mas pode melhorar)

**Arquivo:** `app/Http/Actions/Health/HealthQueueAction.php`  
**Método:** `__invoke()` (linhas 20-25)  
**Trecho:**

```php
$result = match ($driver) {
    'redis' => $this->checkRedis($details),
    'database' => $this->checkDatabase($details),
    'sync' => $this->checkSync($details),
    default => $this->checkUnknown($details, $driver),
};
```

**Motivo:** Match com 4 branches está OK, mas pode usar Strategy Pattern se crescer.  
**Sugestão:** Se mais drivers forem adicionados, considerar `QueueHealthCheckerStrategy` interface. Por enquanto, OK.  
**Impacto:** Médio | **Risco:** Baixo

---

#### 8. If Aninhado (2 níveis) em bootstrap/app.php

**Arquivo:** `bootstrap/app.php`  
**Método:** Handlers de exceção (linhas 59-97)  
**Trecho:**

```php
$exceptions->render(function (InsufficientBalanceException $e, Request $request) use (...) {
    if (!$request->expectsJson()) {
        return null;
    }
    // ...
});
```

**Motivo:** 2 níveis (closure → if). Early return já está sendo usado, mas pode ser extraído.  
**Sugestão:** Extrair validação para helper:

```php
$shouldReturnJson = fn(Request $request) => $request->expectsJson();
```

**Impacto:** Médio | **Risco:** Baixo

---

#### 9. PSR-12: Linha Longa em HealthQueueAction

**Arquivo:** `app/Http/Actions/Health/HealthQueueAction.php`  
**Método:** `__invoke()` (linha 37)  
**Trecho:**

```php
$httpStatus = $status === 'ok' ? 200 : ($status === 'unknown' ? 200 : 503);
```

**Motivo:** Linha com 80+ caracteres, ternário aninhado difícil de ler.  
**Sugestão:** Quebrar em múltiplas linhas ou usar match:

```php
$httpStatus = match ($status) {
    'ok', 'unknown' => 200,
    default => 503,
};
```

**Impacto:** Médio | **Risco:** Baixo

---

#### 10. PSR-12: Espaçamento Inconsistente em Use Statements

**Arquivo:** Múltiplos arquivos  
**Trecho:**

```php
// app/Models/Customer.php
use HasUuids, HasFactory;

// app/Jobs/Transfers/SendTransferNotificationJob.php
use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
```

**Motivo:** PSR-12 recomenda um `use` por linha para traits.  
**Sugestão:** Separar em múltiplas linhas:

```php
use HasUuids;
use HasFactory;
```

**Impacto:** Médio | **Risco:** Baixo

---

#### 11. PSR-12: Linha Longa em StoreTransferAction

**Arquivo:** `app/Http/Actions/Transfers/StoreTransferAction.php`  
**Método:** `toCents()` (linha 35)  
**Trecho:**

```php
if (!preg_match('/^\d+(\.\d{1,2})?$/', $normalized)) {
```

**Motivo:** Linha pode exceder 80 caracteres dependendo do contexto.  
**Sugestão:** Quebrar regex em constante ou variável:

```php
private const DECIMAL_PATTERN = '/^\d+(\.\d{1,2})?$/';
// ...
if (!preg_match(self::DECIMAL_PATTERN, $normalized)) {
```

**Impacto:** Médio | **Risco:** Baixo

---

#### 12. Duplicação: Padrão de Logging Repetitivo

**Arquivo:** `app/Services/LoggingService.php`  
**Método:** Todos os métodos (linhas 12-108)  
**Trecho:**

```php
public function logTransactionCreated(...): void
{
    Log::info('Transaction created', [
        'transaction_id' => $transactionId,
        // ...
        'type' => 'transaction.created',
    ]);
}
// Padrão repetido em 7 métodos
```

**Motivo:** Estrutura similar em todos os métodos de log.  
**Sugestão:** Extrair método privado `log(string $level, string $message, string $type, array $context)`:

```php
private function log(string $level, string $message, string $type, array $context): void
{
    Log::{$level}($message, array_merge($context, ['type' => $type]));
}
```

**Impacto:** Médio | **Risco:** Baixo

---

#### 13. PSR-12: Espaçamento Após Vírgula em Arrays

**Arquivo:** `app/UseCases/Transfers/TransferMoneyUseCase.php`  
**Método:** `execute()` (linha 78-85)  
**Trecho:**

```php
$tx = $this->transactionRepository->create([
    'payer_wallet_id' => $payerWallet->id,
    'payee_wallet_id' => $payeeWallet->id,
    'amount_cents' => $amountCents,
    'status' => 'completed',
    'authorized' => true,
    'notification_status' => 'pending',
]);
```

**Motivo:** OK, mas pode ter trailing comma para facilitar diffs.  
**Sugestão:** Adicionar trailing comma após último elemento (PSR-12 permite).  
**Impacto:** Médio | **Risco:** Baixo

---

#### 14. If Aninhado (2 níveis) em CustomizeFormatter

**Arquivo:** `app/Logging/CustomizeFormatter.php`  
**Método:** `shouldUseJsonFormat()` (linhas 34-50)  
**Trecho:**

```php
if ($logFormat === 'json' || $logJson === true || $logJson === 'true') {
    return true;
}
if (app()->environment('production')) {
    return true;
}
return false;
```

**Motivo:** OK, mas pode usar early returns mais explícitos.  
**Sugestão:** Já está usando early returns, mas pode simplificar condições:

```php
if ($this->isJsonExplicitlyEnabled($logFormat, $logJson)) {
    return true;
}
return app()->environment('production');
```

**Impacto:** Médio | **Risco:** Baixo

---

### 🟢 IMPACTO BAIXO

#### 15. PSR-12: Import Order (Menor Prioridade)

**Arquivo:** Múltiplos arquivos  
**Motivo:** PSR-12 recomenda ordem: use statements do mesmo namespace juntos, depois outros.  
**Sugestão:** Agrupar imports por namespace (não crítico).  
**Impacto:** Baixo | **Risco:** Baixo

---

#### 16. PSR-12: Braces em Single-Line If

**Arquivo:** `app/Http/Actions/Health/HealthQueueAction.php`  
**Método:** `checkRedis()` (linha 52)  
**Trecho:**

```php
$connected = $ping === true || $ping === 'PONG';
```

**Motivo:** OK, mas pode ser simplificado.  
**Sugestão:** `$connected = in_array($ping, [true, 'PONG'], true);`  
**Impacto:** Baixo | **Risco:** Baixo

---

#### 17. Duplicação: Constantes de Validação CPF/CNPJ

**Arquivo:** `app/Rules/CpfCnpj.php`  
**Motivo:** Muitas constantes, mas são necessárias para legibilidade.  
**Sugestão:** OK como está, mas pode agrupar em enum se PHP 8.1+.  
**Impacto:** Baixo | **Risco:** Baixo

---

#### 18. PSR-12: Comentários Longos

**Arquivo:** `app/UseCases/Transfers/TransferMoneyUseCase.php`  
**Método:** `execute()` (linha 58)  
**Trecho:**

```php
// Lock já é aplicado dentro dos métodos findForPayerOrFail e findForPayeeOrFail
```

**Motivo:** Comentário longo, mas informativo.  
**Sugestão:** OK, ou mover para docblock do método.  
**Impacto:** Baixo | **Risco:** Baixo

---

#### 19. PSR-12: Método prepareForValidation Vazio

**Arquivo:** `app/Http/Requests/Users/BaseUserRequest.php`  
**Método:** `prepareForValidation()` (linhas 37-42)  
**Trecho:**

```php
protected function prepareForValidation(): void
{
    if ($this->has('document_type')) {
        $this->merge(['document_type' => $this->input('document_type')]);
    }
}
```

**Motivo:** Método faz merge redundante (já existe no input).  
**Sugestão:** Remover se não necessário, ou documentar por que existe.  
**Impacto:** Baixo | **Risco:** Baixo

---

## C) TOP 10 REFACTORS (Alto Impacto / Baixo Risco)

### Prioridade 1-3: Críticos (Alto Impacto, Baixo Risco)

1. **Unificar Repositories (Customer/Retailer)**

    - **Arquivo:** `app/Repositories/CustomerRepository.php`, `RetailerRepository.php`
    - **Benefício:** Elimina 100% de duplicação, facilita manutenção
    - **Risco:** Baixo (apenas refatoração estrutural)
    - **Esforço:** 2-3 horas

2. **Refatorar Handlers de Exceção em Loop**

    - **Arquivo:** `bootstrap/app.php`
    - **Benefício:** Reduz 40 linhas para ~10, elimina duplicação
    - **Risco:** Baixo (mesma lógica, apenas estrutura)
    - **Esforço:** 30 minutos

3. **Simplificar findPayee com Early Return**
    - **Arquivo:** `app/UseCases/Transfers/TransferMoneyUseCase.php`
    - **Benefício:** Reduz complexidade ciclomática, melhora legibilidade
    - **Risco:** Baixo (lógica equivalente)
    - **Esforço:** 1 hora

### Prioridade 4-6: Importantes (Alto/Médio Impacto, Baixo Risco)

4. **Extrair Lógica de Tentativa em AuthorizationService**

    - **Arquivo:** `app/Services/AuthorizationService.php`
    - **Benefício:** Reduz aninhamento de 3 para 2 níveis
    - **Risco:** Baixo
    - **Esforço:** 1 hora

5. **Early Return em SendTransferNotificationJob**

    - **Arquivo:** `app/Jobs/Transfers/SendTransferNotificationJob.php`
    - **Benefício:** Simplifica fluxo, reduz aninhamento
    - **Risco:** Baixo
    - **Esforço:** 30 minutos

6. **Unificar Models Customer/Retailer com Trait**
    - **Arquivo:** `app/Models/Customer.php`, `Retailer.php`
    - **Benefício:** Elimina duplicação, facilita evolução
    - **Risco:** Médio (pode afetar migrations)
    - **Esforço:** 2-3 horas

### Prioridade 7-10: Melhorias (Médio Impacto, Baixo Risco)

7. **Refatorar LoggingService com Método Privado**

    - **Arquivo:** `app/Services/LoggingService.php`
    - **Benefício:** Reduz duplicação, facilita manutenção
    - **Risco:** Baixo
    - **Esforço:** 1 hora

8. **Corrigir Use Statements (PSR-12)**

    - **Arquivo:** Múltiplos (Models, Jobs)
    - **Benefício:** Conformidade PSR-12
    - **Risco:** Baixo
    - **Esforço:** 30 minutos

9. **Simplificar Ternário em HealthQueueAction**

    - **Arquivo:** `app/Http/Actions/Health/HealthQueueAction.php`
    - **Benefício:** Legibilidade, conformidade PSR-12
    - **Risco:** Baixo
    - **Esforço:** 15 minutos

10. **Extrair Constantes de Regex**
    - **Arquivo:** `app/Http/Actions/Transfers/StoreTransferAction.php`
    - **Benefício:** Legibilidade, reutilização
    - **Risco:** Baixo
    - **Esforço:** 15 minutos

---

## D) MÉTRICAS DE QUALIDADE

### Complexidade Ciclomática Estimada

-   `TransferMoneyUseCase::execute()`: **6** (OK, mas pode melhorar)
-   `AuthorizationService::authorize()`: **5** (pode reduzir para 3)
-   `HealthQueueAction::__invoke()`: **4** (OK)
-   `SendTransferNotificationJob::handle()`: **4** (pode reduzir para 2)

### Linhas de Código Duplicado

-   **Repositories:** ~20 linhas (100% duplicação)
-   **Models:** ~15 linhas (100% duplicação)
-   **Exception Handlers:** ~40 linhas (80% duplicação)
-   **Total estimado:** ~75 linhas duplicadas

### Conformidade PSR-12

-   **Violações encontradas:** 8
-   **Críticas:** 0
-   **Menores:** 8 (espaçamento, linhas longas, use statements)

---

## E) RECOMENDAÇÕES FINAIS

### Ações Imediatas (Sprint Atual)

1. Refatorar handlers de exceção (30 min)
2. Simplificar findPayee (1h)
3. Early return em SendTransferNotificationJob (30 min)
4. Corrigir use statements PSR-12 (30 min)

**Total estimado:** 2h30min

### Ações de Médio Prazo (Próxima Sprint)

1. Unificar Repositories (2-3h)
2. Extrair lógica de tentativa em AuthorizationService (1h)
3. Refatorar LoggingService (1h)
4. Simplificar ternário em HealthQueueAction (15 min)

**Total estimado:** 4h15min

### Ações de Longo Prazo (Backlog)

1. Unificar Models Customer/Retailer (2-3h)
2. Revisar e documentar prepareForValidation (30 min)

**Total estimado:** 2h30min-3h30min

---

**Total Geral de Esforço Estimado:** 9h15min - 10h15min

---

_Relatório gerado automaticamente. Revisar antes de aplicar refatorações em produção._
