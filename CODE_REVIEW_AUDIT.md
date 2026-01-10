# Re-Auditoria do Codebase - Status das Refatorações

**Data:** 2026-01-10  
**Baseado em:** CODE_REVIEW_REPORT.md  
**Objetivo:** Verificar status atual de cada item do relatório original

---

## STATUS DOS ITENS DO RELATÓRIO

### 1. bootstrap/app.php: Handlers de Exceção

**Status:** ❌ **AINDA PENDENTE**

**Evidência:**

```php
// bootstrap/app.php (linhas 59-97)
$exceptions->render(function (InsufficientBalanceException $e, Request $request) use ($exceptionMap, $buildJsonResponse) {
    if (!$request->expectsJson()) {
        return null;
    }
    $config = $exceptionMap[InsufficientBalanceException::class];
    return $buildJsonResponse($config['error'], $e->getMessage(), $config['status']);
});
// Repetido 5 vezes (linhas 59, 67, 75, 83, 91)
```

**Análise:** Handlers ainda estão repetitivos. O `$exceptionMap` existe (linhas 36-57), mas os handlers não foram refatorados para usar loop. Cada handler tem 5 linhas idênticas, apenas mudando a classe de exceção.

---

### 2. TransferMoneyUseCase: findPayee

**Status:** ❌ **AINDA PENDENTE**

**Evidência:**

```php
// app/UseCases/Transfers/TransferMoneyUseCase.php (linhas 102-125)
private function findPayee(string $payeeId): array
{
    $payeeCustomer = $this->customerRepository->find($payeeId);

    if ($payeeCustomer) {
        return [
            'entity' => $payeeCustomer,
            'type' => Customer::class,
            'id' => (string) $payeeCustomer->id,
        ];
    }

    $payeeRetailer = $this->retailerRepository->find($payeeId);

    if ($payeeRetailer) {
        return [
            'entity' => $payeeRetailer,
            'type' => Retailer::class,
            'id' => (string) $payeeRetailer->id,
        ];
    }

    throw new PayeeNotFoundException($payeeId);
}
```

**Análise:** Método `findPayee` existe, mas ainda mantém a estrutura if/if/throw. Não foi refatorado para usar early return ou método auxiliar. A duplicação na construção do array de retorno persiste.

---

### 3. HealthQueueAction: Match e Ternário

**Status:** ⚠️ **PARCIALMENTE RESOLVIDO**

**Evidência:**

```php
// app/Http/Actions/Health/HealthQueueAction.php (linha 20-25)
$result = match ($driver) {
    'redis' => $this->checkRedis($details),
    'database' => $this->checkDatabase($details),
    'sync' => $this->checkSync($details),
    default => $this->checkUnknown($details, $driver),
};
```

**Mas ainda tem:**

```php
// app/Http/Actions/Health/HealthQueueAction.php (linha 37)
$httpStatus = $status === 'ok' ? 200 : ($status === 'unknown' ? 200 : 503);
```

**Análise:**

-   ✅ Match expression está sendo usado corretamente (4 branches)
-   ❌ Ternário aninhado ainda existe na linha 37. Deveria usar match:

```php
$httpStatus = match ($status) {
    'ok', 'unknown' => 200,
    default => 503,
};
```

---

### 4. StoreTransferAction: Regex em Constante

**Status:** ❌ **AINDA PENDENTE**

**Evidência:**

```php
// app/Http/Actions/Transfers/StoreTransferAction.php (linha 35)
if (!preg_match('/^\d+(\.\d{1,2})?$/', $normalized)) {
    throw ValidationException::withMessages(['value' => 'Formato inválido. Use até 2 casas decimais.']);
}
```

**Análise:** Regex ainda está inline. Não foi extraída para constante de classe. A linha tem 80+ caracteres e viola PSR-12.

---

### 5. Models Customer/Retailer: Duplicação

**Status:** ❌ **AINDA PENDENTE**

**Evidência:**

```php
// app/Models/Customer.php (linhas 11-35)
use HasUuids, HasFactory;  // ❌ PSR-12: traits em uma linha

protected $fillable = [
    'name', 'document_type', 'document_number', 'email', 'password'
];
protected $hidden = ['password'];
protected function casts(): array { return ['password' => 'hashed']; }
public function wallet() { return $this->morphOne(Wallet::class, 'walletable'); }
```

```php
// app/Models/Retailer.php (linhas 11-35)
use HasUuids, HasFactory;  // ❌ PSR-12: traits em uma linha

// Estrutura 100% idêntica ao Customer
```

**Análise:**

-   ❌ Models ainda estão 100% duplicados
-   ❌ Traits em uma linha só (violação PSR-12)
-   ❌ Nenhuma tentativa de unificação com trait ou classe base

---

### 6. Repositories Customer/Retailer: Duplicação

**Status:** ❌ **AINDA PENDENTE**

**Evidência:**

```php
// app/Repositories/CustomerRepository.php (linhas 10-18)
public function find(string $id): ?Customer
{
    return Customer::query()->find($id);
}

public function findOrFail(string $id): Customer
{
    return Customer::query()->findOrFail($id);
}
```

```php
// app/Repositories/RetailerRepository.php (linhas 10-18)
// Código 100% idêntico, apenas muda o tipo de retorno
```

**Análise:** Repositories ainda estão 100% duplicados. Nenhuma refatoração foi aplicada.

---

### 7. AuthorizationService: Aninhamento

**Status:** ❌ **AINDA PENDENTE**

**Evidência:**

```php
// app/Services/AuthorizationService.php (linhas 24-45)
for ($attempt = 0; $attempt <= self::MAX_RETRIES; $attempt++) {
    try {
        /** @var Response $response */
        $response = Http::timeout(self::TIMEOUT_SECONDS)->get($url);

        if ($response->successful()) {
            return $this->parseAuthorized($response, $url);
        }

        $this->logFailure($url, $response->status(), $response->body());
        return false;
    } catch (ConnectionException $e) {
        $this->loggingService->logExternalServiceTimeout('authorization', $url);

        if ($attempt >= self::MAX_RETRIES) {  // 3 níveis de aninhamento
            $this->logFailure($url, 0, 'Max retries exceeded: ' . $e->getMessage());
            return false;
        }

        $this->backoff($attempt);
    }
}
```

**Análise:** Ainda mantém 3 níveis de aninhamento (for → try → if). Não foi extraído método `attemptAuthorization()` como sugerido.

---

### 8. SendTransferNotificationJob: Early Return

**Status:** ❌ **AINDA PENDENTE**

**Evidência:**

```php
// app/Jobs/Transfers/SendTransferNotificationJob.php (linhas 41-57)
try {
    /** @var Response $response */
    $response = Http::timeout(3)->post($url, [
        'transactionId' => $tx->id,
        'amount_cents' => $tx->amount_cents,
    ]);

    if ($response->successful()) {  // 2 níveis: try → if
        $this->transactionRepository->update($transactionId, ['notification_status' => 'sent']);
        $this->loggingService->logNotificationSent($transactionId);
        return;
    }

    $statusCode = $response->status();
    $this->loggingService->logNotificationFailed($transactionId, $statusCode, $response->body());
    throw new NotificationFailedException($transactionId, $statusCode, $response->body());
} catch (ConnectionException $e) {
    // ...
}
```

**Análise:** Ainda mantém estrutura try → if (2 níveis). Não foi invertido para early return. O código dentro do `if ($response->successful())` poderia estar no nível superior após verificação negativa.

---

### 9. PSR-12: Traits em Uma Linha

**Status:** ❌ **AINDA PENDENTE**

**Evidência:**

```php
// app/Models/Customer.php (linha 11)
use HasUuids, HasFactory;

// app/Models/Retailer.php (linha 11)
use HasUuids, HasFactory;

// app/Models/Transaction.php (linha 11)
use HasUuids, HasFactory;

// app/Models/Wallet.php (linha 11)
use HasUuids, HasFactory;

// app/Models/User.php (linha 13)
use HasFactory, Notifiable;

// app/Jobs/Transfers/SendTransferNotificationJob.php (linha 19)
use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
```

**Análise:** 6 arquivos violam PSR-12 usando múltiplas traits em uma linha. PSR-12 recomenda uma trait por linha:

```php
use HasUuids;
use HasFactory;
```

---

### 10. Imports Não Usados / Ordem / Formatação

**Status:** ⚠️ **PARCIALMENTE RESOLVIDO**

**Evidência:**

```php
// app/Rules/UniqueAcrossTables.php (linha 6)
use Illuminate\Validation\Rule as ValidationRule;
```

**Análise:**

-   ❌ **Import não usado:** `ValidationRule` está importado mas nunca usado no arquivo
-   ✅ **Ordem de imports:** Geralmente OK, seguindo padrão (App → Illuminate → outros)
-   ✅ **Formatação:** Imports estão bem formatados, um por linha (exceto traits, já coberto no item 9)

**Outros imports verificados:**

-   Todos os outros imports parecem estar em uso
-   Ordem geralmente segue: namespace próprio → Illuminate → outros vendors

---

## RESUMO POR STATUS

### ✅ Resolvidos: 0 itens

### ⚠️ Parcialmente Resolvidos: 2 itens

1. HealthQueueAction: Match OK, mas ternário aninhado ainda existe
2. Imports: Ordem/formatação OK, mas há 1 import não usado

### ❌ Ainda Pendentes: 8 itens

1. bootstrap/app.php: Handlers de exceção repetitivos
2. TransferMoneyUseCase: findPayee com if/if/throw
3. StoreTransferAction: Regex não está em constante
4. Models Customer/Retailer: 100% duplicados + traits em uma linha
5. Repositories Customer/Retailer: 100% duplicados
6. AuthorizationService: Aninhamento de 3 níveis
7. SendTransferNotificationJob: Sem early return
8. PSR-12: Traits em uma linha (6 arquivos)

---

## PRÓXIMOS COMMITS (Top 5 - Impacto Alto / Risco Baixo)

### Commit 1: Refatorar Handlers de Exceção em Loop

**Arquivo:** `bootstrap/app.php`  
**Impacto:** Alto (elimina 40 linhas duplicadas)  
**Risco:** Baixo (mesma lógica, apenas estrutura)  
**Esforço:** 30 minutos  
**Descrição:** Substituir 5 handlers repetitivos por loop que itera sobre `$exceptionMap`

---

### Commit 2: Corrigir PSR-12 - Traits em Múltiplas Linhas

**Arquivos:**

-   `app/Models/Customer.php`
-   `app/Models/Retailer.php`
-   `app/Models/Transaction.php`
-   `app/Models/Wallet.php`
-   `app/Models/User.php`
-   `app/Jobs/Transfers/SendTransferNotificationJob.php`

**Impacto:** Médio (conformidade PSR-12)  
**Risco:** Baixo (apenas formatação)  
**Esforço:** 15 minutos  
**Descrição:** Separar traits em múltiplas linhas conforme PSR-12

---

### Commit 3: Simplificar Ternário em HealthQueueAction

**Arquivo:** `app/Http/Actions/Health/HealthQueueAction.php`  
**Impacto:** Médio (legibilidade, PSR-12)  
**Risco:** Baixo (lógica equivalente)  
**Esforço:** 10 minutos  
**Descrição:** Substituir ternário aninhado por match expression na linha 37

---

### Commit 4: Extrair Regex para Constante em StoreTransferAction

**Arquivo:** `app/Http/Actions/Transfers/StoreTransferAction.php`  
**Impacto:** Médio (legibilidade, PSR-12)  
**Risco:** Baixo (apenas extração)  
**Esforço:** 15 minutos  
**Descrição:** Extrair regex `/^\d+(\.\d{1,2})?$/` para constante de classe

---

### Commit 5: Remover Import Não Usado

**Arquivo:** `app/Rules/UniqueAcrossTables.php`  
**Impacto:** Baixo (limpeza)  
**Risco:** Baixo (apenas remoção)  
**Esforço:** 2 minutos  
**Descrição:** Remover `use Illuminate\Validation\Rule as ValidationRule;` que não é usado

---

## ESTATÍSTICAS FINAIS

-   **Total de itens auditados:** 10
-   **Resolvidos:** 0 (0%)
-   **Parcialmente resolvidos:** 2 (20%)
-   **Pendentes:** 8 (80%)

-   **Linhas de código duplicado ainda existentes:** ~75 linhas
-   **Violações PSR-12 encontradas:** 7 (6 arquivos com traits + 1 linha longa)
-   **Imports não usados:** 1

---

## OBSERVAÇÕES

1. **Nenhuma refatoração foi aplicada** desde o relatório original
2. **Prioridade 1-3 do relatório original** (handlers, findPayee, early return) ainda estão pendentes
3. **Violações PSR-12** são fáceis de corrigir e devem ser priorizadas
4. **Duplicação crítica** (Repositories e Models) requer mais planejamento, mas é de alto impacto

---

_Re-auditoria concluída. Foco nos 5 commits sugeridos para maior impacto com menor risco._
