# Desafio Técnico - Saque PIX

Este projeto implementa uma API para realização de saques via PIX em uma conta digital, com suporte a agendamento e controle de concorrência, utilizando PHP Hyperf.

## Tecnologias

- PHP 8.1+ (Hyperf 3.0);
- MySQL 8.0;
- Docker & Docker Compose;
- Mailhog;

## Instalação e Execução

Certifique-se de ter o **Docker** e **Docker Compose** instalados.

1. **Configure o arquivo `.env` com as variáveis de ambiente:**
   ```bash
   cp app_temp/.env.example app_temp/.env
   ```

2. **Clone o repositório e suba os containers:**
   ```bash
   docker-compose up -d
   ```

3. **Instale as dependências (Composer):**
   ```bash
   docker-compose exec app composer install
   ```

4. **Execute as migrações do banco de dados:**
   ```bash
   docker-compose exec app php bin/hyperf.php migrate
   ```

5. **Popule o banco de dados (Seeder):**
   ```bash
   docker-compose exec app php bin/hyperf.php db:seed --path=seeders/AccountSeeder.php
   ```

## Utilização da API

A API roda na porta **9501**.

### Realizar Saque (Imediato)

```bash
curl -X POST http://localhost:9501/account/uuid-conta-123/balance/withdraw \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: req-uniq-001" \
  -d '{
    "method": "PIX",
    "pix": {
      "type": "email",
      "key": "conta123@test.com"
    },
    "amount": 100.00,
    "schedule": null
  }'
```

### Realizar Saque (Agendado)

```bash
curl -X POST http://localhost:9501/account/uuid-conta-123/balance/withdraw \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: req-uniq-002" \
  -d '{
    "method": "PIX",
    "pix": {
      "type": "email",
      "key": "conta123@test.com"
    },
    "amount": 200.00,
    "schedule": "2025-12-25 10:00"
  }'
```

## Processamento de Agendamentos (Cron)

O sistema **processa automaticamente** os saques agendados através de uma cron job nativa do Hyperf que executa a cada minuto.

### Processamento Automático

Ao iniciar a aplicação, o `CrontabDispatcherProcess` é ativado automaticamente e executa o processamento de saques agendados a cada minuto, sem necessidade de configuração adicional.

**Como funciona:**
- A cron verifica saques com `status = 'scheduled'` e `scheduled_for <= NOW()`
- Usa `FOR UPDATE SKIP LOCKED` para evitar conflitos entre múltiplos workers
- Processa cada saque em uma transação separada (falhas isoladas)
- Registra logs estruturados no arquivo `runtime/logs/hyperf.log`

### Execução Manual (Opcional)

Se necessário, você pode processar manualmente executando o comando:

```bash
docker-compose exec app php bin/hyperf.php withdraw:process-scheduled
```

### Visualizar Logs do Processamento

```bash
# Ver logs em tempo real
docker-compose exec app tail -f runtime/logs/hyperf.log

# Filtrar apenas logs da cron
docker-compose exec app grep "Scheduled withdrawals" runtime/logs/hyperf.log
```

## Arquitetura e Decisões

Para desenvolver este desafio, foi implementado **Clean Architecture** e **Domain-Driven Design (DDD)**, priorizando separação de responsabilidades.

### Estrutura em Camadas

```
app/
├── Domain/             # Camada de Domínio (Regras de Negócio)
│   ├── Entity/         # Entidades (Account, Withdraw, PixKey)
│   ├── Repository/     # Interfaces de Repositório
│   ├── Service/        # Serviços de Domínio (WithdrawStatusMapper)
│   ├── Validator/      # Validadores de Regras de Negócio
│   └── Exception/      # Exceções de Domínio
├── Application/        # Camada de Aplicação (Casos de Uso)
│   ├── UseCase/        # Use Cases (Create, Process, ProcessScheduled)
│   └── DTO/            # Data Transfer Objects
├── Infrastructure/     # Camada de Infraestrutura (Implementações)
│   ├── Repository/     # Implementações MySQL dos Repositórios
│   └── Adapter/        # Adaptadores (Email, Idempotency)
└── Controller/         # Camada de Interface (HTTP)
    └── *Controller.php
```

### State Machine (Máquina de Estados)

A entidade `Withdraw` implementa uma máquina de estados para garantir transições válidas:

```
PENDING ──────────────┐
                      ├──> PROCESSING ──> COMPLETED
SCHEDULED ────────────┘                      
                                  └──> FAILED
```

**Estados:**
- `PENDING`: Saque imediato aguardando processamento
- `SCHEDULED`: Saque agendado para o futuro
- `PROCESSING`: Em processamento (transação ativa)
- `COMPLETED`: Concluído com sucesso
- `FAILED`: Falhou (saldo insuficiente, erro PIX, etc.)

**Mapeamento Automático de Booleanos:**

O `WithdrawStatusMapper` mapeia o `status` (fonte da verdade) para os campos booleanos obrigatórios:

| Status | done | error | scheduled |
|--------|------|-------|-----------|
| PENDING | 0 | 0 | 0 |
| SCHEDULED | 0 | 0 | 1 |
| PROCESSING | 0 | 0 | mantém |
| COMPLETED | 1 | 0 | mantém |
| FAILED | 1 | 1 | mantém |


### Controle de Concorrência

Implementei múltiplos mecanismos de controle de concorrência para garantir consistência em cenários de alta carga:

#### Pessimistic Locking (Contas)
```sql
SELECT * FROM accounts WHERE id = ? FOR UPDATE
```
- Bloqueia a linha da conta durante toda a transação
- Previne débitos simultâneos no mesmo saldo
- Usado em `findAndLock()` antes de debitar

#### Optimistic Locking (Contas)
```sql
UPDATE accounts 
SET balance = ?, version = version + 1 
WHERE id = ? AND version = ?
```
- Coluna `version` incrementada a cada atualização
- Se `affectedRows = 0`, outro processo modificou a conta
- Lança `OptimisticLockException` → retry logic (até 3 tentativas)

**Combinação de ambos:**
- **Pessimistic**: Previne conflitos durante a transação
- **Optimistic**: Detecta conflitos após validações
- **Resultado**: Garantia de consistência com múltiplos workers

#### SKIP LOCKED (Saques Agendados)
```sql
SELECT * FROM account_withdraws 
WHERE status = 'scheduled' 
  AND scheduled_for <= NOW() 
FOR UPDATE SKIP LOCKED
```
- Múltiplos workers processam agendamentos em paralelo
- Cada worker pega saques diferentes (sem colisão)
- Lock é liberado automaticamente ao fim da transação

### Idempotência

Implementado via `IdempotencyMiddleware` com armazenamento em MySQL (`idempotency_keys`).

**Fluxo:**
1. Cliente envia `Idempotency-Key` no header
2. Middleware verifica se a chave existe:
   - **Não existe**: Cria registro com status `processing` e prossegue
   - **Existe + processing**: Retorna `409 Conflict` (requisição duplicada em andamento)
   - **Existe + done**: Retorna resposta cacheada (idempotente)
3. Após processar, atualiza registro para `done` com a resposta

### Transações Granulares

#### Saques Imediatos

- Uma transação por saque

#### Saques Agendados

- Uma transação por saque (não uma transação para todos), assim, se um saque falhar, os outros continuam sendo processados

### Validações de Negócio

Implementei validadores encadeados para garantir todas as regras antes de criar o saque:

```php
BalanceValidator -> PixKeyValidator -> ScheduleDateValidator
```

**Validações:**
- `BalanceValidator`: Saldo suficiente (apenas para saques imediatos)
- `PixKeyValidator`: Chave PIX válida e existe no cadastro
- `ScheduleDateValidator`: Data agendada é futura e não nula (quando `scheduled=true`)

### Performance e Índices

Implementei índices na tabela `account_withdraws` para otimizar a busca dos saques agendados prontos para processamento:

```sql
INDEX (status, scheduled_for)  -- Query otimizada para processamento de agendamentos
```

**Query do Cron:**
```sql
WHERE status = 'scheduled' AND scheduled_for <= NOW()
```

O índice composto permite uma busca mais eficiente dos saques agendados prontos para processamento.

**LIMIT 50:** Previne sobrecarga de memória ao processar grandes volumes.

### Notificações

As notificações por e-mail são enviadas **fora da transação**:
- Sucesso na transação não depende do envio de e-mail
- Falhas de e-mail não causam rollback do saque
- Em produção, usar fila assíncrona (RabbitMQ, Redis Streams) para notificações (não implementado)


### Decisões Técnicas

| Decisão | Justificativa |
|---------|---------------|
| Optimistic + Pessimistic Locking | Melhor performance em alto throughput com garantia de consistência |
| Status como fonte da verdade | Evita estados inválidos e simplifica lógica de validação |
| Transações granulares | Falhas isoladas não afetam outros saques |
| MySQL para locks | Aproveitamento do banco existente com ACID garantido |
| State Machine na entidade | Validação de transições no domínio, regras centralizadas |
| WithdrawStatusMapper | Single Responsibility, reusabilidade e manutenibilidade |

### Testes e Qualidade

Como já havia extrapolado no tempo, não implementei testes unitários e de integração. Apenas fiz testes manuais para garantir que a API está funcionando conforme esperado.

## Verificando E-mails

Acesse o painel do **Mailhog** em: [http://localhost:8025](http://localhost:8025) para visualizar os e-mails de confirmação de saque.
