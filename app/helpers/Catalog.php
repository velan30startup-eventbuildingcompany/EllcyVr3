<?php
final class Catalog {
    public static function key(string $path): string {
        if ($path==='entertainment-activities') return $path.'?type='.Security::sanitizeString($_GET['type']??'photo-booth',40);
        if ($path==='real-flowers') return $path.'/'.(($_GET['group']??'')==='marriage'?'marriage':'reception');
        if ($path==='flower-rangoli') return $path.'/'.Security::sanitizeString($_GET['pkg']??$_GET['size']??'3x3',10).'-feet';
        if ($path==='fake-jewellery') return 'jewellery/'.Security::sanitizeString($_GET['type']??'gold-style',40);
        return $path;
    }

    public static function find(string $slug): array {
        if (!SupabaseStore::enabled()) return [];
        header('Cache-Control: public, max-age=0, s-maxage=20, must-revalidate');
        try {
            $file=self::cachePath();
            $cached=is_file($file) && filemtime($file)>time()-10 ? json_decode((string)file_get_contents($file),true) : null;
            if (!is_array($cached)) {
                $cached=array_column(SupabaseStore::request('catalog',['select'=>'slug,prices,media,overview']),null,'slug');
                if (getenv('VERCEL')==='1') file_put_contents($file,json_encode($cached),LOCK_EX);
            }
            return $cached[$slug]??[];
        } catch(Throwable $e) {
            header('Cache-Control: no-store');
            error_log('ELLCY catalogue unavailable');
            return [];
        }
    }

    public static function cachePath(): string {
        return sys_get_temp_dir().'/ellcy-public-'.hash('sha256',(string)getenv('SUPABASE_URL')).'.json';
    }

    public static function script(array $row): string {
        $json = json_encode(['overview'=>$row['overview']??'', 'media'=>$row['media']??null,'quote'=>$row['prices']['quote']??null],JSON_HEX_TAG|JSON_HEX_AMP);
        return '<script src="'.Security::e(PUBLIC_URL).'/js/published.js?v=3" defer data-content="'.Security::e($json).'"></script>';
    }

    public static function packages(array &$cfg,array $prices): array {
        $fields=[];
        $walk=function (&$list,$prefix) use (&$fields,$prices) {
            foreach ($list as &$pkg) foreach (['price','priceB','add'] as $attr) {
                if (!isset($pkg[$attr])) continue;
                $key=$prefix.$pkg['key'].'-'.$attr;
                $fields[$key]=[$prefix.($pkg['label']??$pkg['key']).($attr==='priceB'?' · Both':''),(int)$pkg[$attr]];
                if (isset($prices[$key])) $pkg[$attr]=(int)$prices[$key];
            }
        };
        if (isset($cfg['packages'])) $walk($cfg['packages'],'');
        if (isset($cfg['groups'])) foreach ($cfg['groups'] as &$g) $walk($g['packages'],$g['key'].'-');
        if (isset($cfg['optionGroups'])) foreach ($cfg['optionGroups'] as &$option) $walk($option['values'],$option['key'].'-');
        return $fields;
    }

    public static function legacy(string &$html,array $prices): array {
        $fields=[];
        // Bind only numeric pricing declarations, not ratings, quantities or IDs.
        $pattern = '~(\b(?:RATE|PRICE)\s*=\s*|data-rate="|\bpriceB?["\']?\s*:\s*)(\d+)\b~';
        $original=$html;
        $html=preg_replace_callback($pattern,function($m)use(&$fields,$prices,$original){
            $key='rate'.count($fields);
            $prefix=substr($original,max(0,$m[0][1]-220),min(220,$m[0][1]));
            $line=substr(strrchr("\n".$prefix,"\n"),1);
            preg_match('~\blabel["\']?\s*:\s*["\']([^"\']+)~',$line,$label);
            preg_match('~\bkey["\']?\s*:\s*["\']([^"\']+)~',$line,$id);
            $fields[$key]=[($label[1]??'Rate '.(count($fields)+1)).(str_contains($m[1][0],'priceB')?' · Both':''),(int)$m[2][0],$id[1]??''];
            return $m[1][0].($prices[$key]??$m[2][0]);
        },$html,-1,$count,PREG_OFFSET_CAPTURE);
        if ($count===1 && isset($prices['rate0'])) {
            $new=$prices['rate0'];
            $html=preg_replace_callback('~(₹|&#x20B9;|&#8377;)\s*([\d,]+)~i',function($m)use($new,$fields,$html){
                $n=(int)str_replace(',','',$m[2]);
                return $n===$fields['rate0'][1] || str_contains($html,'cm-price-val') ? '₹'.number_format($new) : $m[0];
            },$html);
        }
        return $fields;
    }

    private static function config(string $serviceRoute): array {
        $catalogPreview=true;
        return require VIEWS_PATH.'/public/service_detail.php';
    }

    public static function all(): array {
        $dir=ROOT_PATH.'/services/';
        $entries=[];
        foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir)) as $file) {
            if ($file->getExtension()!=='html') continue;
            $path=str_replace('\\','/',substr($file->getPathname(),strlen($dir)));
            $slug=preg_replace('~/index\.html$~','',$path);
            if (preg_match('~^(flowers/|photography/|car-entry/luxury-cars/bmw/)~',$slug)) continue;
            $html=file_get_contents($file->getPathname());
            if (!str_contains($html,'tabOverview') && !str_contains($html,'dec-overview')) continue;
            preg_match('~id="tabOverview"[^>]*>(.*?)</div>|class="dec-overview"[^>]*>(.*?)</div>|"overviewHtml"\s*:\s*"([^"]+)~is',$html,$m);
            $entries[$slug]=['fields'=>self::legacy($html,[]),'text'=>trim(html_entity_decode(strip_tags(end($m)?:'')))];
        }
        unset($entries['fake-jewellery'],$entries['entertainment-activities'],$entries['real-flowers'],$entries['flower-rangoli']);
        $routes=['enter-show-down','car-entry/luxury-cars/bmw/series','car-entry/luxury-cars/bmw/x-m-models','real-flowers/reception','real-flowers/marriage'];
        foreach(['bridal','groom'] as $kind) foreach(['silver','gold','platinum','diamond'] as $tier) $routes[]="make-over/$kind/$tier";
        foreach(['3x3','4x4','5x5','6x6'] as $size) $routes[]="flower-rangoli/$size-feet";
        foreach(['gold','silver','kundan'] as $style) $routes[]="jewellery/$style-style";
        foreach(['aarti','seer'] as $type) foreach([9,11,15,21] as $n) $routes[]="plates-decoration/$type-plates/$n-plates";
        foreach(['human-doll','360-camera','photo-booth'] as $type) $routes[]="entertainment-activities?type=$type";
        foreach(['raj-photography','photo-ventures','moments-studio','lenscraft-chennai'] as $vendor) {
            foreach(['pre-wedding','post-wedding'] as $journey) $routes[]="photography/$journey/$vendor";
            foreach(['traditional-photo-video','traditional-candid-photo','traditional-candid-drone','complete-candid-drone'] as $kind) {
                $routes[]="photography/reception-marriage/$kind/$vendor";
            }
        }
        $query=$_GET;
        try {
            foreach ($routes as $slug) {
                parse_str(parse_url($slug,PHP_URL_QUERY)??'',$_GET);
                $cfg=self::config(explode('?',$slug)[0]);
                $entries[$slug]=['fields'=>self::packages($cfg,[]),'text'=>strip_tags($cfg['overviewHtml']??''),'title'=>$cfg['serviceName']];
            }
        } finally { $_GET=$query; }
        foreach ($entries as &$entry) if (!$entry['fields']) $entry['fields']=['quote'=>['Starting price (optional)',null]];
        ksort($entries);
        return $entries;
    }
}
