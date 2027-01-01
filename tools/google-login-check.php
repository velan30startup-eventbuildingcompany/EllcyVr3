<?php
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../app/helpers/Security.php';
require __DIR__ . '/../app/helpers/GoogleLogin.php';
require __DIR__ . '/../app/models/User.php';
class Database {
    public static array $row;
    public static function fetchOne($sql, $params) { return self::$row; }
    public static function query($sql, $params) {}
}
function mustReject(callable $fn): void {
    try { $fn(); } catch (RuntimeException $e) { return; }
    throw new Exception('Unexpected acceptance');
}
$profile = ['sub'=>'123', 'email'=>'test@example.com', 'email_verified'=>true, 'name'=>'Test'];
if (GoogleLogin::customerProfile($profile)['name'] !== 'Test') exit(1);
mustReject(fn()=>GoogleLogin::customerProfile(['email_verified'=>false] + $profile));
mustReject(fn()=>GoogleLogin::customerProfile(['sub'=>''] + $profile));
mustReject(fn()=>GoogleLogin::finish());
$_COOKIE['__Host-ellcy-google'] = json_encode([bin2hex(random_bytes(32)), '/', time()+600]);
$_GET['state'] = 'wrong';
mustReject(fn()=>GoogleLogin::finish());
Database::$row = ['id'=>1, 'name'=>'Test', 'email'=>$profile['email'], 'role'=>'user', 'status'=>'active', 'phone'=>'+919876543210'];
if (User::googleCustomer($profile)['id'] !== 1) exit(1);
foreach (['role'=>'admin','status'=>'banned','email'=>'other@example.com'] as $key=>$value) {
    $original = Database::$row[$key];
    Database::$row[$key] = $value;
    mustReject(fn()=>User::googleCustomer($profile));
    Database::$row[$key] = $original;
}
echo "Google customer checks passed.\n";
