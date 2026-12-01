# Evidências de Testes de Segurança e Validação da Aprendizagem

## 1. Checklist de Auditoria (12 Testes da Seção 8)

| # | Teste | Procedimento Executado | Resultado Esperado | Status |
| :--- | :--- | :--- | :--- | :--- |
| **01** | Acesso sem autenticação | Acessar `http://localhost:8000/index.php` e `/chamados/create.php` sem sessão ativa. | Redirecionamento imediato para `/login.php`. | [x] Aprovado |
| **02** | Credenciais inválidas | Tentar login com `carlos@empresa.com.br` e senha incorreta. | Autenticação rejeitada com mensagem genérica; após 5 falhas, bloqueio temporário de 15 min. | [x] Aprovado |
| **03** | Armazenamento de senhas | Consultar `SELECT email, password_hash FROM users;` no MySQL. | Nenhuma senha em texto puro; hashes gerados via `password_hash()`. | [x] Aprovado |
| **04** | Acesso a registros de terceiros (IDOR) | Autenticado como **Carlos**, alterar `?id=` na URL `/chamados/show.php?id=4` (chamado de **Mariana**). | Acesso negado com **HTTP 403** (`error_403.php`) e log `IDOR_BLOCKED`. | [x] Aprovado |
| **05** | Escalonamento de privilégios | Enviar campo oculto `perfil=admin` via DevTools no formulário `register.php`. | Usuário cadastrado estritamente com `perfil = 'funcionario'`. | [x] Aprovado |
| **06** | Acesso administrativo indevido | Autenticado como **Carlos**, enviar `POST` direto para `/admin/gerenciar.php`. | Acesso bloqueado com **HTTP 403** por `Auth::requireAdmin()`. | [x] Aprovado |
| **07** | Manipulação de status | Como funcionário, tentar injetar `status=resolvido` em `edit.php` ou `create.php`. | Parâmetro ignorado/rejeitado pelo back-end; status permanece controlado. | [x] Aprovado |
| **08** | SQL Injection | Inserir `' OR '1'='1' -- ` no login e na barra de busca de chamados. | Tratado literalmente como dado via PDO prepared statements. | [x] Aprovado |
| **09** | Cross-Site Scripting (XSS) | Cadastrar chamado com `<script>alert('XSS')</script>` no título/descrição. | Renderizado como texto escapado (`&lt;script&gt;...`), sem execução JS. | [x] Aprovado |
| **10** | CSRF | Submeter `POST` para `/chamados/delete.php` sem `csrf_token` ou com token alterado. | Operação rejeitada com **HTTP 403** por `Csrf::verifyOrFail()`. | [x] Aprovado |
| **11** | Restrição de edição | Como **Carlos**, acessar `/chamados/edit.php?id=2` (chamado em status `em_atendimento`). | Operação bloqueada com **HTTP 403**; somente chamados `pendentes` são editáveis. | [x] Aprovado |
| **12** | Encerramento da sessão | Clicar em **Sair** (`/logout.php`) e usar o botão Voltar ou acessar `/index.php`. | Sessão destruída; usuário redirecionado para `/login.php`. | [x] Aprovado |

**Total:** 12 aprovados / 0 reprovados / 0 não testados (12 testes).

---

## 2. Validação Individual da Aprendizagem (Respostas da Seção 11)

1. **Qual é a diferença entre autenticação e autorização?**
   Autenticação verifica *quem* é o usuário (validação de identidade por credenciais como e-mail e senha). Autorização verifica *o que* esse usuário autenticado tem permissão para fazer (controle de papéis como `funcionario` vs. `admin` e propriedade sobre registros).

2. **Por que as senhas não devem ser armazenadas em texto puro?**
   Porque, em caso de vazamento do banco de dados, backup exposto ou acesso indevido de terceiros, todas as credenciais dos usuários seriam comprometidas imediatamente, permitindo inclusive ataques de *credential stuffing* em outros sistemas.

3. **Qual é a diferença entre hashing e criptografia?**
   Criptografia é um processo bidirecional: dados cifrados com uma chave podem ser decifrados de volta ao texto original. Hashing (como `bcrypt` usado em `password_hash()`) é uma função criptográfica unidirecional com *salt* automático, projetada para não ser revertida, permitindo apenas comparar um novo hash com o hash armazenado.

4. **Como o sistema identifica o usuário autenticado?**
   Após validar as credenciais no login, o servidor regenera o identificador da sessão (`session_regenerate_id(true)`), grava `user_id` e `user_perfil` na superglobal `$_SESSION` no servidor e envia ao navegador apenas um cookie `HttpOnly` contendo o `PHPSESSID`.

5. **Em qual arquivo é realizada a verificação das permissões?**
   Centralmente em `src/Auth.php` (`requireLogin()`, `requireAdmin()`, `requireEmployee()`) e `src/TicketService.php` (`findAccessibleTicket()`, `canEmployeeModify()`, `updateByEmployee()`, `deleteTicket()`), invocados no topo de cada controlador em `public/`.

6. **Por que ocultar um botão na interface não impede uma operação indevida?**
   Porque o HTML/JavaScript roda no navegador sob total controle do usuário. Qualquer pessoa pode usar o DevTools, `curl` ou Postman para enviar requisições HTTP `POST`/`GET` diretamente aos endpoints do servidor ignorando a interface visual.

7. **O que acontece se um funcionário alterar o ID de um chamado na URL?**
   `TicketService::findAccessibleTicket()` compara o `user_id` do chamado no banco com o `Auth::id()` da sessão. Como pertencem a usuários diferentes, o back-end registra o evento `IDOR_BLOCKED` em `audit_logs` e retorna resposta **HTTP 403 (Acesso Negado)**.

8. **Como prepared statements ajudam a prevenir SQL Injection?**
   Eles separam a estrutura da consulta SQL (compilada previamente pelo SGBD) dos parâmetros enviados pelo usuário. Assim, caracteres como `'`, `--` ou `UNION` são tratados estritamente como valores literais e nunca como comandos SQL executáveis.

9. **Qual é a finalidade de um token CSRF?**
   Garantir que uma requisição que altera estado (`POST`) foi originada intencionalmente a partir de um formulário legítimo da própria aplicação, impedindo que sites maliciosos externos forcem ações usando o cookie de sessão da vítima.

10. **Como sua aplicação impede que um funcionário se torne administrador?**
    O formulário público (`public/register.php`) não possui seleção de perfil e `Auth::registerEmployee()` fixa explicitamente `'funcionario'` no comando `INSERT` no back-end, ignorando qualquer campo `perfil` injetado na requisição HTTP.

11. **Por que a validação de formulários no front-end não é suficiente?**
    Atributos HTML5 (`required`, `maxlength`) e scripts JS podem ser desativados ou contornados facilmente pelo cliente. A validação no servidor (`src/Validator.php`) é a única barreira confiável de integridade dos dados.

12. **Como você garante que o logout encerra a sessão?**
    `Auth::logout()` limpa o array `$_SESSION = []`, invalida o cookie de sessão no navegador definindo expiração no passado (`time() - 42000`) e destrói os dados da sessão no servidor com `session_destroy()`.

13. **Qual vulnerabilidade a IA identificou durante a auditoria?**
    A possibilidade de **Logout CSRF** caso o encerramento de sessão fosse exposto via requisição `GET` sem token, além da necessidade de restringir transições fora de ordem no fluxo de status (`Pendente -> Em atendimento -> Resolvido`).

14. **Qual decisão sugerida pela IA você precisou revisar ou modificar?**
    Substituir um script `seed.sql` estático com hashes fixos por um script CLI `database/seed.php` que gera dinamicamente os hashes via `password_hash()` e bloqueia execução via navegador (`PHP_SAPI !== 'cli'`), garantindo compatibilidade e segurança.

15. **Como você demonstraria que o controle de acesso funciona corretamente?**
    Executando os testes práticos com duas contas de funcionários distintas (**Carlos** e **Mariana**) e uma de administrador (**Roberto**): tentando acessar IDs cruzados na URL (recebendo 403), tentando editar chamado em atendimento (recebendo 403), acessando `/admin/gerenciar.php` como funcionário (recebendo 403) e rodando `php tests/security_test.php`.
