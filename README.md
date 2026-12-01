# Sistema Seguro de Chamados de Suporte Técnico (MVP)

Aplicação Full Stack desenvolvida em **PHP 8.2+**, **MySQL/MariaDB (PDO)** e **Bootstrap 5.3** para gerenciamento interno de chamados de TI com controle rigoroso de autenticação, autorização (RBAC) e defesa contra vulnerabilidades OWASP Top 10.

## Requisitos de Ambiente
- PHP 8.2 ou superior (com extensões `pdo_mysql` e `mbstring`)
- MySQL 8.0+ ou MariaDB 10.6+
- Navegador web moderno

## Instalação e Execução Local

1. **Criar o banco de dados e tabelas:**
   ```bash
   mysql -u root -p < database/schema.sql
   ```

2. **Configurar credenciais do banco (se necessário):**
   Edite `config/database.php` ou defina as variáveis de ambiente `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` e `DB_PASS`.

3. **Executar o script seguro de inicialização (usuários e chamados fictícios):**
   ```bash
   php database/seed.php
   ```

4. **Iniciar o servidor embutido do PHP apontando para `public/`:**
   ```bash
   php -S localhost:8000 -t public
   ```
   Acesse `http://localhost:8000` no navegador.

5. **Executar a suíte automatizada de testes de segurança:**
   ```bash
   php tests/security_test.php
   ```

## Credenciais Fictícias de Teste (Criadas pelo `seed.php`)
| Usuário | Perfil | E-mail | Senha |
| :--- | :--- | :--- | :--- |
| Roberto Almeida | Administrador | `roberto@empresa.com.br` | `Admin@2026!` |
| Carlos Mendes | Funcionário | `carlos@empresa.com.br` | `Func@2026!` |
| Mariana Costa | Funcionário | `mariana@empresa.com.br` | `Func@2026!` |
