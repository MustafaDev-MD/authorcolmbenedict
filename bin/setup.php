<?php
// Command line setup. Run on the server:
//   php bin/setup.php admin USERNAME PASSWORD      (creates or resets an admin login, password at least 10 characters)
define('ROOT', dirname(__DIR__));
require ROOT . '/app/bootstrap.php';

if (($argv[1] ?? '') === 'admin' && isset($argv[2], $argv[3])) {
    if (strlen($argv[3]) < 10) exit("Password must be at least 10 characters.\n");
    db()->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?) ON CONFLICT(username) DO UPDATE SET password_hash = excluded.password_hash')
        ->execute([trim($argv[2]), password_hash($argv[3], PASSWORD_DEFAULT)]);
    echo "Admin saved: {$argv[2]}\n";
    exit;
}
echo "Database ready at data/site.sqlite\n";
echo "Create an admin login with: php bin/setup.php admin USERNAME PASSWORD\n";
