<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Helpers.php';
require_once __DIR__ . '/../src/Csrf.php';
require_once __DIR__ . '/../src/AuditLogger.php';
require_once __DIR__ . '/../src/Auth.php';

Auth::startSession();

if (Auth::check()) {
    redirect('/index.php');
}

$error = null;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();

    $email = trim((string) ($_POST['email'] ?? ''));
    $senha = (string) ($_POST['senha'] ?? '');

    if ($email === '' || $senha === '') {
        $error = 'Preencha o e-mail e a senha.';
    } else {
        $result = Auth::attemptLogin($email, $senha);
        if ($result['ok']) {
            set_flash('success', 'Bem-vindo(a), ' . ($_SESSION['user_nome'] ?? '') . '!');
            redirect('/index.php');
        }
        $error = $result['error'];
    }
}

$pageTitle = 'Login';
require __DIR__ . '/../partials/header.php';
?>

<div class="row justify-content-center mt-4">
    <div class="col-md-5">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h1 class="h4 text-center mb-3">
                    <i class="bi bi-person-lock text-primary me-2"></i>Acesso ao Sistema
                </h1>

                <?php if ($error !== null): ?>
                    <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="<?= e(base_url('/login.php')) ?>" novalidate>
                    <?= Csrf::field() ?>

                    <div class="mb-3">
                        <label for="email" class="form-label">E-mail corporativo</label>
                        <input type="email" id="email" name="email" class="form-control"
                               value="<?= e($email) ?>" required autofocus>
                    </div>

                    <div class="mb-3">
                        <label for="senha" class="form-label">Senha</label>
                        <input type="password" id="senha" name="senha" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Entrar
                    </button>
                </form>

                <hr>
                <p class="text-center small mb-0">
                    Ainda não possui conta?
                    <a href="<?= e(base_url('/register.php')) ?>">Cadastre-se como funcionário</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>
