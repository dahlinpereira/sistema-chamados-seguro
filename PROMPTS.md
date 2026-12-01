# Registro de Engenharia de Prompts Utilizada no Desenvolvimento

## Etapa 1 — Planejamento e Arquitetura
> **Prompt:** "Analise os requisitos funcionais (RF01–RF05) e obrigatórios de segurança (RS01–RS10) do Sistema Seguro de Chamados. Organize um backlog técnico priorizado pelo método MoSCoW, defina dependências, proponha uma arquitetura modular em PHP 8.2, MySQL (PDO) e Bootstrap 5 alinhada ao padrão de diretórios (public/, src/, config/, partials/, database/, tests/) e apresente as decisões técnicas."

- **Decisão aplicada:** Adoção de `public/` como único diretório exposto (`DocumentRoot`), isolamento de regras de negócio em `src/Auth.php` e `src/TicketService.php` e inclusão das tabelas `login_attempts` e `audit_logs` para suporte aos desafios adicionais (bloqueio por força bruta e trilha de auditoria).

## Etapa 2 — Modelagem Relacional e Seed Seguro
> **Prompt:** "Proponha a modelagem relacional MySQL com chaves primárias, chaves estrangeiras, índices e restrições de integridade para users, tickets, login_attempts e audit_logs. Gere o DDL em database/schema.sql e um script CLI seguro database/seed.php contendo o administrador Roberto e os funcionários Carlos e Mariana com chamados distintos."

- **Revisão humana:** Optou-se por `database/seed.php` (restrito a `PHP_SAPI === 'cli'`) em vez de um `.sql` com hashes estáticos, garantindo geração nativa via `password_hash(..., PASSWORD_DEFAULT)` e idempotência na execução.

## Etapa 3 — Implementação Incremental com Segurança por Padrão
> **Prompt:** "Implemente os módulos centrais (Database, Helpers, Csrf, Validator, AuditLogger, Auth e TicketService) e as interfaces em public/ e partials/. Garanta proteção contra SQL Injection, XSS, CSRF, IDOR, Session Fixation e Escalonamento de Privilégios no back-end, além de busca, filtros e paginação no painel."

- **Revisão humana:** Padronização da resposta HTTP 403 (`public/error_403.php`) sempre que houver tentativa de manipulação de ID na URL (IDOR), acesso de funcionário a rotas administrativas ou tentativa de edição de chamados fora do status `pendente`.

## Etapa 4 — Auditoria de Segurança e Testes Automatizados
> **Prompt:** "Atue como auditor de segurança de aplicações web. Revise o código local verificando autenticação, autorização RBAC, IDOR, CSRF, XSS, SQL Injection, controle de sessão e fluxo de status. Implemente uma suíte automatizada em tests/security_test.php validando os 12 cenários do checklist de auditoria."

- **Correções aplicadas após auditoria:**
  1. Conversão do logout para requisição `POST` com validação de token CSRF (`public/logout.php` e `partials/navbar.php`).
  2. Bloqueio de saltos ou regressões de status em `Validator::validateAdminUpdate()` (`pendente -> em_atendimento -> resolvido`).
  3. Escape explícito de metacaracteres `%` e `_` na pesquisa `LIKE` em `TicketService::listTickets()`.

## Etapa 5 — Documentação Técnica e Validação Final
> **Prompt:** "Consolide os entregáveis de documentação (README.md, PLANEJAMENTO.md, SEGURANCA.md, TESTES.md e PROMPTS.md) refletindo fielmente os arquivos implementados, os resultados dos 12 testes de auditoria e as respostas técnicas de validação da aprendizagem."
