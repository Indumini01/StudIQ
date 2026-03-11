<?php
require_once __DIR__ . '/../config/database.php';
class JWT {
    public static function generate(array $p): string {
        $h = self::e(json_encode(['alg'=>'HS256','typ'=>'JWT']));
        $p['iat']=time(); $p['exp']=time()+JWT_EXPIRY;
        $b = self::e(json_encode($p));
        return "$h.$b.".self::e(hash_hmac('sha256',"$h.$b",JWT_SECRET,true));
    }
    public static function validate(string $t): array|false {
        $parts=explode('.',$t); if(count($parts)!==3) return false;
        [$h,$b,$s]=$parts;
        if(!hash_equals(self::e(hash_hmac('sha256',"$h.$b",JWT_SECRET,true)),$s)) return false;
        $d=json_decode(self::d($b),true);
        return ($d&&(!isset($d['exp'])||$d['exp']>=time()))?$d:false;
    }
    private static function e(string $d):string{return rtrim(strtr(base64_encode($d),'+/','-_'),'=');}
    private static function d(string $d):string{return base64_decode(strtr($d,'-_','+/'));}
}