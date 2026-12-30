<?php
const STATUS=['pending'=>'در انتظار تأیید','confirmed'=>'تأییدشده','preparing'=>'در حال آماده‌سازی','sent'=>'ارسال‌شده','done'=>'تکمیل‌شده','cancelled'=>'لغوشده'];
const PRODUCTS=[ // [نام, دسته, قیمت تومان, توضیح, ایموجی, آدرس عکس اختیاری]
 1=>['سوسیس بندری','سوسیس',390000,'بسته ۵۰۰ گرمی','','img/bandari.webp'],
 2=>['سوسیس مرغی','سوسیس',290000,'بسته ۵۰۰ گرمی','','img/morghi.webp'],
 3=>['سوسیس خانگی مخلوط','سوسیس',370000,'بسته ۵۰۰ گرمی، ترکیب چند طعم','','img/mix.webp'],
 4=>['کالباس خانگی','کالباس',350000,'۵۰۰ گرم','','img/khanegi.webp'],
 5=>['کالباس گوشت','کالباس',480000,'۵۰۰ گرم','','img/goosht.webp'],
 6=>['کالباس مخصوص','کالباس',420000,'۵۰۰ گرم','','img/makhsoos.webp'],
 7=>['جعبه خانواده','بسته‌ها',990000,'ترکیب سوسیس و کالباس','','img/box.webp'],
];
function env($k,$d=''){$v=getenv($k);return $v===false||$v===''?$d:$v;}
function db(){static $p;if($p)return $p;$u=parse_url(env('DATABASE_URL'));
 $p=new PDO("pgsql:host={$u['host']};port=".($u['port']??5432).";dbname=".ltrim($u['path'],'/'),urldecode($u['user']),urldecode($u['pass']??''),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
 $p->exec("CREATE TABLE IF NOT EXISTS orders(code text PRIMARY KEY,name text,phone text,address text,items text,total bigint,receipt bytea,mime text,status text DEFAULT 'pending',chat bigint,created timestamptz DEFAULT now());
 CREATE TABLE IF NOT EXISTS log(id serial,code text,kind text,body text,by_id bigint,at timestamptz DEFAULT now());
 CREATE TABLE IF NOT EXISTS admins(id bigint PRIMARY KEY,role text);
 CREATE TABLE IF NOT EXISTS settings(k text PRIMARY KEY,v text);");return $p;}
function q($s,$a=[]){$st=db()->prepare($s);$st->execute($a);return $st;}
function setting($k,$d=''){$v=q('SELECT v FROM settings WHERE k=?',[$k])->fetchColumn();return $v===false?$d:$v;}
function role($id){if((string)$id===env('OWNER_ID'))return 'owner';return q('SELECT role FROM admins WHERE id=?',[$id])->fetchColumn()?:'';}
function admins(){return array_unique(array_filter(array_merge([env('OWNER_ID')],q('SELECT id FROM admins')->fetchAll(PDO::FETCH_COLUMN))));}
function bale($m,$d){if(!env('BOT_TOKEN'))return false;$c=curl_init(env('BALE_API','https://tapi.bale.ai').'/bot'.env('BOT_TOKEN')."/$m");
 $file=false;foreach($d as $v)if($v instanceof CURLStringFile)$file=true;
 curl_setopt_array($c,[CURLOPT_POST=>1,CURLOPT_RETURNTRANSFER=>1,CURLOPT_TIMEOUT=>8,CURLOPT_POSTFIELDS=>$file?$d:json_encode($d),CURLOPT_HTTPHEADER=>$file?[]:['Content-Type: application/json']]);
 $r=json_decode((string)curl_exec($c),true);if(empty($r['ok']))error_log("bale $m failed");return !empty($r['ok']);}
function order($code){return q('SELECT code,name,phone,address,items,total,status,chat,mime FROM orders WHERE code=?',[$code])->fetch();}
function text($o){return "🧾 سفارش {$o['code']}\nوضعیت: ".STATUS[$o['status']]."\n👤 {$o['name']}\n📞 {$o['phone']}\n📍 {$o['address']}\n\n{$o['items']}\n💰 ".number_format($o['total'])." تومان";}
function buttons($code){$b=[];foreach(STATUS as $k=>$v)$b[]=['text'=>$v,'callback_data'=>"s:$code:$k"];$r=array_chunk($b,2);$r[]=[['text'=>'🖼 رسید','callback_data'=>"r:$code:x"]];return ['inline_keyboard'=>$r];}
function receipt($chat,$code){$x=q('SELECT receipt,mime FROM orders WHERE code=?',[$code])->fetch();if(!$x)return;$b=is_resource($x['receipt'])?stream_get_contents($x['receipt']):$x['receipt'];
 bale('sendPhoto',['chat_id'=>$chat,'caption'=>"رسید $code",'photo'=>new CURLStringFile($b,'receipt.'.explode('/',$x['mime'])[1],$x['mime'])]);}
