<?php
require dirname(__DIR__).'/lib.php';
header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');
$api=$_GET['api']??'';
if($api&&$_SERVER['REQUEST_METHOD']==='POST'){header('Content-Type: application/json');
 $fail=function($e,$s=422){http_response_code($s);exit(json_encode(['error'=>$e],JSON_UNESCAPED_UNICODE));};
 $p=fn($k)=>trim((string)($_POST[$k]??''));
 $phone=strtr($p('phone'),array_combine(preg_split('//u','۰۱۲۳۴۵۶۷۸۹',-1,PREG_SPLIT_NO_EMPTY),range(0,9)));
 if($api==='track'){$o=order(strtoupper($p('code')));if(!$o||$o['phone']!==$phone){sleep(1);$fail('سفارشی با این کد و شماره پیدا نشد.',404);}
  $msg=q("SELECT body FROM log WHERE code=? AND kind='msg' ORDER BY id",[$o['code']])->fetchAll(PDO::FETCH_COLUMN);
  exit(json_encode(['code'=>$o['code'],'text'=>text($o).($msg?"\n\nپیام فروشگاه:\n".implode("\n",$msg):'')],JSON_UNESCAPED_UNICODE));}
 $name=$p('name');$addr=$p('address');$cart=json_decode($p('cart'),true);
 if(!setting('card'))$fail('فروشگاه هنوز شماره کارت ثبت نکرده است.');
 if(mb_strlen($name)<3||mb_strlen($name)>60||mb_strlen($addr)<10||mb_strlen($addr)>500||!preg_match('/^09\d{9}$/',$phone))$fail('نام، موبایل (۱۱ رقم) و نشانی کامل را درست وارد کنید.');
 $lines=[];$total=0;foreach((array)$cart as $id=>$n){$n=(int)$n;if(!isset(PRODUCTS[$id])||$n<1||$n>20)$fail('سبد خرید نامعتبر است.');$x=PRODUCTS[$id];$lines[]="• {$x[0]} × $n";$total+=$x[2]*$n;}
 if(!$lines)$fail('سبد خالی است.');
 $f=$_FILES['receipt']??null;if(!$f||$f['error']||$f['size']>3e6)$fail('تصویر رسید (حداکثر ۳ مگابایت) لازم است.');
 $i=@getimagesize($f['tmp_name']);if(!$i||!in_array($i['mime'],['image/jpeg','image/png','image/webp']))$fail('رسید باید عکس JPG، PNG یا WEBP باشد.');
 if(q("SELECT count(*) FROM orders WHERE phone=? AND created>now()-interval '1 hour'",[$phone])->fetchColumn()>=5)$fail('تعداد سفارش‌ها زیاد است؛ کمی بعد تلاش کنید.',429);
 $code=strtoupper(bin2hex(random_bytes(5)));
 $st=db()->prepare('INSERT INTO orders(code,name,phone,address,items,total,receipt,mime) VALUES(?,?,?,?,?,?,?,?)');
 foreach([$code,$name,$phone,$addr,implode("\n",$lines),$total] as $k=>$v)$st->bindValue($k+1,$v);
 $st->bindValue(7,fopen($f['tmp_name'],'rb'),PDO::PARAM_LOB);$st->bindValue(8,$i['mime']);$st->execute();
 $o=order($code);foreach(admins() as $a){bale('sendMessage',['chat_id'=>$a,'text'=>text($o),'reply_markup'=>buttons($code)]);receipt($a,$code);}
 exit(json_encode(['code'=>$code,'text'=>text($o)],JSON_UNESCAPED_UNICODE));}
$h=fn($s)=>htmlspecialchars($s);$card=setting('card');$bot=env('BOT_USERNAME');
?><!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>سوسیس و کالباس خانگی و تازه</title>
<link href="https://fonts.googleapis.com/css2?family=Lalezar&family=Vazirmatn:wght@400;700&display=swap" rel="stylesheet">
<style>
:root{--ox:#2b0c08;--wine:#8e1712;--paper:#fff5e2;--amber:#ffc42e;--leaf:#8fae72}
*{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;background:var(--ox);color:var(--paper);font:16px/1.9 Vazirmatn,Tahoma,sans-serif}
h1,h2{font-family:Lalezar,Tahoma;font-weight:400;line-height:1.3;margin:0 0 .5em}h1{font-size:clamp(2.6rem,7vw,5.5rem)}h2{font-size:2.4rem}
a{color:var(--amber)}nav{position:sticky;top:0;z-index:5;display:flex;flex-wrap:wrap;gap:1rem;padding:.6rem 5%;background:#2b0c08e8;align-items:center}nav b{font:clamp(1rem,3.5vw,1.7rem) Lalezar;margin-inline-end:auto}
section{padding:4rem 5%}.hero{min-height:85vh;display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));align-items:center;overflow:hidden;background:radial-gradient(circle at 25% 45%,var(--wine),var(--ox) 65%)}
.stage{perspective:900px;display:grid;place-items:center}.stage img{width:min(100%,460px);border-radius:50%;mask-image:radial-gradient(closest-side,#000 68%,transparent);transition:transform .2s ease-out}
button{font:700 1rem Vazirmatn,Tahoma;border:0;border-radius:99px;background:var(--amber);color:var(--ox);padding:.55rem 1.3rem;cursor:pointer}button:disabled{opacity:.5}
:focus-visible{outline:3px solid var(--leaf)}
.grid{display:grid;gap:1.5rem;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));perspective:1000px}
.card{background:var(--paper);color:var(--ox);border-radius:120px 120px 16px 16px;padding:1.2rem;text-align:center;transition:transform .15s,box-shadow .15s;transform-style:preserve-3d}.card:hover{box-shadow:0 30px 40px #0008}
.pic{height:180px;overflow:hidden;font-size:6rem;display:grid;place-items:center;transform:translateZ(40px)}.pic img{width:100%;height:180px;object-fit:cover;border-radius:90px 90px 14px 14px}
.reveal{animation:up linear both;animation-timeline:view();animation-range:entry 0% entry 35%}@keyframes up{from{opacity:.2;translate:0 50px}}
input,textarea{width:100%;font:inherit;padding:.6rem;margin:.3rem 0;border-radius:10px;border:1px solid var(--amber);background:#fff;color:#222}
.box{max-width:620px;margin:auto}pre{white-space:pre-wrap;font:inherit;background:#0004;padding:1rem;border-radius:12px}pre:empty{display:none}
@media(prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}
</style>
<nav><b>سوسیس و کالباس خانگی</b><a href="#shop">محصولات</a><a href="#track">پیگیری</a><a href="#contact">تماس</a><a href="#cart">سبد (<span id="n">0</span>)</a></nav>
<section class="hero"><div><h1>سوسیس و کالباس<br>خانگی و تازه</h1><p>با طعم واقعی و کیفیت عالی. ارسال به سراسر کشور.</p><a href="#shop"><button>دیدن محصولات</button></a></div>
<div class="stage"><img data-d="45" src="img/hero.webp" alt="سوسیس خانگی تازه"></div></section>
<section id="shop"><h2>محصولات</h2><p id="cats"><button data-c="">همه</button> <?php foreach(array_unique(array_column(PRODUCTS,1)) as $c)echo "<button data-c=\"{$h($c)}\">{$h($c)}</button> ";?></p><div class="grid">
<?php foreach(PRODUCTS as $id=>$x):?><article class="card reveal" data-c="<?=$h($x[1])?>"><div class="pic"><?=$x[5]?"<img loading=\"lazy\" src=\"{$h($x[5])}\" alt=\"{$h($x[0])}\">":$x[4]?></div><h2><?=$h($x[0])?></h2><p><?=$h($x[3])?></p><p><b><?=number_format($x[2])?> تومان</b></p><input type="number" min="1" max="20" value="1" aria-label="تعداد" style="width:5rem"> <button data-add="<?=$id?>">افزودن به سبد</button></article><?php endforeach?>
</div></section>
<section id="cart"><div class="box"><h2>سبد خرید</h2><div id="list"></div>
<form id="order"><p><?php if($card):?>مبلغ را کارت‌به‌کارت کنید:<br><b dir="ltr"><?=$h(implode('-',str_split($card,4)))?></b> به نام <?=$h(setting('holder'))?><?php else:?>پرداخت هنوز فعال نشده است.<?php endif?></p>
<input name="name" placeholder="نام و نام خانوادگی" required><input name="phone" placeholder="موبایل 09…" inputmode="tel" required><textarea name="address" placeholder="نشانی کامل" required></textarea>
<label>تصویر رسید<input type="file" name="receipt" accept="image/jpeg,image/png,image/webp" required></label><button>ثبت سفارش</button></form><pre id="done" aria-live="polite"></pre>
<?php if($bot):?><p>برای دریافت خبر سفارش در بله، <a href="https://ble.ir/<?=$h($bot)?>">بات ما</a> را باز کنید و کد پیگیری و ۴ رقم آخر موبایل را بفرستید.</p><?php endif?></div></section>
<section id="track"><div class="box"><h2>پیگیری سفارش</h2><form id="tr"><input name="code" placeholder="کد پیگیری" required><input name="phone" placeholder="موبایل" required><button>نمایش سفارش</button></form><pre id="res" aria-live="polite"></pre></div></section>
<section id="contact"><div class="box"><img src="img/chef.webp" alt="" loading="lazy" style="width:150px;float:left;border-radius:80px;margin-inline-start:1rem"><h2>تماس با ما</h2><p>سؤال یا سفارش ویژه دارید؟ زنگ بزنید: <a href="tel:09216446409">09216446409</a></p></div></section>
<script>
const P=<?=json_encode(array_map(fn($x)=>[$x[0],$x[2]],PRODUCTS),JSON_UNESCAPED_UNICODE)?>,$=s=>document.querySelector(s),all=s=>document.querySelectorAll(s);
let cart={};try{cart=JSON.parse(localStorage.cart)||{}}catch(e){}
function draw(){let t=0,n=0;const L=$('#list');L.textContent='';for(const id in cart){if(!P[id]){delete cart[id];continue}const q=cart[id];t+=P[id][1]*q;n+=q;const d=document.createElement('p'),b=document.createElement('button');d.textContent=`${P[id][0]} × ${q} `;b.textContent='حذف';b.onclick=()=>{delete cart[id];draw()};d.append(b);L.append(d)}
L.append(n?`جمع: ${t.toLocaleString('fa')} تومان`:'سبد خالی است؛ از محصولات انتخاب کنید.');$('#n').textContent=n;try{localStorage.cart=JSON.stringify(cart)}catch(e){}}
all('[data-add]').forEach(b=>b.onclick=()=>{const id=b.dataset.add,v=Math.max(1,parseInt(b.previousElementSibling.value)||1);cart[id]=Math.min(20,(cart[id]||0)+v);draw();b.textContent='افزوده شد ✓';setTimeout(()=>b.textContent='افزودن به سبد',1200)});
all('[data-c]').forEach(b=>b.tagName=='BUTTON'&&(b.onclick=()=>all('.card').forEach(c=>c.hidden=b.dataset.c&&c.dataset.c!=b.dataset.c)));
function send(f,api,out,after){f.onsubmit=async e=>{e.preventDefault();const d=new FormData(f),b=f.querySelector('button');d.append('cart',JSON.stringify(cart));b.disabled=true;out.textContent='در حال ارسال…';try{const r=await fetch('?api='+api,{method:'POST',body:d}),j=await r.json();out.textContent=j.error||j.text;if(r.ok&&after)after()}catch(x){out.textContent='ارتباط برقرار نشد. دوباره تلاش کنید.'}b.disabled=false}}
send($('#order'),'order',$('#done'),()=>{cart={};draw();$('#order').reset()});send($('#tr'),'track',$('#res'));
if(matchMedia('(prefers-reduced-motion: no-preference)').matches){let x=0,y=0;const move=()=>all('.stage img').forEach(i=>{const d=i.dataset.d;i.style.transform=`translate(${x*d}px,${y*d+scrollY*d/300}px) rotateY(${x*14}deg) rotateX(${-y*10}deg)`});
addEventListener('pointermove',e=>{x=e.clientX/innerWidth-.5;y=e.clientY/innerHeight-.5;move()});addEventListener('scroll',move,{passive:true});
all('.card').forEach(c=>{c.onpointermove=e=>{if(e.pointerType!='mouse')return;const r=c.getBoundingClientRect();c.style.transform=`rotateY(${((e.clientX-r.left)/r.width-.5)*14}deg) rotateX(${(.5-(e.clientY-r.top)/r.height)*10}deg)`};c.onpointerleave=()=>c.style.transform=''})}
draw();
</script></html>
