# Arquitetura de Segurança e Relatório de Auditoria

## 1. Matriz de Controles Obrigatórios (RS01 a RS10)

| ID | Requisito | Implementação no Projeto | Arquivo(s) |
| :--- | :--- | :--- | :--- |
| **RS01** | Proteção de senhas | Geração de hash com `password_hash($senha, PASSWORD_DEFAULT)` e verificação com `password_verify()`. | `src/Auth.php`, `database/seed.php` |
| **RS02** | Proteção de páginas privadas | Chamada obrigatória a `Auth::requireLogin()` antes de qualquer processamento ou saída HTML. | `public/index.php`, `public/chamados/*`, `public/admin/*` |
| **RS03** | Controle de permissões | Verificação de perfil via `Auth::requireAdmin()` e `Auth::requireEmployee()`, retornando HTTP 403 em caso de violação. | `src/Auth.php`, `public/admin/gerenciar.php`, `public/chamados/edit.php` |
| **RS04** | SQL Injection | Conexão PDO com `ATTR_EMULATE_PREPARES => false` e consultas 100% parametrizadas (incluindo buscas `LIKE` e `LIMIT/OFFSET`). | `src/Database.php`, `src/TicketService.php`, `src/Auth.php` |
| **RS05** | Cross-Site Scripting (XSS) | Função global `e()` (`htmlspecialchars` com `ENT_QUOTES | ENT_SUBSTITUTE` e UTF-8) em todas as saídas HTML + cabeçalho `Content-Security-Policy`. | `src/Helpers.php`, `config/app.php`, `public/*`, `partials/*` |
| **RS06** | IDOR | `TicketService::findAccessibleTicket()`, `updateByEmployee()` e `deleteTicket()` validam `(int)$ticket['user_id'] === Auth::id()` no servidor antes de ler ou alterar dados. | `src/TicketService.php`, `public/chamados/show.php`, `edit.php`, `delete.php` |
| **RS07** | CSRF | Token aleatório de 256 bits (`random_bytes(32)`) por sessão validado via `hash_equals()` em todas as operações `POST`. | `src/Csrf.php`, `public/login.php`, `register.php`, `logout.php`, `chamados/*`, `admin/gerenciar.php` |
| **RS08** | Segurança da sessão | Cookies `HttpOnly`, `SameSite=Lax`, `use_strict_mode=1`, `session_regenerate_id(true)` pós-login, expiração por inatividade (30 min) e destruição total no logout. | `src/Auth.php`, `public/logout.php` |
| **RS09** | Validação de dados | Validação server-side de tamanho (`mb_strlen`), formato de e-mail (`FILTER_VALIDATE_EMAIL`), senha mínima e allowlists estritas. | `src/Validator.php` |
| **RS10** | Escalonamento de privilégios | `Auth::registerEmployee()` fixa `perfil = 'funcionario'` no `INSERT` SQL, ignorando qualquer parâmetro `perfil` enviado na requisição. | `src/Auth.php`, `public/register.php` |

## 2. Relatório de Auditoria de Segurança (Etapa 4)
Durante a revisão interna do código-fonte antes da entrega final, foram identificados e corrigidos os seguintes pontos:
1. **Logout via requisição GET (Risco Baixo — Logout CSRF):** Inicialmente previsto como link simples, foi convertido para formulário `POST` protegido por `Csrf::verifyOrFail()` em `partials/navbar.php` e `public/logout.php`, impedindo que páginas externas forcem o encerramento da sessão do usuário autenticado.
2. **Transições de Status Arbitrárias (Risco Médio — Quebra de Fluxo de Negócio):** Em `Validator::validateAdminUpdate()`, restringiu-se a mudança de status exclusivamente à progressão sequencial (`pendente -> em_atendimento -> resolvido`), bloqueando regressões ou saltos indevidos via manipulação do formulário HTML.
3. **Wildcards em Pesquisa `LIKE` (Risco Baixo — DoS de Consulta):** Em `TicketService::listTickets()`, caracteres `%` e `_` digitados pelo usuário na busca são escapados antes da vinculação ao parâmetro PDO.
