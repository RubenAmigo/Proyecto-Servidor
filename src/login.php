<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/services/SessionService.php';
require_once __DIR__ . '/services/UsersService.php';
require_once __DIR__ . '/config/Config.php';

use config\Config;
use services\SessionService;
use services\UsersService;

$session = SessionService::getInstance();
$config = Config::getInstance();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Debes introducir usuario y contraseña';
    } else {
        try {
            $user = (new UsersService($config->db))->authenticate($username, $password);
            $session->login($user);
            header('Location: index.php');
            exit;
        } catch (Exception $ex) {
            $error = $ex->getMessage();
        }
    }
}

require_once __DIR__ . '/header.php';
?>
<h1>Login</h1>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>
<form method="post" action="login.php">
    <div class="form-group">
        <label for="username">Username:</label>
        <input type="text" class="form-control" id="username" name="username" required>
    </div>
    <div class="form-group">
        <label for="password">Password:</label>
        <input type="password" class="form-control" id="password" name="password" required>
    </div>
    <button type="submit" class="btn btn-primary">Login</button>
</form>
<?php require_once __DIR__ . '/footer.php'; ?>
