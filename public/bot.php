<?php
require dirname(__DIR__).'/lib.php';
if(!env('WEBHOOK_SECRET')||!hash_equals(env('WEBHOOK_SECRET'),(string)($_GET['key']??''))){http_response_code(403);exit;}
$u=json_decode(file_get_contents('php://input'),true)?:[];
$cb=$u['callback_query']??null;$m=$cb['message']??$u['message']??null;if(!$m)exit;
$chat=$m['chat']['id'];$me=$cb['from']['id']??$m['from']['id']??0;
$say=fn($t,$k=null,$to=null)=>bale('sendMessage',array_filter(['chat_id'=>$to??$chat,'text'=>$t,'reply_markup'=>$k]));
if(($m['chat']['type']??'private')!=='private')exit;
$role=role($me);$edit=in_array($role,['owner','manager']);
$note=fn($code,$kind,$body)=>q('INSERT INTO log(code,kind,body,by_id) VALUES(?,?,?,?)',[$code,$kind,$body,$me]);
if($cb){bale('answerCallbackQuery',['callback_query_id'=>$cb['id']]);if(!$role)exit;
 [$a,$code,$s]=explode(':',$cb['data'])+[1=>'',2=>''];$o=order($code);if(!$o)exit;
 if($a==='r'){receipt($chat,$code);exit;}
 if(!$edit){$say('دسترسی شما فقط مشاهده است.');exit;}
 if(!isset(STATUS[$s])||$s===$o['status'])exit;
 q('UPDATE orders SET status=? WHERE code=?',[$s,$code]);$note($code,'status',STATUS[$s]);
 if($o['chat'])$say("وضعیت سفارش $code: ".STATUS[$s],null,$o['chat']);
 $say(text(order($code)),buttons($code));exit;}
$t=trim(strtr($m['text']??'',array_combine(preg_split('//u','۰۱۲۳۴۵۶۷۸۹',-1,PREG_SPLIT_NO_EMPTY),range(0,9))));
[$c,$a,$rest]=preg_split('/\s+/u',$t,3)+['','',''];
if($c==='/id'){$say("شناسه شما: $me");exit;}
if(preg_match('/^([A-F0-9]{10})\s+(\d{4})$/i',$t,$x)){$o=order(strtoupper($x[1]));
 if($o&&substr($o['phone'],-4)===$x[2]){q('UPDATE orders SET chat=? WHERE code=?',[$chat,$o['code']]);$say('✅ وصل شد. وضعیت سفارش را همین‌جا می‌فرستیم: '.STATUS[$o['status']]);}else $say('سفارشی با این مشخصات پیدا نشد.');exit;}
if(!$role){$say('برای دریافت خبر سفارش، کد پیگیری و ۴ رقم آخر موبایل را با یک فاصله بفرستید.');exit;}
$code=strtoupper($a);
if($c==='/orders'){$s=isset(STATUS[$a])?$a:null;$r=q('SELECT code,name,status,total FROM orders'.($s?' WHERE status=?':'').' ORDER BY created DESC LIMIT 20',$s?[$s]:[])->fetchAll();
 $say($r?implode("\n",array_map(fn($o)=>"/o {$o['code']}\n{$o['name']} | ".number_format($o['total']).' | '.STATUS[$o['status']],$r)):'سفارشی نیست.');}
elseif($c==='/o'){if($o=order($code)){$l=q('SELECT kind,body,by_id FROM log WHERE code=? ORDER BY id DESC LIMIT 8',[$code])->fetchAll();$say(text($o).($l?"\n\nسابقه:\n".implode("\n",array_map(fn($n)=>"• {$n['kind']}: {$n['body']} ({$n['by_id']})",$l)):''),buttons($code));}else $say('پیدا نشد.');}
elseif(($c==='/note'||$c==='/msg')&&$edit){$o=order($code);if(!$o||!$rest){$say("قالب: $c کد متن");exit;}
 $note($code,$c==='/msg'?'msg':'note',$rest);
 if($c==='/note')$say('یادداشت ثبت شد.');
 else{$ok=$o['chat']&&$say("پیام درباره سفارش $code:\n$rest",null,$o['chat']);$say($ok?'ارسال شد.':'مشتری به بات وصل نیست؛ پیام در صفحه پیگیری او نمایش داده می‌شود.');}}
elseif($c==='/card'&&$role==='owner'&&preg_match('/^\d{16}$/',$a)&&$rest){foreach(['card'=>$a,'holder'=>$rest] as $k=>$v)q('INSERT INTO settings VALUES(?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v',[$k,$v]);$say('کارت ذخیره شد.');}
elseif($c==='/addadmin'&&$role==='owner'&&ctype_digit($a)&&in_array($rest,['manager','viewer'])){q('INSERT INTO admins VALUES(?,?) ON CONFLICT(id) DO UPDATE SET role=excluded.role',[$a,$rest]);$say('مدیر ذخیره شد.');}
elseif($c==='/deladmin'&&$role==='owner'&&ctype_digit($a)){q('DELETE FROM admins WHERE id=?',[$a]);$say('حذف شد.');}
elseif($c==='/admins'&&$role==='owner'){$say("مالک: ".env('OWNER_ID')."\n".implode("\n",array_map(fn($r)=>"{$r['id']} {$r['role']}",q('SELECT * FROM admins')->fetchAll())));}
else $say("/orders [".implode('|',array_keys(STATUS))."]\n/o کد\n/note کد متن\n/msg کد متن\nمالک: /card شماره۱۶رقمی نام\n/addadmin شناسه manager|viewer\n/deladmin شناسه\n/admins");
