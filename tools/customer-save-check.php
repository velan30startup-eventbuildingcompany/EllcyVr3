<?php
// Run with php -n. Simulate Supabase responses; never contact a live database.
if (PHP_SAPI !== 'cli' || extension_loaded('curl')) exit(1);
require __DIR__.'/../app/helpers/SupabaseStore.php';
putenv('SUPABASE_URL=https://test.supabase.co');
putenv('SUPABASE_SECRET_KEY=sb_secret_test');
foreach (['CURLOPT_CUSTOMREQUEST','CURLOPT_RETURNTRANSFER','CURLOPT_CONNECTTIMEOUT',
    'CURLOPT_TIMEOUT','CURLOPT_USERAGENT','CURLOPT_HTTPHEADER','CURLOPT_POSTFIELDS',
    'CURLINFO_HTTP_CODE'] as $i=>$key) define($key,$i);
if (!extension_loaded('curl')) {
function curl_init($url) { return (object)['url'=>$url]; }
function curl_setopt_array($ch,$opts) { $ch->method = $opts[CURLOPT_CUSTOMREQUEST]; }
function curl_setopt($ch,$option,$data) { $ch->data = json_decode($data,true); }
function curl_getinfo($ch,$key) { return 200; }
function curl_exec($ch) {
    global $row,$read;
    if ($ch->method==='POST') $row = $ch->data + ['id'=>7,'status'=>'active'];
    if ($ch->method==='GET') return json_encode($read);
    return json_encode([$row]);
}
}
foreach (['google123','email:fixture'] as $sub) {
    $profile=['sub'=>$sub,'name'=>'Test','email'=>'test@example.invalid','phone'=>'+910000000000'];
    $expected=['id'=>7,'status'=>'active','google_sub'=>$sub]+array_diff_key($profile,['sub'=>1]);
    $read=[$expected];
    if (SupabaseStore::createCustomer($profile)['id']!==7) exit(2);
    foreach ([[],[['phone'=>'wrong']+$expected],[['id'=>8]+$expected],[['status'=>'inactive']+$expected]] as $read) {
        try { SupabaseStore::createCustomer($profile); }
        catch (RuntimeException $e) { continue; }
        throw new Exception('Unexpected profile accepted');
    }
}
echo "Customer read-back checks passed.\n";
