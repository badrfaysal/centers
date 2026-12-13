<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $centerSettings['center_name'] ?? 'مركز التخاطب وتنمية المهارات' }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Baloo+Bhaijaan+2:wght@400;500;700;800&display=swap">
@php
    $brandPrimary  = $centerSettings['primary_color'] ?? '#6C43E0';
    $brandDeep     = $centerSettings['secondary_color'] ?? '#2E1A73';
    $brandAccent   = $centerSettings['accent_color'] ?? '#FFD166';
    $serverTheme   = ($centerSettings['theme_mode'] ?? 'light') === 'dark' ? 'dark' : 'light';
    $serverThemeTs = (int) ($centerSettings['theme_updated_at'] ?? 0);
@endphp
<script>
(function(){
  try {
    var srvMode = @json($serverTheme);
    var srvTs = Number(@json($serverThemeTs)) || 0;
    var storedMode = localStorage.getItem('tk_theme_mode');
    var storedTs = Number(localStorage.getItem('tk_theme_ts') || '0');
    var mode = srvMode;
    if (srvTs > storedTs) {
      mode = srvMode;
      localStorage.setItem('tk_theme_mode', mode);
      localStorage.setItem('tk_theme_ts', String(srvTs));
    } else if (storedMode === 'dark' || storedMode === 'light') {
      mode = storedMode;
    }
    document.documentElement.setAttribute('data-theme', mode);
  } catch (e) {
    document.documentElement.setAttribute('data-theme', @json($serverTheme));
  }
})();
</script>
<style>
:root{--bg:#FFF6EA;--ink:#221A45;--muted:#55507A;--deep:{{ $brandDeep }};--primary:{{ $brandPrimary }};--sun:{{ $brandAccent }};--coral:#FF8F82;--sky:#7CD4FF;--mint:#5EE0B5;--pink:#FF9BC4;--surface:#FFFFFF;--surface-alt:#FFF6EA;--border:#F1E9FF;--hdr-bg:rgba(255,246,234,.96);--hdr-border:#F3E6D2}
::view-transition-old(root),::view-transition-new(root){animation:none;mix-blend-mode:normal}
::view-transition-old(root){z-index:1}::view-transition-new(root){z-index:9999}
html.tk-theme-transitioning,html.tk-theme-transitioning *{transition:background-color .42s cubic-bezier(.22,1,.36,1),color .32s ease,border-color .35s ease!important}
html[data-theme="dark"]{color-scheme:dark;--bg:#110E22;--ink:#F4F1FF;--muted:#C2B8E0;--surface:#1B1633;--surface-alt:#241E44;--border:#312858;--hdr-bg:rgba(17,14,34,.94);--hdr-border:#2B234D}
*{box-sizing:border-box}
html{scroll-behavior:smooth}
body{margin:0;background:var(--bg);color:var(--ink);font-family:'Baloo Bhaijaan 2',Tahoma,sans-serif;font-size:17px;line-height:1.7}
h1,h2,h3,p{margin:0}
a{color:inherit;text-decoration:none}
.wrap{max-width:1160px;margin:auto;padding:0 20px}
section{padding:76px 0;scroll-margin-top:76px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:48px;padding:0 24px;border:0;border-radius:99px;font:700 16px 'Baloo Bhaijaan 2',Tahoma,sans-serif;background:var(--primary);color:#fff;cursor:pointer;transition:transform .2s}
.btn:hover{transform:translateY(-3px)}
.btn.sun{background:var(--sun);color:#2E1A00}
.btn.line{background:var(--surface);color:var(--ink);border:2px solid var(--border)}
header{position:sticky;top:0;z-index:20;background:var(--hdr-bg);backdrop-filter:blur(8px);border-bottom:2px solid var(--hdr-border)}
header .wrap{display:flex;align-items:center;gap:14px;min-height:74px}
.logo{display:flex;align-items:center;gap:10px;font-weight:800;font-size:20px;line-height:1.2;flex:none}
.logo i{width:46px;height:46px;border-radius:16px 16px 4px 16px;background:var(--coral);display:grid;place-items:center;font-style:normal;font-size:24px}
.logo small{display:block;font-size:12px;font-weight:500;color:var(--primary)}
nav{display:flex;gap:14px;margin:auto;font-weight:700;font-size:14.5px;white-space:nowrap}
nav a{transition:color .15s}
nav a:hover{color:var(--primary)}
header .btn{min-height:42px;padding:0 16px;font-size:14px;flex:none}
.theme-pill{width:42px;height:42px;border-radius:99px;border:2px solid var(--border);background:var(--surface);color:var(--ink);display:grid;place-items:center;font-size:18px;cursor:pointer;flex:none;transition:transform .18s}
.theme-pill:hover{transform:scale(1.06)}
.theme-pill .sun-ic{display:none}
html[data-theme="dark"] .theme-pill .sun-ic{display:inline}
html[data-theme="dark"] .theme-pill .moon-ic{display:none}
#menu{display:none;margin-right:auto}
.tagline{display:inline-block;background:var(--surface);border-radius:99px;padding:4px 16px;font-weight:700;font-size:14px;color:var(--primary);border:2px solid var(--border)}
.hero{display:grid;grid-template-columns:1.1fr .9fr;gap:40px;align-items:center}
h1{font-size:clamp(34px,5vw,58px);line-height:1.35;font-weight:800;margin:14px 0}
mark{background:linear-gradient(transparent 62%,var(--sun) 62%);color:var(--primary);padding:0 4px}
html[data-theme="dark"] mark{background:linear-gradient(transparent 62%,rgba(255,209,102,.35) 62%);color:#FFE28A}
.lead{color:var(--muted);font-size:19px;max-width:560px}
.row{display:flex;flex-wrap:wrap;gap:12px;margin-top:24px}
.photo{position:relative;overflow:hidden;background:var(--primary);border-radius:44% 56% 40px 40px/36% 40px 40px 40px;aspect-ratio:1/1}
.photo svg,.photo img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-top:48px}
.stats div{border-radius:26px;padding:18px;text-align:center;font-weight:700;color:#221A45}
.stats b{display:block;font-size:34px;font-weight:800;line-height:1.25}
.stats div:nth-child(1){background:var(--sun)}
.stats div:nth-child(2){background:var(--coral)}
.stats div:nth-child(3){background:var(--sky)}
.stats div:nth-child(4){background:var(--mint)}
.title{text-align:center;max-width:680px;margin:0 auto 40px}
h2{font-size:clamp(28px,3.6vw,40px);line-height:1.4;font-weight:800;margin:10px 0 6px}
.white{background:var(--surface)}
.grid3{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:40px;align-items:center}
.card{border-radius:30px;padding:26px;background:var(--surface);border:3px solid var(--border)}
.checks{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:24px}
.checks div{background:var(--surface-alt);border-radius:22px;padding:14px 18px}
.checks b{display:block}
.checks span{font-size:14px;color:var(--muted)}
.quote{background:var(--deep);color:#fff;border-radius:40px 8px 40px 40px;padding:40px;font-size:26px;font-weight:700;line-height:1.8}
.quote small{display:block;font-size:15px;font-weight:500;color:var(--sun);margin-top:16px}
.room{padding:0;overflow:hidden}
.room .photo{border-radius:0;aspect-ratio:4/3}
.room h3{padding:14px 20px;text-align:center}
.program{display:flex;flex-direction:column;gap:14px;border:0;color:#221A45}
.program i{width:66px;height:66px;border-radius:22px;background:#fff;display:grid;place-items:center;font-style:normal;font-size:26px;font-weight:800;color:var(--deep)}
.program p{color:#4A426E;font-size:15.5px}
.program ul{margin:0;padding:0 20px 0 0;font-size:15px}
.program .btn{margin-top:auto}
.program:nth-child(6n+1){background:#FFE9B0}
.program:nth-child(6n+2){background:#D8F3FF}
.program:nth-child(6n+3){background:#FFE0EC}
.program:nth-child(6n+4){background:#D9FBE8}
.program:nth-child(6n+5){background:#EFE8FF}
.program:nth-child(6n+6){background:#FFE6DB}
html[data-theme="dark"] .program{color:#F4F1FF;border:2px solid var(--border)}
html[data-theme="dark"] .program p{color:#CEC5EB}
html[data-theme="dark"] .program i{background:rgba(255,255,255,.12);color:#FFE28A}
html[data-theme="dark"] .program:nth-child(6n+1){background:#2A223D}
html[data-theme="dark"] .program:nth-child(6n+2){background:#1C2B42}
html[data-theme="dark"] .program:nth-child(6n+3){background:#341F3A}
html[data-theme="dark"] .program:nth-child(6n+4){background:#173230}
html[data-theme="dark"] .program:nth-child(6n+5){background:#241D44}
html[data-theme="dark"] .program:nth-child(6n+6){background:#35222C}
.team{display:flex;flex-wrap:wrap;justify-content:center;gap:20px}
.member{width:300px;text-align:center}
.member p{color:var(--muted);font-size:15px}
.ava{width:96px;height:96px;margin:0 auto 12px;border-radius:50%;background:var(--sky);display:grid;place-items:center;font-size:40px;font-weight:800;color:#221A45;overflow:hidden}
.ava img{width:100%;height:100%;object-fit:cover}
.member:nth-child(5n+2) .ava{background:var(--pink)}
.member:nth-child(5n+3) .ava{background:var(--sun)}
.member:nth-child(5n+4) .ava{background:var(--mint)}
.member:nth-child(5n+5) .ava{background:var(--coral)}
.review{border-radius:30px 6px 30px 30px;color:var(--muted);display:flex;flex-direction:column;justify-content:space-between;margin:0}
.review .stars{color:#F59E0B;font-size:16px;letter-spacing:2px;margin-bottom:8px}
.review strong{display:block;color:var(--ink);margin-top:14px}
.review small{display:block;font-size:13px;color:var(--primary);font-weight:700}
.book{background:var(--primary);color:#fff;border-radius:44px;padding:40px;display:grid;grid-template-columns:.8fr 1.2fr;gap:36px;align-items:start}
.book-meta{margin-top:20px;display:grid;gap:10px;font-size:15.5px;color:#F3EEFF}
.book-badge{display:inline-flex;align-items:center;gap:8px;background:rgba(255,255,255,.14);border-radius:16px;padding:10px 14px;font-weight:700}
form{background:var(--surface);color:var(--ink);border-radius:30px;padding:26px;display:grid;grid-template-columns:1fr 1fr;gap:14px}
label{display:flex;flex-direction:column;gap:4px;font-weight:700;font-size:15px}
input,select,textarea{font:400 16px 'Baloo Bhaijaan 2',Tahoma,sans-serif;border:2px solid var(--border);border-radius:16px;padding:10px 14px;background:var(--surface-alt);color:var(--ink);outline:none;transition:border-color .15s}
input:focus,select:focus,textarea:focus{border-color:var(--primary)}
.full{grid-column:1/-1}
.form-alert{border-radius:16px;padding:12px 16px;font-weight:700;font-size:15px}
.form-alert.ok{background:#D9FBE8;color:#0F5132;border:2px solid #8BE8BD}
.form-alert.err{background:#FFE4E6;color:#9F1239;border:2px solid #FDA4AF}
.form-alert ul{margin:6px 0 0;padding:0 18px 0 0}
footer{background:var(--deep);color:#E6DEFF;padding:50px 0 26px;font-size:15px}
footer h3{color:var(--sun);margin-bottom:8px}
footer a{display:block;padding:2px 0;transition:color .15s}
footer a:hover{color:var(--sun)}
.foot-copy{margin-top:32px;padding-top:18px;border-top:1px solid rgba(255,255,255,.14);text-align:center;font-size:13.5px;color:#C4B5FD}
@media(max-width:1180px){
  nav{display:none;position:absolute;top:100%;inset-inline:0;background:var(--surface);flex-direction:column;padding:16px 24px;box-shadow:0 12px 20px #0003;border-bottom:2px solid var(--border)}
  nav.open{display:flex}
  #menu{display:inline-flex}
}
@media(max-width:860px){
  .hero,.grid2,.grid3,.book{grid-template-columns:1fr}
  .stats{grid-template-columns:1fr 1fr}
  section{padding:52px 0}
  .book{padding:22px}
  header .desk{display:none}
}
@media(max-width:560px){form,.checks{grid-template-columns:1fr}}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}.btn{transition:none}}
</style>
</head>
<body>
@php
    $centerName    = $centerSettings['center_name'] ?? 'مركز التخاطب';
    $centerSlogan  = $centerSettings['center_slogan'] ?? 'للتخاطب وتنمية المهارات';
    $centerPhone   = $centerSettings['phone'] ?? '01012345678';
    $centerWa      = preg_replace('/\D+/', '', $centerSettings['whatsapp'] ?? $centerPhone);
    $centerAddress = $centerSettings['address'] ?? 'القاهرة - مدينة نصر - شارع عباس العقاد';
    $licenseNumber = $centerSettings['license_number'] ?? 'MED-LIC-2026';

    $heroImg = $centerSettings['hero_image'] ?? '';
    $useCustomHero = is_string($heroImg) && trim($heroImg) !== '' && !str_contains($heroImg, 'images.unsplash.com');

    $galleryImgs = is_array($centerSettings['gallery_images'] ?? null) ? $centerSettings['gallery_images'] : [];
    $customRoomImg = function (int $idx) use ($galleryImgs) {
        $url = $galleryImgs[$idx] ?? '';
        return (is_string($url) && trim($url) !== '' && !str_contains($url, 'images.unsplash.com')) ? $url : null;
    };

    $servicesList = \App\Http\Controllers\SettingController::getDropdownList('services');
@endphp

<header><div class="wrap">
  <a class="logo" href="#home">
    <i>💬</i>
    <span>{{ $centerName }}<small>{{ $centerSlogan }}</small></span>
  </a>
  <nav id="nav">
    <a href="#about">عن المركز</a>
    <a href="#rooms">المرافق</a>
    <a href="#programs">البرامج</a>
    <a href="#team">الفريق</a>
    <a href="#reviews">آراء الأهالي</a>
    <a href="#book">حجز تقييم</a>
    <a href="{{ route('parent.bookings.track') }}">متابعة طلب الحجز</a>
    <a href="{{ route('parent.portal') }}">بوابة ولي الأمر</a>
    <a href="{{ route('dashboard') }}">دخول الإدارة</a>
  </nav>
  <button type="button" class="theme-pill" id="siteThemeBtn" aria-label="تبديل الوضع الليلي والنهاري" title="الوضع الليلي / النهاري">
    <span class="moon-ic" aria-hidden="true">🌙</span>
    <span class="sun-ic" aria-hidden="true">☀️</span>
  </button>
  <a class="btn sun desk" href="#book">احجز تقييم</a>
  <button type="button" class="btn line" id="menu" aria-expanded="false" aria-controls="nav">القائمة</button>
</div></header>

<main>
<section id="home"><div id="hero"></div><div class="wrap">
  <div class="hero">
    <div>
      <span class="tagline">تأهيل لغوي وحركي وسلوكي للأطفال</span>
      <h1>كل كلمة جديدة<br>بداية <mark>حكاية</mark> لطفلك</h1>
      <p class="lead">برامج فردية في التخاطب والتكامل الحسي وتعديل السلوك، مع متابعة بالفيديو من بوابة ولي الأمر.</p>
      <div class="row">
        <a class="btn" href="#book">احجز جلسة تقييم أولي</a>
        <a class="btn line" href="{{ route('parent.portal') }}">تابع فيديوهات طفلك</a>
      </div>
    </div>
    <div class="photo">
      <svg viewBox="0 0 400 400" role="img" aria-label="طفل يتكلم وحوله حروف">
        <circle cx="200" cy="230" r="140" fill="#7F5AF0"/>
        <path d="M110 400c0-72 38-108 90-108s90 36 90 108z" fill="#12C2A0"/>
        <circle cx="200" cy="215" r="88" fill="#FFCBA4"/>
        <path d="M112 208c-4-68 44-102 95-98 52 0 90 40 83 98-24-6-40-26-46-46-32 30-80 46-132 46z" fill="#3B2314"/>
        <circle cx="170" cy="222" r="9" fill="#221A45"/><circle cx="234" cy="222" r="9" fill="#221A45"/>
        <circle cx="146" cy="250" r="13" fill="#FF8F82"/><circle cx="256" cy="250" r="13" fill="#FF8F82"/>
        <path d="M172 250c6 36 50 36 56 0z" fill="#8F1F14"/>
        <circle cx="72" cy="112" r="44" fill="#FFD166"/><text x="72" y="128" text-anchor="middle" font-size="46" font-weight="800" fill="#2E1A73">أ</text>
        <circle cx="330" cy="118" r="40" fill="#FF8F82"/><text x="330" y="132" text-anchor="middle" font-size="42" font-weight="800" fill="#231455">ب</text>
        <rect x="312" y="286" width="60" height="60" rx="14" fill="#7CD4FF"/><text x="342" y="327" text-anchor="middle" font-size="38" font-weight="800" fill="#231455">ت</text>
        <rect x="34" y="280" width="52" height="52" rx="12" fill="#FF9BC4"/>
      </svg>
      @if($useCustomHero)
        <img src="{{ $heroImg }}" alt="{{ $centerName }}" onerror="this.remove()">
      @endif
    </div>
  </div>

  <div class="stats">
    <div><b>{{ $childrenCount > 0 ? '+' . $childrenCount : '+50' }}</b>طفل في برامجنا</div>
    <div><b>فردية</b>خطة لكل طفل</div>
    <div><b>{{ $specialistsCount > 0 ? $specialistsCount : 4 }}</b>أخصائيين</div>
    <div><b>{{ $avgRating }}</b>تقييم أولياء الأمور</div>
  </div>
</div></section>

<section id="about" class="white"><div class="wrap grid2">
  <div>
    <span class="tagline">عن المركز ورؤيتنا</span>
    <h2>علم حديث، أدوات مناسبة، واهتمام إنساني بكل طفل</h2>
    <p class="lead">في <strong>{{ $centerName }}</strong>، كل طفل عنده قدرات خاصة بتتطور مع التشخيص الصحيح والبيئة المشجعة.</p>
    <div class="checks">
      <div><b>تقييم شامل</b><span>مقاييس ذكاء ولغة وسلوك</span></div>
      <div><b>غرفة حسية</b><span>أدوات تكامل حسي وتفريغ حركي</span></div>
      <div><b>متابعة بالفيديو</b><span>تمارين منزلية لولي الأمر</span></div>
      <div><b>إشراف مخ وأعصاب</b><span>تنسيق طبي للحالات المحتاجة</span></div>
    </div>
  </div>
  <div class="quote">
    "هدفنا نشوف ابتسامة طفلك وهو بيتكلم بثقة ويتفاعل مع العالم حواليه"
    <small>رقم الترخيص: {{ $licenseNumber }}</small>
  </div>
</div></section>

<section id="rooms"><div id="gallery"></div><div class="wrap">
  <div class="title">
    <span class="tagline">جولة داخل المركز</span>
    <h2>غرف مجهزة للعب والتعلم</h2>
    <p style="color:var(--muted)">بيئة آمنة ومبهجة تشجع الطفل يستكشف ويتفاعل</p>
  </div>
  <div class="grid3">
    <div class="card room">
      <div class="photo" style="background:var(--coral)">
        <svg viewBox="0 0 400 300" aria-hidden="true">
          <path d="M60 60h180a24 24 0 0 1 24 24v60a24 24 0 0 1-24 24h-90l-50 40 8-40H60a24 24 0 0 1-24-24V84a24 24 0 0 1 24-24z" fill="#fff"/>
          <text x="150" y="134" text-anchor="middle" font-size="54" font-weight="800" fill="#2E1A73">أ ب ت</text>
          <circle cx="315" cy="200" r="55" fill="#FFD166"/>
        </svg>
        @if($r1 = $customRoomImg(0))
          <img src="{{ $r1 }}" alt="غرفة التخاطب" onerror="this.remove()">
        @endif
      </div>
      <h3>غرفة التخاطب</h3>
    </div>

    <div class="card room">
      <div class="photo" style="background:var(--sky)">
        <svg viewBox="0 0 400 300" aria-hidden="true">
          <path d="M130 0v180M270 0v180" stroke="#2E1A73" stroke-width="8"/>
          <rect x="105" y="172" width="190" height="28" rx="14" fill="#FF9BC4"/>
          <circle cx="70" cy="245" r="38" fill="#FFD166"/>
          <circle cx="330" cy="240" r="45" fill="#6C43E0"/>
        </svg>
        @if($r2 = $customRoomImg(1))
          <img src="{{ $r2 }}" alt="الغرفة الحسية" onerror="this.remove()">
        @endif
      </div>
      <h3>الغرفة الحسية</h3>
    </div>

    <div class="card room">
      <div class="photo" style="background:var(--mint)">
        <svg viewBox="0 0 400 300" aria-hidden="true">
          <rect x="70" y="160" width="90" height="90" rx="14" fill="#FFD166"/>
          <rect x="170" y="160" width="90" height="90" rx="14" fill="#FF8F82"/>
          <rect x="120" y="65" width="90" height="90" rx="14" fill="#6C43E0"/>
          <circle cx="315" cy="205" r="45" fill="#fff"/>
        </svg>
        @if($r3 = $customRoomImg(2))
          <img src="{{ $r3 }}" alt="غرفة المهارات" onerror="this.remove()">
        @endif
      </div>
      <h3>غرفة المهارات</h3>
    </div>
  </div>
</div></section>

<section id="programs" class="white"><div class="wrap">
  <div class="title">
    <span class="tagline">برامجنا التأهيلية</span>
    <h2>برنامج مناسب لكل حالة</h2>
  </div>
  <div class="grid3">
    @foreach($programs as $prog)
    <article class="card program">
      <i>{{ $prog['glyph'] ?? '★' }}</i>
      <h3>{{ $prog['title'] }}</h3>
      <p>{{ $prog['desc'] }}</p>
      <ul>
        @foreach($prog['features'] as $feat)
          <li>{{ $feat }}</li>
        @endforeach
      </ul>
      <a class="btn" href="#book" data-service="{{ $prog['service_key'] ?? $prog['title'] }}">احجز تقييم</a>
    </article>
    @endforeach
  </div>
</div></section>

<section id="team"><div id="specialists"></div><div class="wrap">
  <div class="title">
    <span class="tagline">فريقنا</span>
    <h2>أخصائيين بيحبوا شغلهم</h2>
  </div>
  <div class="team">
    @forelse($specialists as $sp)
      @php
        $exp = (int) ($sp->experience_years ?? 0);
        $expLabel = $exp === 1 ? 'خبرة سنة' : ($exp === 2 ? 'خبرة سنتين' : ($exp >= 3 && $exp <= 10 ? "خبرة {$exp} سنوات" : ($exp > 10 ? "خبرة {$exp} سنة" : 'فريق التأهيل المعتمد')));
        $firstChar = mb_substr(trim((string) $sp->name), 0, 1, 'UTF-8') ?: 'أ';
      @endphp
      <div class="card member">
        <div class="ava">{{ $firstChar }}</div>
        <h3>{{ $sp->name }}</h3>
        <p>{{ $sp->specialization ?: ($sp->job_title ?: 'أخصائي تأهيل وتخاطب') }}</p>
        <p>{{ $expLabel }}</p>
      </div>
    @empty
      <div class="card member" style="width:100%;max-width:460px">
        <div class="ava">★</div>
        <h3>فريقنا الطبي والتأهيلي</h3>
        <p>نخبة من أخصائيي التخاطب والتكامل الحسي وتنمية المهارات</p>
      </div>
    @endforelse
  </div>
</div></section>

<section id="reviews" class="white"><div id="testimonials"></div><div class="wrap">
  <div class="title">
    <span class="tagline">آراء الأهالي</span>
    <h2>تجارب أولياء الأمور</h2>
  </div>
  <div class="grid3">
    @foreach($testimonials->take(3) as $tst)
      <blockquote class="card review">
        <div>
          <div class="stars" aria-label="تقييم {{ $tst->rating ?? 5 }} من 5">
            @for($i = 1; $i <= ($tst->rating ?? 5); $i++)★@endfor
          </div>
          <p>"{{ $tst->feedback }}"</p>
        </div>
        <div>
          <strong>{{ $tst->parent_name }}</strong>
          @if(!empty($tst->child_condition))
            <small>{{ $tst->child_condition }}</small>
          @endif
        </div>
      </blockquote>
    @endforeach
  </div>
</div></section>

<section id="book"><div id="booking"></div><div class="wrap"><div class="book">
  <div>
    <h2>احجز جلسة تقييم أولي</h2>
    <p style="margin-top:10px;color:#F3EEFF">املا البيانات وفريق الاستقبال هيكلمك لتحديد الموعد المناسب لطفلك.</p>
    <div class="book-meta">
      <div class="book-badge">🗓️ السبت - الخميس | من 9 صباحاً إلى 9 مساءً</div>
      <div class="book-badge">📞 <span dir="ltr">{{ $centerPhone }}</span></div>
      <div class="book-badge">📍 {{ $centerAddress }}</div>
    </div>
  </div>

  <form id="bookingForm" action="{{ route('website.book') }}" method="POST">
    @csrf

    @if(session('booking_success'))
      <div class="full form-alert ok" role="status">{{ session('booking_success') }}</div>
    @endif

    @if($errors->any())
      <div class="full form-alert err" role="alert">
        يرجى مراجعة البيانات المدخلة:
        <ul>
          @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <label>اسم ولي الأمر *
      <input name="parent_name" value="{{ old('parent_name') }}" required autocomplete="name" placeholder="مثال: أ. محمد عبد الله">
    </label>

    <label>الهاتف / واتساب *
      <input name="phone" type="tel" value="{{ old('phone') }}" required placeholder="01XXXXXXXXX" autocomplete="tel" dir="ltr">
    </label>

    <label>اسم الطفل *
      <input name="child_name" value="{{ old('child_name') }}" required placeholder="مثال: يوسف">
    </label>

    <label>عمر الطفل *
      <input name="child_age" value="{{ old('child_age') }}" required placeholder="مثال: 4 سنوات">
    </label>

    <label class="full">الخدمة المطلوبة *
      <select name="service" id="service" required>
        @foreach($servicesList as $srv)
          <option value="{{ $srv }}" @selected(old('service') === $srv)>{{ $srv }}</option>
        @endforeach
      </select>
    </label>

    <label class="full">ملاحظات (اختياري)
      <textarea name="notes" rows="3" placeholder="اكتب ما تلاحظه على طفلك أو أي تشخيصات سابقة...">{{ old('notes') }}</textarea>
    </label>

    <button type="submit" class="btn full">إرسال طلب الحجز</button>
  </form>
</div></div></section>
</main>

<footer><div class="wrap">
  <div class="grid3" style="align-items:start">
    <div>
      <h3>{{ $centerName }}</h3>
      <p>رعاية وتأهيل الأطفال: النطق والكلام، التكامل الحسي، وتعديل السلوك بخطط فردية معتمدة.</p>
    </div>
    <div>
      <h3>روابط سريعة</h3>
      <a href="#programs">البرامج</a>
      <a href="#book">حجز استشارة</a>
      <a href="{{ route('parent.bookings.track') }}">متابعة طلب الحجز</a>
      <a href="{{ route('parent.portal') }}">بوابة أولياء الأمور</a>
      <a href="{{ route('dashboard') }}">دخول لوحة التحكم</a>
    </div>
    <div>
      <h3>تواصل معنا</h3>
      <a href="tel:{{ $centerPhone }}" dir="ltr" style="width:fit-content">{{ $centerPhone }}</a>
      @if($centerWa)
        <a href="https://wa.me/2{{ $centerWa }}" target="_blank" rel="noopener">واتساب المركز</a>
      @endif
      <p>{{ $centerAddress }}</p>
    </div>
  </div>
  <div class="foot-copy">
    جميع الحقوق محفوظة © {{ date('Y') }} {{ $centerName }}
  </div>
</div></footer>

<script>
const nav = document.getElementById('nav');
const menu = document.getElementById('menu');
function setMenu(open) {
  nav.classList.toggle('open', open);
  menu.setAttribute('aria-expanded', String(open));
}
menu.addEventListener('click', () => setMenu(!nav.classList.contains('open')));
nav.addEventListener('click', () => setMenu(false));

const siteThemeBtn = document.getElementById('siteThemeBtn');
if (siteThemeBtn) {
  siteThemeBtn.addEventListener('click', () => {
    const cur = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    const next = cur === 'dark' ? 'light' : 'dark';
    const apply = () => {
      document.documentElement.setAttribute('data-theme', next);
      try {
        localStorage.setItem('tk_theme_mode', next);
        localStorage.setItem('tk_theme_ts', String(Math.floor(Date.now() / 1000)));
      } catch (e) {}
    };
    const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!reduced && typeof document.startViewTransition === 'function') {
      const r = siteThemeBtn.getBoundingClientRect();
      const x = r.left + r.width / 2;
      const y = r.top + r.height / 2;
      const endRadius = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
      const t = document.startViewTransition(apply);
      t.ready.then(() => {
        document.documentElement.animate(
          { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${endRadius}px at ${x}px ${y}px)`] },
          { duration: 520, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', pseudoElement: '::view-transition-new(root)' }
        );
      }).catch(() => {});
    } else {
      document.documentElement.classList.add('tk-theme-transitioning');
      apply();
      setTimeout(() => document.documentElement.classList.remove('tk-theme-transitioning'), 460);
    }
  });
}

const serviceSelect = document.getElementById('service');
document.querySelectorAll('[data-service]').forEach(a => {
  a.addEventListener('click', () => {
    const wanted = (a.dataset.service || '').trim();
    if (!serviceSelect || !wanted) return;
    const opts = Array.from(serviceSelect.options);
    const exact = opts.find(o => o.value.trim() === wanted || o.text.trim() === wanted);
    const partial = exact || opts.find(o => o.value.includes(wanted) || wanted.includes(o.value));
    if (partial) {
      serviceSelect.value = partial.value;
    }
  });
});

@if($errors->any() || session('booking_success'))
  document.getElementById('book')?.scrollIntoView({ behavior: 'smooth' });
@endif
</script>
</body>
</html>
