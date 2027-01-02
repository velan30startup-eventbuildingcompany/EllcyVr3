<?php
// CLI: pass four 4x5 AI animation atlases in display order. Requires PHP GD.
if (PHP_SAPI !== 'cli' || $argc !== 5) exit(1);
$names = explode(' ', 'dj bridal-groom-styling decoration catering-boys entertainment-activities snacks-stalls photography musical-band bouncers dancers food enter-show-down real-flowers fake-jewellery car-entry plates-decoration flower-rangoli food-breakfast food-lunch food-dinner');
$dir = dirname(__DIR__).'/public/uploads/service-motion';
if (!is_dir($dir)) mkdir($dir,0755,true);
function u24(int $v): string { return substr(pack('V',$v),0,3); }
function chunk(string $type,string $data): string {
    return $type.pack('V',strlen($data)).$data.(strlen($data)%2 ? "\0" : '');
}
foreach (array_slice($argv,1) as $i=>$file) {
    $sheet = imagecreatefrompng($file);
    $w = imagesx($sheet)/4;
    $h = imagesy($sheet)/5;
    for ($y=0;$y<5;$y++) {
        $slug = $names[5*$i+$y];
        if (5*$i+$y >= 11) break;
        $base = "$dir/$slug";
        $frames = [];
        for ($x=0;$x<4;$x++) {
            $size = 256;
            $im = imagecreatetruecolor($size,$size);
            imagecopyresampled($im,$sheet,0,0,round($x*$w)+4,round($y*$h)+4,$size,$size,floor($w)-8,floor($h)-8);
            $frames[] = $im;
        }
        imagewebp($frames[2],"$base-still.webp",78);
        foreach ([128] as $side) {
            $dims = u24($side-1).u24($side-1);
            $web = chunk('VP8X',"\x02\0\0\0".$dims).chunk('ANIM',str_repeat("\0",6));
            $parts = [];
            $gif = 'GIF89a'.pack('vvCCC',$side,$side,112,0,0)."\x21\xFF\x0BNETSCAPE2.0\x03\x01\0\0\0";
            foreach ($frames as $frame) {
                $im = imagescale($frame,$side,$side,IMG_BICUBIC_FIXED);
                ob_start();
                imagewebp($im,null,72);
                $vp8 = substr(ob_get_clean(),12);
                if (!str_starts_with($vp8,'VP8 ')) throw new Exception('Expected opaque WebP');
                ob_start();
                imagegif($im);
                $raw = ob_get_clean();
                $bits = ord($raw[10]) & 7;
                $len = 6 << $bits;
                if ($raw[13+$len] !== ',') throw new Exception('Unexpected GIF descriptor');
                $local = substr($raw,13+$len,9).chr(128|$bits).substr($raw,13,$len).substr($raw,23+$len,-1);
                $parts[] = [$vp8,$local];
            }
            foreach ([0,1,2,3,2,1] as $j) {
                $delay = [19,13,14,18][$j]+($i+$y)%3;
                $web .= chunk('ANMF',str_repeat("\0",6).$dims.u24($delay*10)."\x02".$parts[$j][0]);
                $gif .= "\x21\xf9\x04\x04".pack('v',$delay)."\0\0".$parts[$j][1];
            }
            $suffix = $side===128 ? '-small' : '';
            file_put_contents("$base$suffix.webp",'RIFF'.pack('V',strlen($web)+4).'WEBP'.$web);
            file_put_contents("$base.gif",$gif.';');
        }
    }
}
