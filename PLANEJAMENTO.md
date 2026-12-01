# Planejamento Técnico e Arquitetura — Sistema Seguro de Chamados

## 1. Interpretação de Requisitos e Escopo MVP
O objetivo do MVP é substituir solicitações informais por um sistema web centralizado com rastreabilidade, fluxo controlado (`Pendente -> Em atendimento -> Resolvido`) e isolamento estrito de permissões no servidor entre **Funcionários** e **Administradores**.

## 2. Backlog Técnico Priorizado (MoSCoW)

| ID | Prioridade | Funcionalidade / Requisito | Dependências | Critério de Aceitação |
| :--- | :--- | :--- | :--- | :--- |
| **US01** | Must Have | Modelagem relacional (`users`, `tickets`, `login_attempts`, `audit_logs`) e script `seed.php` | Nenhuma | Tabelas criadas com FKs/índices; Roberto (admin), Carlos e Mariana (funcionários) populados com hashes válidos. |
| **US02** | Must Have | Cadastro público de funcionários (`RF01`, `RS01`, `RS09`, `RS10`) | US01 | E-mail único validado, senha com `password_hash()`, perfil forçado como `funcionario` no back-end. |
| **US03** | Must Have | Autenticação, sessão segura e logout (`RF02`, `RS02`, `RS08`) | US01 | Login regenera ID da sessão (`session_regenerate_id(true)`); páginas privadas redirecionam anônimos; logout destrói sessão. |
| **US04** | Must Have | Painel dinâmico por perfil (`RF05`, `RS03`, `RS04`) | US03 | Contadores (`Pendentes`, `Em atendimento`, `Resolvidos`) e listagem respeitam o perfil autenticado. |
| **US05** | Must Have | Abertura, visualização, edição e exclusão de chamados (`RF03`, `RF04`, `RS05`, `RS06`, `RS07`) | US04 | Funcionário só manipula seus próprios chamados `pendentes`; IDOR bloqueado com HTTP 403; saídas escapadas contra XSS. |
| **US06** | Must Have | Atendimento administrativo (`RF03`, `RF04`, `RS03`, `RS07`) | US05 | Apenas `admin` altera status seguindo o fluxo e registra resposta técnica. |
| **US07** | Should Have | Bloqueio temporário de força bruta, expiração por inatividade, filtros/paginação e auditoria | US03, US05 | 5 falhas bloqueiam login por 15 min; inatividade de 30 min encerra sessão; logs gravados em `audit_logs`. |

## 3. Decisões de Arquitetura
- **Isolamento do DocumentRoot (`public/`):** Arquivos de configuração (`config/`), regras de negócio (`src/`), templates (`partials/`) e scripts SQL (`database/`) residem fora de `public/`, impedindo leitura direta via URL.
- **Separação de Camadas:** `src/Auth.php` concentra autenticação e RBAC; `src/TicketService.php` encapsula consultas PDO e regras de propriedade (anti-IDOR); `src/Validator.php` aplica allowlists e validação de limites no servidor.
- **Modelagem Relacional Justificada:**
  - `users.email` possui restrição `UNIQUE` para garantir unicidade de login.
  - `users.password_hash` utiliza `VARCHAR(255)` para acomodar algoritmos modernos (`bcrypt`/`argon2id`).
  - `tickets.user_id` possui chave estrangeira `ON DELETE RESTRICT` para preservar integridade histórica dos chamados.
  - Campos categóricos (`perfil`, `categoria`, `prioridade`, `status`) utilizam `ENUM` no banco aliados à validação `in_array(..., true)` no PHP.

## 4. Cronograma de Execução (120 Minutos)
- **00–10 min:** Análise do enunciado, definição de requisitos e backlog.
- **10–25 min:** Criação de `database/schema.sql` e `database/seed.php`.
- **25–50 min:** Implementação de `Database.php`, `Csrf.php`, `Auth.php`, `login.php`, `register.php` e `logout.php`.
- **50–80 min:** Implementação do painel (`index.php`), CRUD de chamados (`chamados/*`) e gerenciamento administrativo (`admin/gerenciar.php`).
- **80–105 min:** Auditoria de segurança, correções preventivas e execução de `tests/security_test.php`.
- **105–120 min:** Validação manual dos 12 cenários e consolidação da documentação.
