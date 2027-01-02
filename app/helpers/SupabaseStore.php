<?php
// Backend only. The secret bypasses RLS; customer reads must be scoped here.
final class SupabaseStore {
    public static function enabled(): bool {
        return getenv('SUPABASE_URL') || getenv('SUPABASE_SECRET_KEY');
    }

    public static function request(string $table, array $query=[], string $method='GET', ?array $data=null): array {
        $url = rtrim((string)getenv('SUPABASE_URL'), '/');
        $key = (string)getenv('SUPABASE_SECRET_KEY');
        if (!preg_match('~^https://[a-z0-9]+\.supabase\.co$~D', $url)
            || !preg_match('/^sb_secret_[\w-]+$/D', $key)) throw new RuntimeException('Storage not configured');
        $path = $url.'/rest/v1/'.($table==='visit'?'rpc/':'').'ellcy_'.$table;
        if ($query) $path .= '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        $ch = curl_init($path);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST=>$method, CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_CONNECTTIMEOUT=>4, CURLOPT_TIMEOUT=>10, CURLOPT_USERAGENT=>'ELLCY-Server/1',
            CURLOPT_HTTPHEADER=>['apikey: '.$key, 'Content-Type: application/json',
                $method==='DELETE' ? 'Prefer: return=minimal' : 'Prefer: return=representation'],
        ]);
        if ($data !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data, JSON_THROW_ON_ERROR));
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($body === false || $code < 200 || $code >= 300) {
            error_log("ELLCY $method $table failed ($code)");
            throw new RuntimeException('Storage unavailable');
        }
        if ($method==='DELETE' || $table==='visit') return [];
        $rows = json_decode($body,true,32,JSON_THROW_ON_ERROR);
        if ($method!=='GET' && count($rows)!==1) throw new RuntimeException('Write not confirmed');
        return $rows;
    }

    public static function emailEnabled(): bool {
        return GoogleLogin::enabled() && self::enabled() && getenv('SUPABASE_PUBLISHABLE_KEY');
    }

    private static function authRequest(string $endpoint, array $payload, string $token=''): array {
        $base = rtrim((string)getenv('SUPABASE_URL'), '/');
        $key = (string)getenv('SUPABASE_PUBLISHABLE_KEY');
        if (!self::emailEnabled() || !preg_match('~^https://[a-z0-9]+\.supabase\.co$~D', $base)
            || !str_starts_with($key,'sb_publishable_')) throw new RuntimeException();
        $headers = ['apikey: '.$key, 'Content-Type: application/json'];
        if ($token !== '') $headers[] = 'Authorization: Bearer '.$token;
        $ch = curl_init($base.'/auth/v1/'.$endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER=>true, CURLOPT_CONNECTTIMEOUT=>4, CURLOPT_TIMEOUT=>12,
            CURLOPT_CUSTOMREQUEST=>$token === '' ? 'POST' : 'PUT',
            CURLOPT_HTTPHEADER=>$headers,
            CURLOPT_POSTFIELDS=>json_encode($payload, JSON_THROW_ON_ERROR)
        ]);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch,CURLINFO_HTTP_CODE);
        if ($body===false || $code<200 || $code>=300) throw new RuntimeException('', $code);
        return $body === '' ? [] : json_decode($body,true,32,JSON_THROW_ON_ERROR);
    }

    public static function requestReset(string $email): void {
        self::authRequest('recover', compact('email'));
    }

    public static function resetPassword(string $token,string $password): void {
        if (!preg_match('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/D',$token)
            || strlen($token)>8192 || strlen($password)<8 || strlen($password)>72) throw new RuntimeException();
        $result = self::authRequest('user',compact('password'),$token);
        $customer = self::byGoogle('email:'.$result['id']);
        if ($customer) self::request('sessions',['user_id'=>'eq.'.(int)$customer['id']],'DELETE');
    }

    public static function authenticateEmail(string $email, string $password, bool $signup): ?array {
        $result = self::authRequest($signup ? 'signup' : 'token?grant_type=password', compact('email','password'));
        if ($signup) return null;
        $user = $result['user'] ?? [];
        if (empty($result['access_token']) || empty($user['email_confirmed_at'])
            || !preg_match('/^[a-f0-9-]{36}$/D', $user['id'] ?? '')
            || strcasecmp($user['email'] ?? '', $email)!==0) throw new RuntimeException();
        // A colon cannot appear in an accepted Google subject. Never match by email alone.
        return ['sub'=>'email:'.$user['id'],'email'=>$user['email'],'name'=>''];
    }

    public static function byGoogle(string $sub): ?array {
        $row = self::request('customers',['google_sub'=>'eq.'.$sub,'limit'=>1])[0] ?? null;
        return $row ? $row + ['role'=>'user'] : null;
    }

    public static function createCustomer(array $profile): array {
        $fields = [
            'google_sub'=>$profile['sub'], 'email'=>$profile['email'],
            'name'=>$profile['name'], 'phone'=>$profile['phone']
        ];
        $created = self::request('customers', [], 'POST', $fields)[0];
        // Use the same read path as a returning customer before starting a session.
        $saved = self::byGoogle($profile['sub']);
        if (!$saved || empty($created['id']) || $saved['id'] !== $created['id']
            || $saved['status'] !== 'active' || array_diff_assoc($fields, $saved)) {
            throw new RuntimeException('Customer save not confirmed');
        }
        return $saved;
    }

    public static function customer(int $id, ?array $changes=null): array {
        $rows = self::request('customers',['id'=>'eq.'.$id,'status'=>'eq.active','select'=>'id,name,email,phone'],
            $changes ? 'PATCH' : 'GET', $changes);
        $saved = $rows[0] ?? throw new RuntimeException('Customer unavailable');
        if ($saved['id'] !== $id || ($changes && array_diff_assoc($changes, $saved))) {
            throw new RuntimeException('Customer changes not confirmed');
        }
        return $saved;
    }

    public static function start(string $digest, int $id): void {
        self::request('sessions', [], 'POST', [
            'token_hash'=>$digest,'user_id'=>$id,'expires_at'=>time()+SESSION_LIFETIME
        ]);
        if (random_int(1,20)===1) {
            try { self::request('sessions',['expires_at'=>'lte.'.time()],'DELETE'); }
            catch (Throwable $e) { error_log('Session cleanup deferred'); }
        }
    }

    public static function end(string $digest): void {
        self::request('sessions',['token_hash'=>'eq.'.$digest],'DELETE');
    }

    public static function restore(string $digest): ?array {
        $rows = self::request('sessions',[
            'token_hash'=>'eq.'.$digest, 'expires_at'=>'gt.'.time(),
            'select'=>'ellcy_customers!inner(id,name,status)', 'ellcy_customers.status'=>'eq.active'
        ]);
        return $rows[0]['ellcy_customers'] ?? null;
    }

    public static function book(array $details): string {
        $row = self::request('bookings',['select'=>'order_ref'],'POST',[
            'user_id'=>(int)$details['user_id'], 'order_ref'=>'ELL-'.strtoupper(bin2hex(random_bytes(8))),
            'details'=>$details
        ])[0];
        return $row['order_ref'];
    }

    // Admin dashboard only. Do not return private contact details or notes.
    public static function recentBookings(): array {
        return self::request('bookings', [
            'order'=>'created_at.desc','limit'=>50,
            'select'=>'order_ref,status,event_type:details->>event_type,event_date:details->>event_date,total:details->>total'
        ]);
    }

    public static function history(int $id, int $limit): array {
        $rows = self::request('bookings', [
            'user_id'=>'eq.'.$id,'order'=>'created_at.desc','limit'=>$limit,
            'select'=>'id,order_ref,status,created_at,event_type:details->>event_type,event_date:details->>event_date,total:details->total,items:details->items'
        ]);
        return array_map(static function ($row) {
            return $row + ['items_json'=>json_encode($row['items'])];
        }, $rows);
    }
}
