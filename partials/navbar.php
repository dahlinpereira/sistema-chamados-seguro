<?php
declare(strict_types=1);
$currentUser = Auth::user();
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="<?= e(base_url('/index.php')) ?>">
            <i class="bi bi-shield-lock-fill text-info me-2"></i><?= e(APP_NAME) ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
                aria-controls="mainNavbar" aria-expanded="false" aria-label="Alternar navegação">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <?php if ($currentUser !== null): ?>
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= e(base_url('/index.php')) ?>">
                            <i class="bi bi-speedometer2 me-1"></i>Painel de Chamados
                        </a>
                    </li>
                    <?php if (Auth::isEmployee()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= e(base_url('/chamados/create.php')) ?>">
                                <i class="bi bi-plus-circle me-1"></i>Novo Chamado
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>

                <div class="d-flex align-items-center gap-3 text-light">
                    <div class="small text-end">
                        <div class="fw-semibold"><?= e($currentUser['nome']) ?></div>
                        <span class="badge <?= Auth::isAdmin() ? 'bg-danger' : 'bg-info text-dark' ?>">
                            <?= Auth::isAdmin() ? 'Administrador' : 'Funcionário' ?>
                        </span>
                    </div>
                    <form method="POST" action="<?= e(base_url('/logout.php')) ?>" class="m-0">
                        <?= Csrf::field() ?>
                        <button type="submit" class="btn btn-outline-light btn-sm">
                            <i class="bi bi-box-arrow-right me-1"></i>Sair
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= e(base_url('/login.php')) ?>">Entrar</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= e(base_url('/register.php')) ?>">Cadastrar Funcionário</a>
                    </li>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</nav>
