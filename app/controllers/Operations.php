<?php
final class Operations {
    const PHASES=['New','Contacted','Planning','Confirmed','Completed','Cancelled'];
    private const COOKIE='__Host-ellcy-planner';

    public static function checkForm(): void {
        if (($_SERVER['HTTP_SEC_FETCH_SITE']??'same-origin')!=='same-origin'
            || (isset($_SERVER['HTTP_ORIGIN']) && parse_url($_SERVER['HTTP_ORIGIN'],PHP_URL_HOST)!==parse_url(APP_URL,PHP_URL_HOST))) {
            http_response_code(403);
            exit;
        }
        Security::requireCsrf();
    }

    public static function prices(): void {
        header('Content-Type: application/json');
        header('Cache-Control: public, max-age=0, s-maxage=30');
        $result=[];
        if (SupabaseStore::enabled()) {
            $rows=SupabaseStore::request('catalog',['select'=>'slug,prices']);
            if ($rows) {
                $catalog=Catalog::all();
                foreach ($rows as $row) {
                    $slug=$row['slug'];
                    if (!$row['prices'] || !isset($catalog[$slug])) continue;
                    foreach ($catalog[$slug]['fields'] as $key=>$field) {
                        if (str_ends_with($key,'-add') || str_ends_with($key,'priceB') || str_ends_with($field[0],' · Both')) continue;
                        $id=($field[2]??'')?:preg_replace('/-price$/','',$key);
                        $result[$slug][$id]=$row['prices'][$key]??$field[1];
                    }
                }
            }
        }
        echo json_encode((object)$result);
    }

    public static function visit(): void {
        header('Cache-Control: no-store');
        $v=$_POST['v']??'';
        if (SupabaseStore::enabled() && ($_SERVER['HTTP_SEC_FETCH_SITE']??'')==='same-origin'
            && is_string($v) && preg_match('/^[a-f0-9]{32}$/D',$v)) {
            try { SupabaseStore::request('visit',[],'POST',['v'=>$v]); } catch(Throwable $e) {}
        }
        http_response_code(204);
    }
    private static function audit(string $actor,string $action): void {
        SupabaseStore::request('activity',[],'POST',compact('actor','action'));
    }
    private static function planner(string $login): ?array {
        if (!preg_match('/^[a-z0-9_-]{3,40}$/D',$login)) return null;
        return SupabaseStore::request('planners',['login'=>'eq.'.$login,'active'=>'eq.true'])[0]??null;
    }
    private static function token(array $p,int $expires): string {
        $data=$p['login'].'|'.$expires;
        return $data.'|'.hash_hmac('sha256','planner|'.$data.$p['passhash'],getenv('SUPABASE_SECRET_KEY'));
    }
    private static function sessionCookie(string $value,int $expires): void {
        setcookie(self::COOKIE,$value,['expires'=>$expires,'secure'=>true,'httponly'=>true,'path'=>'/','samesite'=>'Strict']);
    }
    public static function portal(): void {
        header('Cache-Control: private, no-store');
        header('X-Robots-Tag: noindex');
        if (!BookingPanel::enabled()) { http_response_code(404); return; }
        $plannerMode=true;
        $clerkEnabled=false;
        $post=$_SERVER['REQUEST_METHOD']==='POST';
        if ($post) self::checkForm();
        $action=$_POST['action']??'login';
        if ($post && $action==='out') {
            self::sessionCookie('',1);
            Router::redirect('planner',303);
        }
        $token=$_COOKIE[self::COOKIE]??'';
        [$login,$expiry]=array_pad(explode('|',$token),2,0);
        try {
            $user=self::planner($login);
            if (!$user || (int)$expiry<=time() || !hash_equals(self::token($user,(int)$expiry),$token)) {
                if ($post && $action==='login' && BookingPanel::allowed()) {
                    $user=self::planner(strtolower(trim((string)($_POST['identity']??''))));
                    if ($user && password_verify((string)($_POST['password']??''),$user['passhash'])) {
                        self::audit('Planner: '.$user['login'],'Signed in');
                        $exp=time()+3600;
                        self::sessionCookie(self::token($user,$exp),$exp);
                        Router::redirect('planner',303);
                    }
                }
                if ($post) $error='Sign-in failed or session expired. Please retry later.';
                require VIEWS_PATH.'/admin/login.php';
                return;
            }
            if ($post) {
                $phase=$_POST['phase']??'';
                $id=filter_var($_POST['id']??0,FILTER_VALIDATE_INT);
                if (!$id || !in_array($phase,self::PHASES,true)) throw new RuntimeException();
                SupabaseStore::request('bookings',['id'=>'eq.'.$id,'planner'=>'eq.'.$login,'select'=>'id'],'PATCH',[
                    'phase'=>$phase,'planner_note'=>Security::sanitizeString($_POST['note']??'',500)
                ]);
                Router::redirect('planner',303);
            }
            $rows=self::jobs($login);
            require VIEWS_PATH.'/admin/recent.php';
        } catch(Throwable $e) { http_response_code(503); echo 'Unable to open this assignment. Please sign in again.'; }
    }

    public static function jobs(?string $login=null): array {
        $q=['order'=>'created_at.desc','select'=>'id,order_ref,status,created_at,planner,planner_note,phase,name:details->>name,phone:details->>phone,event_type:details->>event_type,event_date:details->>event_date,venue:details->>event_venue,total:details->>total,items:details->items'];
        if ($login!==null) $q['planner']='eq.'.$login;
        $rows=[];
        $q['limit']=500;
        $q['order']='created_at.desc,id.desc';
        do {
            $q['offset']=count($rows);
            $page=SupabaseStore::request('bookings',$q);
            array_push($rows,...$page);
        } while(count($page)===$q['limit']);
        return $rows;
    }

    private static function export(): void {
        $rows=self::jobs();
        self::audit('Admin','Exported '.count($rows).' bookings');
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="ellcy-bookings-'.date('Y-m-d').'.csv"');
        $out=fopen('php://output','wb');
        fwrite($out,"\xEF\xBB\xBF");
        $columns=['order_ref','created_at','name','phone','event_type','event_date','venue','services','total','status','planner','phase','planner_note'];
        fputcsv($out,$columns,',','"','');
        foreach ($rows as $row) {
            $row['services']=implode('; ',array_map(static fn($item)=>($item['title']??'Service').' x '.(int)($item['qty']??1),$row['items']??[]));
            $cells=[];
            foreach ($columns as $key) {
                $value=(string)($row[$key]??'');
                $cells[]=preg_match('/^[\p{Z}\p{C}]*[=+@\-＝＋＠－]|^[\t\r\n]/u',$value)?"'".$value:$value;
            }
            fputcsv($out,$cells,',','"','');
        }
        fclose($out);
    }

    private static function testBooking(): void {
        $sub='internal:test-booking';
        $customer=SupabaseStore::byGoogle($sub)??SupabaseStore::createCustomer([
            'sub'=>$sub,'email'=>'booking-test@example.invalid','name'=>'ELLCY Test','phone'=>'0000000000'
        ]);
        SupabaseStore::book([
            'user_id'=>$customer['id'],'name'=>'ELLCY Test','phone'=>'0000000000','event_type'=>'TEST · Do not fulfil',
            'event_date'=>date('Y-m-d',strtotime('+14 days')),'event_venue'=>'Test only','total'=>0,
            'items'=>[['title'=>'Assignment check','qty'=>1,'price'=>0]],'test'=>true
        ]);
    }

    private static function upload(array $f): string {
        if ($f['error']!==UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']) || $f['size']>4000000) throw new InvalidArgumentException('File must be under 4 MB.');
        $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','video/mp4'=>'mp4','video/webm'=>'webm'][$mime]??null;
        if (!$ext) throw new InvalidArgumentException('Use JPG, PNG, WebP, MP4 or WebM.');
        $object='ellcy-gallery/'.bin2hex(random_bytes(16)).'.'.$ext;
        $url=rtrim(getenv('SUPABASE_URL'),'/').'/storage/v1/object/';
        $ch=curl_init($url.$object);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>20,CURLOPT_POST=>true,
            CURLOPT_POSTFIELDS=>file_get_contents($f['tmp_name']),
            CURLOPT_HTTPHEADER=>['Content-Type: '.$mime,'apikey: '.getenv('SUPABASE_SECRET_KEY')] ]);
        curl_exec($ch);
        if (!in_array(curl_getinfo($ch,CURLINFO_HTTP_CODE),[200,201],true)) throw new RuntimeException();
        return $url.'public/'.$object;
    }

    private static function save(string $slug,array $entry,array $old): void {
        $rev=(int)($old['revision']??0);
        if ((int)($_POST['rev']??-1)!==$rev) throw new InvalidArgumentException('Another edit was saved. Reload before editing.');
        $prices=[];
        foreach ($entry['fields'] as $key=>$field) {
            $value=$_POST['price'][$key]??'';
            if ($key==='quote' && $value==='') continue;
            $n=filter_var($value,FILTER_VALIDATE_INT);
            if ($n===false || $n<($field[1]===0?0:1) || $n>100000000) throw new InvalidArgumentException('Enter a valid whole rupee amount.');
            if ($n!==$field[1]) $prices[$key]=$n;
        }
        $overview=trim($_POST['overview']??'');
        if (mb_strlen($overview)>12000) throw new InvalidArgumentException('Overview is too long.');
        $media=$old['media']??null;
        if (isset($_POST['default'])) $media=null;
        elseif (isset($_POST['hide'])) $media=[];
        else {
            if ($media!==null) $media=array_values(array_diff_key($media,$_POST['remove']??[]));
            $url=trim($_POST['url']??'');
            if ($url!=='') {
                if (!preg_match('~^https://(?:(?:www\.)?youtube\.com/(?:watch\?v=|shorts/|embed/)|youtu\.be/)([\w-]{11})(?:[?&].*)?$~D',$url,$m)) throw new InvalidArgumentException('Enter a YouTube video link.');
                $media[]='https://www.youtube-nocookie.com/embed/'.$m[1];
            }
            if (isset($_FILES['file']) && $_FILES['file']['error']!==UPLOAD_ERR_NO_FILE) $media[]=self::upload($_FILES['file']);
            if (count($media??[])>12) throw new InvalidArgumentException('Maximum 12 gallery items.');
        }
        $data=compact('slug','overview','media')+['prices'=>(object)$prices,'revision'=>$rev+1];
        SupabaseStore::request('catalog',$rev?['slug'=>'eq.'.$slug,'revision'=>'eq.'.$rev]:[],$rev?'PATCH':'POST',$data);
        if (is_file(Catalog::cachePath())) unlink(Catalog::cachePath());
        self::audit('Admin',"Published $slug · revision ".($rev+1));
    }

    public static function manage(): void {
        $tab=in_array($_GET['tab']??'', ['services','team','activity','bookings'],true)?$_GET['tab']:'overview';
        $slug=(string)($_GET['service']??'');
        $post=$_SERVER['REQUEST_METHOD']==='POST';
        if ($post) self::checkForm();
        try {
            if ($post && $tab==='bookings' && isset($_POST['export'])) { self::export(); return; }
            if ($post && $tab==='bookings' && isset($_POST['test_booking'])) {
                self::testBooking();
                Router::redirect('admin?tab=bookings',303);
            }
            if ($tab==='services') {
                $catalog=Catalog::all();
                $saved=array_column(SupabaseStore::request('catalog'),null,'slug');
                if (!isset($catalog[$slug])) $slug='';
                if ($slug) {
                    $entry=$catalog[$slug];
                    $old=$saved[$slug]??[];
                    if ($post) self::save($slug,$entry,$old);
                }
            } elseif ($tab==='activity') {
                $logs=SupabaseStore::request('activity',['order'=>'id.desc','limit'=>200]);
            } else {
                $team=SupabaseStore::request('planners',['select'=>'login,active,last_job','order'=>'login']);
                if ($post) {
                    $login=strtolower(trim((string)($_POST['login']??'')));
                    if (!preg_match('/^[a-z0-9_-]{3,40}$/D',$login)) throw new InvalidArgumentException('Enter a valid planner ID.');
                    if ($tab==='team' && isset($_POST['password'])) {
                        $pw=$_POST['password'];
                        if (strlen($pw)<12 || strlen($pw)>72) throw new InvalidArgumentException('Use 12 to 72 bytes for the password.');
                        SupabaseStore::request('planners',['select'=>'login'],'POST',['login'=>$login,'passhash'=>password_hash($pw,PASSWORD_BCRYPT,['cost'=>12])]);
                        self::audit('Admin','Added planner '.$login);
                    } elseif ($tab==='team') {
                        $active=($_POST['active']??'')==='1';
                        SupabaseStore::request('planners',['login'=>'eq.'.$login,'select'=>'login'],'PATCH',compact('active'));
                        self::audit('Admin',($active?'Enabled ':'Disabled ').$login);
                    } elseif ($tab==='bookings' && self::planner($login)) {
                        SupabaseStore::request('bookings',['id'=>'eq.'.(int)$_POST['id'],'select'=>'id'],'PATCH',['planner'=>$login]);
                    } else throw new InvalidArgumentException('Choose an active planner.');
                }
                if ($tab!=='team') $rows=self::jobs();
                if ($tab==='overview') $metrics=SupabaseStore::request('metrics',['order'=>'day.desc','limit'=>14]);
            }
            if ($post) Router::redirect('admin?tab='.$tab.'&saved=1'.($slug?'&service='.rawurlencode($slug):''),303);
            require VIEWS_PATH.'/admin/recent.php';
        } catch(Throwable $e) {
            http_response_code($e instanceof InvalidArgumentException?422:503);
            echo $e instanceof InvalidArgumentException?Security::e($e->getMessage()):'Unable to confirm this operation. Reload to check the latest data.';
            echo ' <a href="'.Security::e(Router::url('admin?tab='.$tab)).'">Return to dashboard</a>';
        }
    }
}
