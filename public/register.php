<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Helpers.php';
require_once __DIR__ . '/../src/Csrf.php';
require_once __DIR__ . '/../src/Validator.php';
require_once __DIR__ . '/../src/AuditLogger.php';
require_once __DIR__ . '/../src/Auth.php';

Auth::startSession();

if (Auth::check()) {
    redirect('/index.php');
}

$errors = [];
$old = ['nome' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();

    $tamperedRole = isset($_POST['perfil']) && $_POST['perfil'] !== 'funcionario';

    $validation = Validator::validateRegistration($_POST);
    $errors = $validation['errors'];
    $old['nome'] = $validation['data']['nome'];
    $old['email'] = $validation['data']['email'];

    if ($errors === []) {
        $reg = Auth::registerEmployee(
            $validation['data']['nome'],
            $validation['data']['email'],
            $validation['data']['senha'],
            $tamperedRole
        );

        if ($reg['ok']) {
            set_flash('success', 'Cadastro realizado com sucesso! Faça login com suas credenciais.');
            redirect('/login.php');
        } else {
            $errors[] = $reg['error'];
        }
    }
}

$pageTitle = 'Cadastro de Funcionário';
require __DIR__ . '/../partials/header.php';
?>

<div class="row justify-content-center mt-3">
    <div class="col-md-6">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h1 class="h4 text-center mb-3">
                    <i class="bi bi-person-plus text-primary me-2"></i>Cadastro de Funcionário
                </h1>
                <p class="text-muted small text-center mb-4">
                    Contas criadas publicamente recebem automaticamente o perfil de <strong>Funcionário</strong>.
                </p>

                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= e(base_url('/register.php')) ?>" novalidate>
                    <?= Csrf::field() ?>

                    <div class="mb-3">
                        <label for="nome" class="form-label">Nome completo</label>
                        <input type="text" id="nome" name="nome" class="form-control"
                               value="<?= e($old['nome']) ?>" maxlength="120" required>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">E-mail corporativo</label>
                        <input type="email" id="email" name="email" class="form-control"
                               value="<?= e($old['email']) ?>" maxlength="180" required>
                    </div>

                    <div class="mb-3">
                        <label for="senha" class="form-label">Senha (mínimo 8 caracteres)</label>
                        <input type="password" id="senha" name="senha" class="form-control" minlength="8" required>
                    </div>

                    <div class="mb-3">
                        <label for="confirmacao_senha" class="form-label">Confirmação de senha</label>
                        <input type="password" id="confirmacao_senha" name="confirmacao_senha"
                               class="form-control" minlength="8" required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Criar Conta</button>
                </form>

                <hr>
                <p class="text-center small mb-0">
                    Já possui cadastro? <a href="<?= e(base_url('/login.php')) ?>">Fazer login</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>
