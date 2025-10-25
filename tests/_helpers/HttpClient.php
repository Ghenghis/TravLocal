<?php
declare(strict_types=1);
final class HttpClient {
    private array $cookies = [];
    private array $headers = [];
    public function setHeader(string $h, string $v): void { $this->headers[$h]=$v; }
    public function get(string $url): array { return $this->request('GET',$url); }
    public function post(string $url, array $fields): array { return $this->request('POST',$url, http_build_query($fields)); }
    private function request(string $method, string $url, ?string $body=null): array {
        $headers = [];
        foreach ($this->headers as $k=>$v) $headers[]="$k: $v";
        if ($this->cookies) { $pairs=[]; foreach($this->cookies as $k=>$v){ $pairs[]=$k.'='.$v; } $headers[]='Cookie: '.implode('; ', $pairs); }
        $opts=['http'=>['method'=>$method,'ignore_errors'=>true,'timeout'=>6,'header'=>implode("\r\n",$headers)]];
        if ($body!==null) { $opts['http']['header'].="\r\nContent-Type: application/x-www-form-urlencoded"; $opts['http']['content']=$body; }
        $ctx=stream_context_create($opts);
        $resp=@file_get_contents($url,false,$ctx);
        $meta=$http_response_header ?? [];
        foreach ($meta as $h) if (stripos($h,'Set-Cookie:')===0) { $kv=trim(substr($h,11)); $parts=explode(';',$kv); $kvs=explode('=',$parts[0],2); if(count($kvs)==2){ $this->cookies[$kvs[0]]=$kvs[1]; } }
        $code=0; foreach($meta as $h){ if(preg_match('/^HTTP\/\d\.\d\s+(\d+)/',$h,$m)){ $code=(int)$m[1]; break; } }
        return [$code, $resp ?? '', $meta];
    }
    public static function extractToken(string $html, string $name='token'): ?string {
        if (preg_match('/name=["\']'.preg_quote($name,'/').'["\']\s+value=["\']([^"\']+)/i',$html,$m)) return $m[1];
        if (preg_match('/\b'.preg_quote($name,'/').'\s*=\s*"([^"]+)"/i',$html,$m)) return $m[1];
        return null;
    }
}
