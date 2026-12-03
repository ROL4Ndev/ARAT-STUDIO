<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$directory = storage_path('app/private/ensayo-final');
$prepare = ($argv[1] ?? '') === 'Preparar';
$name = 'arat_ensayo_final';
$config = config('database.connections.mysql');
if (! app()->environment('local') || config('database.default') !== 'mysql'
    || $config['database'] !== $name || $config['url'] || $config['host'] !== '127.0.0.1' || (int) $config['port'] !== 3317) {
    throw new RuntimeException('Usa tools/demo.ps1 para elegir la instancia aislada.');
}
$server = new PDO('mysql:host=127.0.0.1;port=3317', $config['username'], $config['password']);
$actual = realpath($server->query('SELECT @@datadir')->fetchColumn());
if (! $actual || strcasecmp($actual, (string) realpath($directory.'/mariadb')) !== 0) {
    throw new RuntimeException('El directorio de MariaDB no corresponde al ensayo.');
}
if ($prepare) {
    $server->exec('CREATE DATABASE IF NOT EXISTS arat_ensayo_final CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
}
$info = DB::selectOne('SELECT DATABASE() AS db, VERSION() AS version, @@port AS port');
if ($info->db !== $name || (int) $info->port !== 3317) {
    throw new RuntimeException('Base o puerto inesperado.');
}
echo "{$info->version} | {$info->db} | 127.0.0.1:{$info->port}".PHP_EOL;
if (! $prepare) {
    return;
}

function runCommand(string $name, array $options = []): void
{
    $status = Artisan::call($name, $options);
    echo Artisan::output();
    if ($status !== 0) {
        throw new RuntimeException('Falló '.$name);
    }
}
runCommand('migrate', ['--force' => true]);
runCommand('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);
$credentials = $directory.'/cuentas.json';
if (! is_file($credentials)) {
    $accounts = [];
    foreach (['admin', 'gestor'] as $role) {
        $accounts[$role] = ['email' => $role.'@ensayo.example.test', 'password' => bin2hex(random_bytes(12))];
    }
    file_put_contents($credentials, json_encode($accounts, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), LOCK_EX);
}
$accounts = json_decode(file_get_contents($credentials), true, flags: JSON_THROW_ON_ERROR);
foreach ($accounts as $role => $account) {
    $user = User::firstOrNew(['email' => $account['email']]);
    if (! $user->exists) {
        $user->forceFill(['role' => $role, 'is_active' => true, 'name' => 'Ensayo '.$role, 'password' => $account['password']])->save();
    }
}
$actor = User::where('email', $accounts['admin']['email'])->firstOrFail();
// Este mantenimiento usa exclusivamente la caché de la base de ensayo.
$maintenance = app()->maintenanceMode();
$wasDown = $maintenance->active();
if (! $wasDown) {
    $maintenance->activate(['status' => 503]);
}
try {
    runCommand('demo:prepare', ['--actor' => $actor->id, '--apply' => true]);
    runCommand('demo:deliverables', ['--actor' => $actor->id, '--apply' => true]);
} finally {
    if (! $wasDown) {
        $maintenance->deactivate();
    }
}
