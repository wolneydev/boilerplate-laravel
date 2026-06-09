# Scaffold Spec-Driven — Documentação

Este projeto inclui um gerador de CRUD baseado em especificações YAML (**Spec-Driven Development**). Você descreve a entidade em um arquivo de spec e o comando `create:crud` gera as camadas da aplicação automaticamente.

## Pré-requisitos

Ambiente Docker em execução (veja o [README](README.md)):

```bash
docker compose up -d
docker compose exec app composer install
```

Todos os comandos abaixo assumem execução **dentro do container**:

```bash
docker compose exec app php artisan <comando>
```

---

## Visão geral

| Item | Caminho / comando |
|------|-------------------|
| Specs YAML | `laravel/specs/domains/{domínio}/{entidade}.yaml` |
| Stubs padrão | `laravel/stubs/crud/` |
| Stubs por domínio (opcional) | `laravel/stubs/crud/domains/{domínio}/` |
| Comando | `php artisan create:crud {domínio}/{entidade}` |

O argumento `spec` segue o formato `domínio/entidade`, correspondendo ao arquivo YAML em `specs/domains/`. Exemplo: `auth/user` → `specs/domains/auth/user.yaml`.

---

## Comando principal

```bash
php artisan create:crud {domínio}/{entidade}
```

### Opções

| Opção | Descrição |
|-------|-----------|
| `--dry-run` | Simula a geração e lista os arquivos que seriam criados ou alterados, **sem gravar nada** |
| `--diff` | Exibe o diff das alterações que seriam aplicadas |
| `--force` | Sobrescreve arquivos existentes (use com cuidado) |

### Exemplos

```bash
# Pré-visualizar o que seria gerado
docker compose exec app php artisan create:crud auth/user --dry-run

# Ver diff antes de aplicar
docker compose exec app php artisan create:crud auth/role --diff

# Gerar de fato
docker compose exec app php artisan create:crud auth/role

# Regenerar sobrescrevendo arquivos existentes
docker compose exec app php artisan create:crud auth/role --force
```

---

## Gerar uma entidade por vez

Cada execução gera **uma única entidade**. O nome do arquivo YAML define o argumento (sem extensão):

```bash
# specs/domains/auth/user.yaml
docker compose exec app php artisan create:crud auth/user

# specs/domains/auth/role.yaml
docker compose exec app php artisan create:crud auth/role

# specs/domains/audit/audit-log.yaml  (entidade com hífen no nome do arquivo)
docker compose exec app php artisan create:crud audit/audit-log
```

---

## Gerar um domínio inteiro

Não existe um comando nativo para gerar um domínio completo. Para isso, execute o `create:crud` para **cada entidade** do domínio.

### Script para um domínio

Substitua `auth` pelo domínio desejado:

```bash
DOMAIN=auth

for spec in laravel/specs/domains/${DOMAIN}/*.yaml; do
  entity=$(basename "$spec" .yaml)
  echo ">>> Gerando ${DOMAIN}/${entity}"
  docker compose exec app php artisan create:crud "${DOMAIN}/${entity}"
done
```

### Domínios disponíveis no boilerplate

| Domínio | Entidades (arquivos YAML) |
|---------|---------------------------|
| `auth` | `user`, `role` |
| `billing` | `invoice`, `payment` |
| `audit` | `audit-log` |

### Exemplos por domínio

```bash
# Domínio auth
docker compose exec app php artisan create:crud auth/user
docker compose exec app php artisan create:crud auth/role

# Domínio billing
docker compose exec app php artisan create:crud billing/invoice
docker compose exec app php artisan create:crud billing/payment

# Domínio audit
docker compose exec app php artisan create:crud audit/audit-log
```

### Ordem recomendada (dependências)

Gere entidades que são referenciadas por outras **antes** das dependentes:

1. `auth/user`, `auth/role`
2. `billing/invoice` → depois `billing/payment`
3. Demais domínios independentes (`audit/audit-log`)

---

## Gerar todos os domínios

Para rodar o scaffold em todo o projeto:

```bash
for spec in laravel/specs/domains/*/*.yaml; do
  domain=$(basename "$(dirname "$spec")")
  entity=$(basename "$spec" .yaml)
  echo ">>> Gerando ${domain}/${entity}"
  docker compose exec app php artisan create:crud "${domain}/${entity}"
done
```

Com pré-visualização antes de gravar:

```bash
for spec in laravel/specs/domains/*/*.yaml; do
  domain=$(basename "$(dirname "$spec")")
  entity=$(basename "$spec" .yaml)
  docker compose exec app php artisan create:crud "${domain}/${entity}" --dry-run
done
```

---

## Formato do arquivo YAML (spec)

Arquivo mínimo:

```yaml
entity: User
table: users

database:
  soft_deletes: true
  timestamps: true
  uuid: false

fields:
  - name: name
    type: string
    validation: required|string|max:255

  - name: email
    type: string
    unique: true
    validation: required|email|unique:users,email

features:
  controller: true
  service: true
  repository: true
  requests: true
  resource: true
  migration: true
  tests: true
  factory: true
  seeder: false
```

### Chaves suportadas

#### `entity` (obrigatório)

Nome da entidade em PascalCase (`User`, `AuditLog`). Usado em classes PHP.

#### `table` (obrigatório)

Nome da tabela no banco (`users`, `audit_logs`).

#### `database`

| Chave | Padrão | Descrição |
|-------|--------|-----------|
| `soft_deletes` | `false` | Adiciona `deleted_at` e trait `SoftDeletes` |
| `timestamps` | `true` | Adiciona `created_at` e `updated_at` |
| `uuid` | `false` | Usa UUID como chave primária (exige `migration: true`) |

#### `fields` (obrigatório)

Lista de campos. Cada campo aceita:

| Chave | Descrição |
|-------|-----------|
| `name` | Nome da coluna (obrigatório) |
| `type` | Tipo da coluna (ver tabela abaixo) |
| `nullable` | `true` / `false` (padrão: `false`) |
| `unique` | Índice único na migration |
| `default` | Valor padrão |
| `validation` | Regras Laravel para Form Requests |
| `enum` | Lista de valores (obrigatório quando `type: enum`) |
| `cast` | Cast customizado no Model |
| `index` | Índice na migration |

**Tipos de campo suportados:**

`string`, `text`, `integer`, `bigint`, `boolean`, `date`, `datetime`, `timestamp`, `json`, `decimal`, `float`, `uuid`, `enum`

#### `relationships` (opcional)

```yaml
relationships:
  - type: belongsTo
    model: User
    foreign_key: user_id

  - type: hasMany
    model: Invoice
    foreign_key: user_id
```

**Tipos suportados:** `belongsTo`, `hasMany`, `hasOne`, `belongsToMany`, `morphTo`, `morphMany`

#### `features`

Controla o que será gerado. Valores padrão em `config/crud-generator.php`:

| Feature | Padrão | Gera |
|---------|--------|------|
| `controller` | `true` | Controller REST + rotas em `routes/api.php` |
| `service` | `true` | Service com regras de negócio |
| `repository` | `true` | Interface + implementação Eloquent + binding no `AppServiceProvider` |
| `requests` | `true` | `Store` e `Update` Form Requests |
| `resource` | `true` | API Resource |
| `migration` | `true` | Migration + Model |
| `tests` | `true` | Testes Feature (controller) e Unit (service) |
| `factory` | `true` | Factory para testes/seeders |
| `seeder` | `true` | Seeder da entidade |

**Regras de dependência entre features:**

- `repository` exige `service: true`
- `controller` exige `service: true`
- `uuid: true` exige `migration: true`

---

## Arquivos gerados

Para uma entidade `User` no domínio `auth` com todas as features habilitadas:

```
app/Models/User.php
app/Repositories/Contracts/UserRepositoryInterface.php
app/Repositories/Eloquent/UserRepository.php
app/Services/Auth/UserService.php
app/Http/Controllers/Api/Auth/UserController.php
app/Http/Requests/Auth/User/StoreUserRequest.php
app/Http/Requests/Auth/User/UpdateUserRequest.php
app/Http/Resources/Auth/UserResource.php
database/migrations/YYYY_MM_DD_HHMMSS_create_users_table.php
database/factories/UserFactory.php
database/seeders/UserSeeder.php
tests/Feature/Auth/UserControllerTest.php
tests/Unit/Auth/UserServiceTest.php
```

Além disso, o gerador **mescla** automaticamente:

- **Rotas** em `routes/api.php` (bloco entre marcadores `// <auto-generated:domínio/entidade>`)
- **Bindings** de repositório em `app/Providers/AppServiceProvider.php` (bloco `// <auto-generated:repository-bindings>`)

---

## Merge seguro e código manual

Arquivos gerados contêm marcadores:

```php
// <auto-generated>
// ... código gerado ...
// </auto-generated>
```

Comportamento ao regenerar:

- Arquivo **novo** → criado
- Arquivo com marcadores → apenas o bloco entre marcadores é atualizado; código fora dele é preservado
- Arquivo **sem** marcadores e já existente → reportado como `exists`; use `--force` para sobrescrever

Recomendação: use `--dry-run` ou `--diff` antes de regenerar specs alteradas.

---

## Stubs customizados por domínio

Stubs padrão ficam em `laravel/stubs/crud/`. Para sobrescrever um stub apenas para um domínio, crie:

```
laravel/stubs/crud/domains/{domínio}/{nome-do-stub}.stub
```

Exemplo: stub de controller customizado só para `billing`:

```
laravel/stubs/crud/domains/billing/controller.stub
```

Stubs disponíveis: `migration.stub`, `model.stub`, `factory.stub`, `seeder.stub`, `repository-interface.stub`, `repository.stub`, `service.stub`, `store-request.stub`, `update-request.stub`, `resource.stub`, `controller.stub`, `feature-test.stub`, `unit-test.stub`, `routes-api.stub`, `repository-binding.stub`.

---

## Fluxo de trabalho completo

### 1. Criar ou editar a spec

```bash
# Novo domínio + entidade
mkdir -p laravel/specs/domains/orders
touch laravel/specs/domains/orders/order.yaml
```

### 2. Validar e pré-visualizar

```bash
docker compose exec app php artisan create:crud orders/order --dry-run
```

### 3. Gerar o código

```bash
docker compose exec app php artisan create:crud orders/order
```

### 4. Rodar migrations (se `migration: true`)

```bash
docker compose exec app php artisan migrate
```

### 5. Rodar testes (se `tests: true`)

```bash
docker compose exec app php artisan test --filter=Order
```

---

## Endpoints gerados

Cada entidade com `controller: true` recebe rotas REST em `routes/api.php`:

| Método | Rota | Ação |
|--------|------|------|
| `GET` | `/{prefix}` | `index` — listagem paginada |
| `POST` | `/{prefix}` | `store` — criação |
| `GET` | `/{prefix}/{id}` | `show` — detalhe |
| `PUT` | `/{prefix}/{id}` | `update` — atualização |
| `DELETE` | `/{prefix}/{id}` | `destroy` — remoção |

O `prefix` da rota é derivado do nome da tabela com hífens (`audit_logs` → `/audit-logs`).

---

## Solução de problemas

### `Spec file not found`

Verifique se o arquivo existe em `laravel/specs/domains/{domínio}/{entidade}.yaml` e se o argumento usa o mesmo nome (ex.: `audit/audit-log` para `audit-log.yaml`).

### `Invalid spec reference`

O formato deve ser `domínio/entidade` com letras minúsculas, números, `_` ou `-` (ex.: `auth/user`, `audit/audit-log`).

### `Spec validation failed`

Revise mensagens de erro no terminal. Causas comuns: campo sem `name`, tipo inválido, `enum` sem lista de valores, ou feature `controller`/`repository` sem `service`.

### Arquivo reportado como `exists`

O arquivo já existe e não possui marcadores `// <auto-generated>`. Use `--force` para sobrescrever ou adicione os marcadores manualmente para permitir merge parcial.

### Erro de dependência entre entidades

Gere primeiro as entidades referenciadas em `relationships` ou em `validation` com `exists:tabela,id` (ex.: `User` antes de `Invoice`).
