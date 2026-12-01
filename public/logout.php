<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Helpers.php';
require_once __DIR__ . '/../src/Csrf.php';
require_once __DIR__ . '/../src/AuditLogger.php';
require_once __DIR__ . '/../src/Auth.php';

Auth::startSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/index.php');
}

Csrf::verifyOrFail();
Auth::logout();

Auth::startSession();
set_flash('info', 'Você saiu do sistema com segurança.');
redirect('/login.php');
