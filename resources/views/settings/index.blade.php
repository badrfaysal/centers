@extends('layouts.app')

@section('title', 'إعدادات وهوية المركز')

@push('styles')
<style>
    .st-tabs { display: flex; flex-wrap: wrap; gap: 8px; }
    .st-tab {
        border: 0;
        border-radius: 99px;
        min-height: 42px;
        padding: 0 18px;
        background: var(--tk-card);
        color: var(--tk-primary-ink);
        font-weight: 700;
        font-size: 14px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        border: 2px solid var(--tk-primary-border);
        transition: all 0.18s ease;
    }
    .st-tab:hover { background: var(--tk-primary-soft); }
    .st-tab.on { background: var(--tk-primary); color: #FFFFFF; border-color: var(--tk-primary); }

    .st-preset {
        border-radius: 20px;
        padding: 14px;
        border: 2px solid var(--tk-primary-border);
        background: var(--tk-card);
        text-align: right;
        cursor: pointer;
        transition: transform 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease;
    }
    .st-preset:hover { transform: translateY(-2px); border-color: var(--tk-primary); }
    .st-preset.active { border-color: var(--tk-primary); box-shadow: 0 0 0 3px color-mix(in srgb, var(--tk-primary) 22%, transparent); }

    .st-mode-card {
        border-radius: 22px;
        padding: 16px;
        border: 2px solid var(--tk-primary-border);
        background: var(--tk-card);
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 14px;
        text-align: right;
        transition: transform 0.16s ease, border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .st-mode-card:hover { transform: translateY(-2px); }
    .st-mode-card.active {
        border-color: var(--tk-primary);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--tk-primary) 22%, transparent);
    }

    .st-icon-btn {
        width: 48px;
        height: 48px;
        border-radius: 16px;
        border: 2px solid var(--tk-primary-border);
        background: var(--tk-card);
        color: var(--tk-primary-ink);
        display: grid;
        place-items: center;
        font-size: 18px;
        cursor: pointer;
        transition: all 0.16s ease;
    }
    .st-icon-btn:hover { transform: translateY(-2px); background: var(--tk-primary-soft); }
    .st-icon-btn.active { background: var(--tk-primary); color: #FFFFFF; border-color: var(--tk-primary); }

    .st-color-box {
        border-radius: 20px;
        padding: 14px;
        border: 2px solid var(--tk-primary-border);
        background: var(--tk-card-alt);
    }
    html[data-theme="dark"] .st-color-box {
        background: #231D42;
        border-color: #362D60;
    }
</style>
@endpush

@section('content')
<div class="space-y-6" x-data="{
    tab: localStorage.getItem('settingsTab') || 'branding',
    centerName: @js($settings['center_name'] ?? 'مركز التخاطب'),
    centerSlogan: @js($settings['center_slogan'] ?? 'للتخاطب وتنمية المهارات'),
    primaryColor: @js($settings['primary_color'] ?? '#6C43E0'),
    secondaryColor: @js($settings['secondary_color'] ?? '#2E1A73'),
    accentColor: @js($settings['accent_color'] ?? '#FFD166'),
    themeMode: (document.documentElement.getAttribute('data-theme') || @js($settings['theme_mode'] ?? 'light')),
    logoIcon: @js($settings['logo_icon'] ?? 'fa-hands-holding-child'),
    currency: @js($settings['currency'] ?? 'ج.م'),
    defaultMin: @js($settings['default_session_min'] ?? '45'),
    heroPreview: @js($settings['hero_image'] ?? ''),
    icons: [
        { val: 'fa-hands-holding-child', label: 'رعاية الأطفال' },
        { val: 'fa-brain', label: 'عقل وتأهيل' },
        { val: 'fa-child-reaching', label: 'طفل مبتهج' },
        { val: 'fa-heart-pulse', label: 'نبض ورعاية' },
        { val: 'fa-comments', label: 'تخاطب ونطق' },
        { val: 'fa-puzzle-piece', label: 'مهارات وذكاء' },
        { val: 'fa-star', label: 'نجمة الأمل' },
        { val: 'fa-graduation-cap', label: 'تعلم وتطور' }
    ],
    presets: [
        { name: 'البنفسجي المرح', sub: 'الثيم الافتراضي الجديد', p: '#6C43E0', s: '#2E1A73', a: '#FFD166' },
        { name: 'التيل الطبي', sub: 'تأهيل ونطق هادئ', p: '#0D9488', s: '#134E4A', a: '#F59E0B' },
        { name: 'الأزرق الملكي', sub: 'عيادات ومراكز كبرى', p: '#2563EB', s: '#1E3A8A', a: '#FFD166' },
        { name: 'الزمردي الصحي', sub: 'تنمية مهارات وحيوية', p: '#059669', s: '#064E3B', a: '#FBBF24' },
        { name: 'الوردي الدافئ', sub: 'طفولة وإبداع', p: '#DB2777', s: '#500724', a: '#FDE047' },
        { name: 'المرجاني المشرق', sub: 'طاقة وبهجة', p: '#EA580C', s: '#431407', a: '#FACC15' }
    ],
    init() {
        this.$watch('tab', val => localStorage.setItem('settingsTab', val));
        this.$watch('primaryColor', () => this.applyLive());
        this.$watch('secondaryColor', () => this.applyLive());
        this.$watch('accentColor', () => this.applyLive());
        window.addEventListener('tk-theme-changed', (e) => {
            if (e.detail && e.detail.mode) this.themeMode = e.detail.mode;
        });
    },
    applyLive() {
        if (typeof window.tkApplyLivePalette === 'function') {
            window.tkApplyLivePalette(this.primaryColor, this.secondaryColor, this.accentColor);
        }
    },
    setPalette(p, s, a) {
        this.primaryColor = p;
        this.secondaryColor = s;
        this.accentColor = a;
        this.applyLive();
    },
    chooseMode(mode, ev) {
        this.themeMode = mode;
        if (typeof window.tkToggleTheme === 'function') {
            window.tkToggleTheme(mode, ev ? ev.currentTarget : null, false);
        }
    },
    handleHero(event) {
        const file = event.target.files[0];
        if (file) {
            this.heroPreview = URL.createObjectURL(file);
        }
    }
}">

    <!-- ترويسة الصفحة -->
    <div class="tk-head">
        <div>
            <h1>إعدادات وهوية المركز</h1>
            <p>تحكم كامل في الألوان، الوضع الليلي، اسم المركز، الصور، القوائم، وأسعار الجلسات — تُطبق فوراً على كل النظام والموقع العام</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if(session('success'))
            <span class="tk-tag ok px-4 py-2 text-sm">
                <i class="fa-solid fa-circle-check"></i>
                <span>{{ session('success') }}</span>
            </span>
            @endif
            <a href="{{ route('website') }}" target="_blank" class="tk-btn sun sm">
                <i class="fa-solid fa-globe"></i>
                <span>معاينة الموقع العام</span>
            </a>
        </div>
    </div>

    @if($errors->any())
    <div class="tk-card border-2 border-rose-300" style="background: #FFF1F2;">
        <div class="font-extrabold text-rose-800 text-sm flex items-center gap-2">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span>يرجى مراجعة الحقول التالية قبل الحفظ:</span>
        </div>
        <ul class="list-disc pr-5 text-xs font-bold text-rose-700 space-y-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- شريط تبويبات الإعدادات -->
    <div class="st-tabs" role="tablist">
        <button type="button" @click="tab = 'branding'" :class="{ 'on': tab === 'branding' }" class="st-tab">
            <i class="fa-solid fa-palette"></i>
            <span>الهوية والمظهر</span>
        </button>
        <button type="button" @click="tab = 'photos'" :class="{ 'on': tab === 'photos' }" class="st-tab">
            <i class="fa-solid fa-camera"></i>
            <span>الصور والمرافق</span>
        </button>
        <button type="button" @click="tab = 'general'" :class="{ 'on': tab === 'general' }" class="st-tab">
            <i class="fa-solid fa-building-columns"></i>
            <span>بيانات التواصل</span>
        </button>
        <button type="button" @click="tab = 'whatsapp'" :class="{ 'on': tab === 'whatsapp' }" class="st-tab">
            <i class="fa-brands fa-whatsapp"></i>
            <span>رسائل واتساب</span>
        </button>
        <button type="button" @click="tab = 'pricing'" :class="{ 'on': tab === 'pricing' }" class="st-tab">
            <i class="fa-solid fa-money-bill-wave"></i>
            <span>تسعير الجلسات</span>
        </button>
        <button type="button" @click="tab = 'dropdowns'" :class="{ 'on': tab === 'dropdowns' }" class="st-tab">
            <i class="fa-solid fa-list-ul"></i>
            <span>القوائم المنسدلة</span>
        </button>
        <button type="button" @click="tab = 'ai'" :class="{ 'on': tab === 'ai' }" class="st-tab">
            <i class="fa-solid fa-wand-magic-sparkles"></i>
            <span>الذكاء الاصطناعي (Gemini)</span>
        </button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

        <!-- العمود الرئيسي (2 أعمدة) -->
        <div class="lg:col-span-2 space-y-6">

            <!-- نموذج حفظ الإعدادات الرئيسي -->
            <form id="main-settings-form" action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6" x-show="tab !== 'pricing' && tab !== 'ai'">
                @csrf
                <input type="hidden" name="theme_mode" :value="themeMode">
                <input type="hidden" name="logo_icon" :value="logoIcon">

                <!-- ==================== تبويب 1: الهوية والمظهر والوضع الليلي ==================== -->
                <div x-show="tab === 'branding'" class="space-y-6">

                    <!-- 1. وضع المظهر (نهاري / ليلي مع انيميشن سلس) -->
                    <div class="tk-card">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-lg">وضع المظهر (الوضع النهاري / الليلي)</h3>
                                <p class="text-xs opacity-75">اختيار الوضع الليلي يحوّل جميع صفحات النظام والموقع العام بحركة انتقالية سلسة</p>
                            </div>
                            <span class="tk-tag" x-text="themeMode === 'dark' ? '🌙 الوضع الليلي مفعّل' : '☀️ الوضع النهاري مفعّل'"></span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <button type="button" @click="chooseMode('light', $event)" :class="{ 'active': themeMode === 'light' }" class="st-mode-card">
                                <div class="w-14 h-14 rounded-2xl shrink-0 grid place-items-center text-2xl" style="background: #FFF0C9; color: #B45309;">
                                    <i class="fa-solid fa-sun"></i>
                                </div>
                                <div class="min-w-0">
                                    <div class="font-extrabold text-base">الوضع النهاري</div>
                                    <p class="text-xs opacity-75">خلفية كريمية دافئة مريحة للعين في الإضاءة النهارية</p>
                                </div>
                            </button>

                            <button type="button" @click="chooseMode('dark', $event)" :class="{ 'active': themeMode === 'dark' }" class="st-mode-card">
                                <div class="w-14 h-14 rounded-2xl shrink-0 grid place-items-center text-2xl" style="background: #241C47; color: #FFD166;">
                                    <i class="fa-solid fa-moon"></i>
                                </div>
                                <div class="min-w-0">
                                    <div class="font-extrabold text-base">الوضع الليلي (Dark Mode)</div>
                                    <p class="text-xs opacity-75">ألوان ليلية هادئة ومتناسقة في كل الصفحات والجداول والتقارير</p>
                                </div>
                            </button>
                        </div>
                    </div>

                    <!-- 1.5 معاينة أصوات الدايناميك آيلاند -->
                    <div class="tk-card">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-lg">معاينة أصوات الإشعارات والدايناميك آيلاند</h3>
                                <p class="text-xs opacity-75">كل نوع إشعار له نغمة مميزة ولطيفة تُعزف مرة واحدة فقط بدون تكرار مزعج</p>
                            </div>
                            <button type="button" onclick="window.TkSoundEngine && window.TkSoundEngine.toggleMute()" class="tk-btn soft sm">
                                <i class="fa-solid fa-volume-high"></i>
                                <span>كتم / تفعيل الصوت</span>
                            </button>
                        </div>
                        <div class="flex flex-wrap gap-2.5">
                            <button type="button" onclick="window.TkSoundEngine && window.TkSoundEngine.play('apology', true); window.tkIslandToast && window.tkIslandToast('coral', 'اعتذار عاجل عن جلسة', 'نغمة تنبيه هادئة وواضحة للاعتذارات');" class="tk-btn red sm">
                                <i class="fa-solid fa-hand-paper"></i>
                                <span>صوت الاعتذار</span>
                            </button>
                            <button type="button" onclick="window.TkSoundEngine && window.TkSoundEngine.play('ready', true); window.tkIslandToast && window.tkIslandToast('mint', 'الأخصائي جاهز الآن!', 'نغمة صافية لجاهزية القاعة للطفل القادم');" class="tk-btn green sm">
                                <i class="fa-solid fa-bell-concierge"></i>
                                <span>صوت الجاهزية</span>
                            </button>
                            <button type="button" onclick="window.TkSoundEngine && window.TkSoundEngine.play('booking', true); window.tkIslandToast && window.tkIslandToast('purple', 'طلب حجز تقييم جديد', 'نغمة ترحيبية مبهجة للحجوزات الجديدة');" class="tk-btn sm">
                                <i class="fa-solid fa-calendar-plus"></i>
                                <span>صوت حجز جديد</span>
                            </button>
                            <button type="button" onclick="window.TkSoundEngine && window.TkSoundEngine.play('message', true); window.tkIslandToast && window.tkIslandToast('sky', 'رسالة أو واجب جديد', 'نغمة خفيفة للملاحظات والتدريبات');" class="tk-btn soft sm">
                                <i class="fa-solid fa-comment-dots"></i>
                                <span>صوت رسالة / واجب</span>
                            </button>
                        </div>
                    </div>

                    <!-- 2. باليتات ألوان جاهزة متناسقة -->
                    <div class="tk-card">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-lg">باليتات ألوان الهوية الجاهزة</h3>
                                <p class="text-xs opacity-75">اضغط على أي باليتة وشاهد النظام بالكامل يتلون مباشرة قبل الحفظ</p>
                            </div>
                            <button type="button" @click="setPalette('#6C43E0', '#2E1A73', '#FFD166')" class="tk-btn soft sm">
                                <i class="fa-solid fa-rotate-left"></i>
                                <span>استعادة الافتراضي</span>
                            </button>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            <template x-for="pr in presets" :key="pr.name">
                                <button type="button"
                                        @click="setPalette(pr.p, pr.s, pr.a)"
                                        :class="{ 'active': primaryColor.toLowerCase() === pr.p.toLowerCase() && secondaryColor.toLowerCase() === pr.s.toLowerCase() }"
                                        class="st-preset">
                                    <div class="flex items-center gap-1.5 mb-2.5">
                                        <span class="w-6 h-6 rounded-full shadow-xs border-2 border-white/60" :style="'background:' + pr.p"></span>
                                        <span class="w-5 h-5 rounded-full shadow-xs border-2 border-white/60" :style="'background:' + pr.s"></span>
                                        <span class="w-4 h-4 rounded-full shadow-xs border-2 border-white/60" :style="'background:' + pr.a"></span>
                                    </div>
                                    <div class="font-extrabold text-sm" x-text="pr.name"></div>
                                    <div class="text-[11px] opacity-70" x-text="pr.sub"></div>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- 3. تخصيص الألوان الدقيقة (3 Color Pickers) -->
                    <div class="tk-card">
                        <div>
                            <h3 class="text-lg">تخصيص ألوان الهوية بدقة</h3>
                            <p class="text-xs opacity-75">تُطبق هذه الألوان على السايد بار، شريط التابات، الأزرار، التقارير، والموقع العام</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="st-color-box space-y-2.5">
                                <label class="block font-extrabold text-xs">اللون الرئيسي (Primary) *</label>
                                <p class="text-[11px] opacity-70">الأزرار، الترويسات، التاب النشط</p>
                                <div class="flex items-center gap-2.5">
                                    <input type="color" x-model="primaryColor" class="w-11 h-11 rounded-xl cursor-pointer border-2 border-white shadow-sm shrink-0 bg-transparent">
                                    <input type="text" x-model="primaryColor" name="primary_color" required pattern="^#[a-fA-F0-9]{6}$" class="tk-field w-full font-mono text-xs uppercase" dir="ltr">
                                </div>
                            </div>

                            <div class="st-color-box space-y-2.5">
                                <label class="block font-extrabold text-xs">لون القائمة الجانبية (Sidebar) *</label>
                                <p class="text-[11px] opacity-70">السايد بار، الفوتر، التبويبات</p>
                                <div class="flex items-center gap-2.5">
                                    <input type="color" x-model="secondaryColor" class="w-11 h-11 rounded-xl cursor-pointer border-2 border-white shadow-sm shrink-0 bg-transparent">
                                    <input type="text" x-model="secondaryColor" name="secondary_color" required pattern="^#[a-fA-F0-9]{6}$" class="tk-field w-full font-mono text-xs uppercase" dir="ltr">
                                </div>
                            </div>

                            <div class="st-color-box space-y-2.5">
                                <label class="block font-extrabold text-xs">اللون المميز (Accent)</label>
                                <p class="text-[11px] opacity-70">أزرار الحجز، الشعار، الشارات</p>
                                <div class="flex items-center gap-2.5">
                                    <input type="color" x-model="accentColor" class="w-11 h-11 rounded-xl cursor-pointer border-2 border-white shadow-sm shrink-0 bg-transparent">
                                    <input type="text" x-model="accentColor" name="accent_color" pattern="^#[a-fA-F0-9]{6}$" class="tk-field w-full font-mono text-xs uppercase" dir="ltr">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 4. اسم المركز والشعار والأيقونة -->
                    <div class="tk-card">
                        <h3 class="text-lg">بيانات الهوية والشعار</h3>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="sm:col-span-2">
                                <label class="block font-extrabold text-xs mb-1.5">اسم المركز الرسمي *</label>
                                <input type="text" x-model="centerName" name="center_name" required placeholder="مثال: مركز الأمل للتخاطب والتأهيل" class="tk-field w-full">
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block font-extrabold text-xs mb-1.5">الوصف / السلوجان المختصر</label>
                                <input type="text" x-model="centerSlogan" name="center_slogan" placeholder="مثال: للتخاطب وتنمية المهارات والتأهيل الشامل" class="tk-field w-full">
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block font-extrabold text-xs mb-2">أيقونة شعار المركز في القائمة الجانبية</label>
                                <div class="flex flex-wrap gap-2.5">
                                    <template x-for="ic in icons" :key="ic.val">
                                        <button type="button"
                                                @click="logoIcon = ic.val"
                                                :class="{ 'active': logoIcon === ic.val }"
                                                :title="ic.label"
                                                class="st-icon-btn">
                                            <i class="fa-solid" :class="ic.val"></i>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <div>
                                <label class="block font-extrabold text-xs mb-1.5">العملة الافتراضية للفواتير والتقارير *</label>
                                <input type="text" x-model="currency" name="currency" required placeholder="ج.م أو ر.س" class="tk-field w-full">
                            </div>

                            <div>
                                <label class="block font-extrabold text-xs mb-1.5">رقم الترخيص (يظهر بالموقع العام)</label>
                                <input type="text" name="license_number" value="{{ $settings['license_number'] ?? 'MED-LIC-2026' }}" placeholder="MED-LIC-2026" class="tk-field w-full font-mono" dir="ltr">
                            </div>
                        </div>
                    </div>

                </div>

                <!-- ==================== تبويب 2: صور ومرافق المركز ==================== -->
                <div x-show="tab === 'photos'" x-cloak class="space-y-6">
                    <div class="tk-card">
                        <div>
                            <h3 class="text-lg">صورة الواجهة الرئيسية للموقع العام</h3>
                            <p class="text-xs opacity-75">تظهر في واجهة الموقع العام إذا قمت برفع صورة مخصصة لمركزك (أو يظهر الرسم التوضيحي الافتراضي)</p>
                        </div>

                        <div class="flex flex-col sm:flex-row items-center gap-5 p-4 rounded-2xl border-2 border-dashed" style="border-color: var(--tk-primary-border);">
                            <div class="relative w-full sm:w-56 h-36 rounded-2xl overflow-hidden flex items-center justify-center shrink-0" style="background: var(--tk-primary-soft);">
                                <template x-if="heroPreview">
                                    <img :src="heroPreview" alt="Hero Preview" class="w-full h-full object-cover">
                                </template>
                                <template x-if="!heroPreview">
                                    <div class="text-center opacity-60 p-3">
                                        <i class="fa-solid fa-image text-3xl mb-1"></i>
                                        <p class="text-xs font-bold">لا توجد صورة محددة</p>
                                    </div>
                                </template>
                            </div>

                            <div class="space-y-3 flex-1 w-full text-xs">
                                <label class="tk-btn soft sm cursor-pointer">
                                    <i class="fa-solid fa-cloud-arrow-up"></i>
                                    <span>اختر صورة رئيسية من الجهاز</span>
                                    <input type="file" name="hero_image" accept="image/*" @change="handleHero" class="hidden">
                                </label>

                                <div>
                                    <label class="block font-extrabold text-[11px] mb-1">أو رابط صورة مباشر (URL):</label>
                                    <input type="text" name="hero_image_url" x-model="heroPreview" placeholder="https://..." class="tk-field w-full font-mono text-xs" dir="ltr">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tk-card">
                        <div>
                            <h3 class="text-lg">معرض صور قاعات ومرافق المركز</h3>
                            <p class="text-xs opacity-75">ارفع صوراً لغرف التخاطب، الغرفة الحسية، وقاعات المهارات</p>
                        </div>

                        @if(!empty($settings['gallery_images']))
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            @foreach($settings['gallery_images'] as $gImg)
                            <div class="relative h-28 rounded-2xl overflow-hidden border-2" style="border-color: var(--tk-primary-border);">
                                <img src="{{ $gImg }}" alt="مرفق المركز" class="w-full h-full object-cover">
                            </div>
                            @endforeach
                        </div>
                        @endif

                        <div>
                            <label class="block font-extrabold text-xs mb-1.5">إضافة صور جديدة للمعرض:</label>
                            <input type="file" name="gallery_photos[]" multiple accept="image/*" class="tk-field w-full text-xs">
                        </div>
                    </div>
                </div>

                <!-- ==================== تبويب 3: بيانات التواصل ==================== -->
                <div x-show="tab === 'general'" x-cloak class="tk-card">
                    <h3 class="text-lg">بيانات التواصل والعنوان</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-extrabold text-xs mb-1.5">رقم هاتف المركز الرئيسي</label>
                            <input type="text" name="phone" value="{{ $settings['phone'] ?? '' }}" placeholder="01012345678" class="tk-field w-full font-mono" dir="ltr">
                        </div>

                        <div>
                            <label class="block font-extrabold text-xs mb-1.5">رقم الواتساب الرسمي</label>
                            <input type="text" name="whatsapp" value="{{ $settings['whatsapp'] ?? '' }}" placeholder="01012345678" class="tk-field w-full font-mono" dir="ltr">
                        </div>

                        <div>
                            <label class="block font-extrabold text-xs mb-1.5">البريد الإلكتروني</label>
                            <input type="email" name="email" value="{{ $settings['email'] ?? '' }}" placeholder="info@center.com" class="tk-field w-full" dir="ltr">
                        </div>

                        <div>
                            <label class="block font-extrabold text-xs mb-1.5">مدة الجلسة الافتراضية (بالدقائق) *</label>
                            <input type="number" name="default_session_min" x-model="defaultMin" required class="tk-field w-full">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block font-extrabold text-xs mb-1.5">عنوان المركز / المقر</label>
                            <input type="text" name="address" value="{{ $settings['address'] ?? '' }}" placeholder="مثال: القاهرة - مدينة نصر - شارع عباس العقاد" class="tk-field w-full">
                        </div>
                    </div>
                </div>

                <!-- ==================== تبويب 4: رسائل واتساب ==================== -->
                <div x-show="tab === 'whatsapp'" x-cloak class="tk-card">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="text-lg">إعدادات رسائل تذكير الواتساب التلقائية</h3>
                            <p class="text-xs opacity-75">تُستخدم لتجهيز رسائل التذكير لأولياء الأمور قبل موعد الجلسة</p>
                        </div>
                        <label class="tk-tag ok cursor-pointer px-4 py-2">
                            <input type="checkbox" name="whatsapp_auto_send" value="1" {{ !empty($settings['whatsapp_auto_send']) ? 'checked' : '' }} class="w-4 h-4 rounded accent-emerald-600">
                            <span>تفعيل الإرسال التلقائي</span>
                        </label>
                    </div>

                    <div>
                        <label class="block font-extrabold text-xs mb-1.5">قالب رسالة التذكير:</label>
                        <textarea name="whatsapp_template" rows="5" class="tk-field w-full leading-relaxed">{{ $settings['whatsapp_template'] ?? '' }}</textarea>
                    </div>

                    <div class="tk-bubble text-xs font-bold space-y-1">
                        <div><i class="fa-solid fa-code ml-1"></i> المتغيرات المتاحة:</div>
                        <div class="opacity-85"><code>{ولي_الأمر}</code> • <code>{الطفل}</code> • <code>{الموعد}</code> • <code>{الأخصائي}</code> • <code>{الغرفة}</code> • <code>{اسم_المركز}</code></div>
                    </div>
                </div>

                <!-- ==================== تبويب 5: القوائم المنسدلة ==================== -->
                <div x-show="tab === 'dropdowns'" x-cloak class="tk-card">
                    <div>
                        <h3 class="text-lg">إدارة القوائم المنسدلة في النظام</h3>
                        <p class="text-xs opacity-75">أدخل كل خيار في سطر جديد — تنعكس التغييرات فوراً على كل شاشات النظام والموقع العام</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-extrabold text-xs mb-1.5">التخصصات (Specializations)</label>
                            <textarea name="dropdown_specializations" rows="5" class="tk-field w-full text-xs" dir="auto">{{ implode("\n", \App\Http\Controllers\SettingController::getDropdownList('specializations')) }}</textarea>
                        </div>
                        <div>
                            <label class="block font-extrabold text-xs mb-1.5">القاعات والغرف (Rooms)</label>
                            <textarea name="dropdown_rooms" rows="5" class="tk-field w-full text-xs" dir="auto">{{ implode("\n", \App\Http\Controllers\SettingController::getDropdownList('rooms')) }}</textarea>
                        </div>
                        <div>
                            <label class="block font-extrabold text-xs mb-1.5">أنواع الجلسات (Session Types)</label>
                            <textarea name="dropdown_session_types" rows="5" class="tk-field w-full text-xs" dir="auto">{{ implode("\n", \App\Http\Controllers\SettingController::getDropdownList('session_types')) }}</textarea>
                        </div>
                        <div>
                            <label class="block font-extrabold text-xs mb-1.5">الخدمات في الموقع العام (Website Services)</label>
                            <textarea name="dropdown_services" rows="5" class="tk-field w-full text-xs" dir="auto">{{ implode("\n", \App\Http\Controllers\SettingController::getDropdownList('services')) }}</textarea>
                        </div>
                        <div>
                            <label class="block font-extrabold text-xs mb-1.5">تصنيفات المصروفات (Expense Categories)</label>
                            <textarea name="dropdown_expense_categories" rows="5" class="tk-field w-full text-xs" dir="auto">{{ implode("\n", \App\Http\Controllers\SettingController::getDropdownList('expense_categories')) }}</textarea>
                        </div>
                        <div>
                            <label class="block font-extrabold text-xs mb-1.5">تصنيفات حالات الأطفال (Diagnoses)</label>
                            <textarea name="dropdown_diagnoses" rows="5" class="tk-field w-full text-xs" dir="auto">{{ implode("\n", \App\Http\Controllers\SettingController::getDropdownList('diagnoses')) }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- زر الحفظ النهائي للإعدادات -->
                <div class="flex justify-end">
                    <button type="submit" class="tk-btn shadow-lg px-7" :style="'background:' + primaryColor">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>حفظ وتطبيق الهوية والإعدادات على كامل النظام</span>
                    </button>
                </div>
            </form>

            <!-- ==================== تبويب 6: أسعار جلسات الأخصائيين (فورم مستقل وسليم) ==================== -->
            <div x-show="tab === 'pricing'" x-cloak>
                <form action="{{ route('settings.session-prices') }}" method="POST" class="tk-card">
                    @csrf
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-lg">تحديد سعر الجلسة لكل أخصائي</h3>
                            <p class="text-xs opacity-75">السعر المحدد هنا يظهر تلقائياً في شاشة الماليات عند إنشاء فاتورة جديدة</p>
                        </div>
                        <span class="tk-tag">العملة: {{ $settings['currency'] ?? 'ج.م' }}</span>
                    </div>

                    @if($specialists->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="tk-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>الأخصائي</th>
                                    <th>التخصص</th>
                                    <th>نوع الراتب</th>
                                    <th>سعر الجلسة ({{ $settings['currency'] ?? 'ج.م' }})</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($specialists as $index => $specialist)
                                <tr>
                                    <td class="font-bold opacity-70">{{ $index + 1 }}</td>
                                    <td>
                                        <div class="flex items-center gap-2.5">
                                            <span class="tk-ava">{{ mb_substr(trim($specialist->name), 0, 1, 'UTF-8') ?: 'أ' }}</span>
                                            <div>
                                                <div class="font-extrabold text-sm">{{ $specialist->name }}</div>
                                                <div class="text-[11px] opacity-70 font-mono">{{ $specialist->code }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="font-semibold text-xs">{{ $specialist->specialization }}</td>
                                    <td>
                                        <span class="tk-tag {{ $specialist->salary_type === 'per_session' ? 'ok' : ($specialist->salary_type === 'monthly' ? '' : 'warn') }}">
                                            {{ $specialist->salary_type === 'per_session' ? 'بالجلسة' : ($specialist->salary_type === 'monthly' ? 'شهري' : 'نسبة') }}
                                        </span>
                                    </td>
                                    <td>
                                        <input type="number"
                                               name="prices[{{ $specialist->id }}]"
                                               value="{{ $specialist->session_rate }}"
                                               min="0"
                                               step="0.01"
                                               class="tk-field w-32 text-center font-extrabold">
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="tk-btn shadow-lg">
                            <i class="fa-solid fa-floppy-disk"></i>
                            <span>حفظ أسعار الجلسات</span>
                        </button>
                    </div>
                    @else
                    <div class="text-center py-8 space-y-3">
                        <i class="fa-solid fa-user-tie text-4xl opacity-40"></i>
                        <p class="text-sm font-bold opacity-70">لا يوجد أخصائيون مسجلون حالياً</p>
                        <a href="{{ route('specialists.create') }}" class="tk-btn sm">
                            <i class="fa-solid fa-plus"></i>
                            <span>إضافة أخصائي جديد</span>
                        </a>
                    </div>
                    @endif
                </form>
            </div>

            <!-- ==================== تبويب 7: إعدادات الذكاء الاصطناعي (Google Gemini AI) ==================== -->
            <div x-show="tab === 'ai'" x-cloak x-data="{
                testing: false,
                testResult: null,
                testKeyInput: '',
                selectedModel: @js($settings['ai_model'] ?? 'gemini-4-hydrogen'),
                async runTest() {
                    this.testing = true;
                    this.testResult = null;
                    try {
                        const res = await fetch('{{ route('ai.test') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                            },
                            body: JSON.stringify({
                                api_key: this.testKeyInput,
                                model: this.selectedModel
                            })
                        });
                        const data = await res.json();
                        this.testResult = data;
                    } catch (e) {
                        this.testResult = { ok: false, message: 'تعذر الوصول إلى السيرفر لاختبار الاتصال.' };
                    } finally {
                        this.testing = false;
                    }
                }
            }">
                <form action="{{ route('settings.ai.update') }}" method="POST" class="space-y-5">
                    @csrf

                    <div class="tk-card space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-2xl flex items-center justify-center text-white text-xl shadow-md"
                                     style="background: linear-gradient(135deg, var(--tk-primary), #12C2A0);">
                                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                                </div>
                                <div>
                                    <h3 class="text-lg">إعدادات الذكاء الاصطناعي (Google Gemini)</h3>
                                    <p class="text-xs opacity-75">تحكم في مفتاح الـ API، التبديل التلقائي للموديلات عند نفاد التوكنز، والميزات المفعّلة</p>
                                </div>
                            </div>

                            <label class="tk-tag {{ !empty($settings['ai_enabled']) && !empty($aiKeyMasked) ? 'ok' : 'warn' }} cursor-pointer px-4 py-2">
                                <input type="checkbox" name="ai_enabled" value="1" {{ !empty($settings['ai_enabled']) ? 'checked' : '' }} class="w-4 h-4 rounded accent-emerald-600">
                                <span>تفعيل الذكاء الاصطناعي في النظام</span>
                            </label>
                        </div>

                        <!-- إحصائيات استهلاك اليوم -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                            <div class="p-3 rounded-2xl border border-[var(--tk-primary-border)] bg-[var(--tk-card-alt)]">
                                <div class="opacity-70 font-bold">طلبات اليوم</div>
                                <div class="text-xl font-black mt-0.5 font-mono">{{ number_format($aiUsage['requests'] ?? 0) }}</div>
                            </div>
                            <div class="p-3 rounded-2xl border border-[var(--tk-primary-border)] bg-[var(--tk-card-alt)]">
                                <div class="opacity-70 font-bold">التوكنز اليوم</div>
                                <div class="text-xl font-black mt-0.5 font-mono">{{ number_format($aiUsage['tokens'] ?? 0) }}</div>
                            </div>
                            <div class="p-3 rounded-2xl border border-[var(--tk-primary-border)] bg-[var(--tk-card-alt)]">
                                <div class="opacity-70 font-bold">مرات التبديل التلقائي</div>
                                <div class="text-xl font-black mt-0.5 font-mono">{{ number_format($aiUsage['fallbacks'] ?? 0) }}</div>
                            </div>
                            <div class="p-3 rounded-2xl border border-[var(--tk-primary-border)] bg-[var(--tk-card-alt)]">
                                <div class="opacity-70 font-bold">آخر موديل مستخدم</div>
                                <div class="text-xs font-black mt-1.5 font-mono truncate">{{ $aiUsage['last_model'] ?? 'لم يُستخدم بعد' }}</div>
                            </div>
                        </div>

                        <!-- مفاتيح API -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="font-extrabold text-xs">مفتاح Google Gemini API الأساسي *</label>
                                    <a href="https://aistudio.google.com/apikey" target="_blank" class="text-[11px] font-bold underline" style="color: var(--tk-primary);">
                                        احصل على مفتاح مجاني <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i>
                                    </a>
                                </div>
                                <input type="password" name="ai_api_key" x-model="testKeyInput" autocomplete="new-password"
                                       placeholder="{{ $aiKeyMasked ? 'محفوظ: ' . $aiKeyMasked . ' (اتركه فارغاً للإبقاء عليه)' : 'AIzaSy...' }}"
                                       class="tk-field w-full font-mono text-xs" dir="ltr">
                                @if($aiKeyMasked)
                                    <p class="text-[11px] font-bold text-emerald-600 mt-1">
                                        <i class="fa-solid fa-lock"></i> المفتاح الأساسي محفوظ ومشفّر ({{ $aiKeyMasked }})
                                    </p>
                                @endif
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="font-extrabold text-xs">مفتاح Gemini احتياطي (اختياري)</label>
                                    @if($aiBackupKeyMasked)
                                    <label class="text-[11px] font-bold text-rose-600 cursor-pointer inline-flex items-center gap-1">
                                        <input type="checkbox" name="clear_backup_key" value="1" class="accent-rose-600"> مسح الاحتياطي
                                    </label>
                                    @endif
                                </div>
                                <input type="password" name="ai_backup_api_key" autocomplete="new-password"
                                       placeholder="{{ $aiBackupKeyMasked ? 'محفوظ: ' . $aiBackupKeyMasked : 'مفتاح ثانٍ يُستخدم تلقائياً عند انتهاء حصة الأول' }}"
                                       class="tk-field w-full font-mono text-xs" dir="ltr">
                                <p class="text-[11px] opacity-70 mt-1">لو حصة المفتاح الأول خلصت، النظام يبدّل عليه تلقائياً بدون انقطاع.</p>
                            </div>
                        </div>

                        <!-- اختيار الموديل والتبديل التلقائي -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-extrabold text-xs mb-1.5">الموديل الأساسي</label>
                                <select name="ai_model" x-model="selectedModel" class="tk-field w-full text-xs font-bold">
                                    @foreach($aiModels as $mId => $mLabel)
                                        <option value="{{ $mId }}" {{ ($settings['ai_model'] ?? 'gemini-4-hydrogen') === $mId ? 'selected' : '' }}>{{ $mLabel }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block font-extrabold text-xs mb-1.5">الموديل البديل عند انتهاء التوكنز / الحصة</label>
                                <select name="ai_fallback_model" class="tk-field w-full text-xs font-bold">
                                    @foreach($aiModels as $mId => $mLabel)
                                        <option value="{{ $mId }}" {{ ($settings['ai_fallback_model'] ?? 'gemini-3.5-flash-lite') === $mId ? 'selected' : '' }}>{{ $mLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-center">
                            <label class="p-3.5 rounded-2xl border-2 border-[var(--tk-primary-border)] bg-[var(--tk-card-alt)] flex items-start gap-3 cursor-pointer">
                                <input type="checkbox" name="ai_auto_fallback" value="1" {{ (!array_key_exists('ai_auto_fallback', $settings) || !empty($settings['ai_auto_fallback'])) ? 'checked' : '' }} class="w-4 h-4 mt-0.5 accent-[var(--tk-primary)]">
                                <div class="text-xs">
                                    <div class="font-extrabold">التبديل التلقائي للموديل عند انتهاء التوكنز</div>
                                    <div class="opacity-75 mt-0.5">لو الموديل الأساسي خلّص حصته يبدّل فوراً للموديل البديل ثم يبلغ المستخدم بوضوح لو الكل خلص.</div>
                                </div>
                            </label>

                            <div>
                                <label class="block font-extrabold text-xs mb-1.5">حد أقصى يومي للتوكنز (0 = غير محدود)</label>
                                <input type="number" min="0" step="1000" name="ai_daily_token_limit" value="{{ (int) ($settings['ai_daily_token_limit'] ?? 0) }}" class="tk-field w-full font-mono text-xs" dir="ltr">
                            </div>
                        </div>

                        <!-- تفعيل/إيقاف كل ميزة على حدة -->
                        <div class="space-y-2.5 pt-2 border-t border-[var(--tk-primary-border)]">
                            <div class="font-extrabold text-sm">التحكم في الميزات المفعّلة:</div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                                @php
                                    $aiFeatures = [
                                        ['key' => 'ai_feature_admin_chat',       'icon' => 'fa-robot',              'title' => 'شات بوت الإدارة الذكي',        'desc' => 'الإجابة الفورية عن القاعات، الاعتذارات، الأطفال، والماليات'],
                                        ['key' => 'ai_feature_specialist_voice', 'icon' => 'fa-microphone-lines',   'title' => 'تسجيل الجلسة بالصوت للأخصائي', 'desc' => 'الأخصائي يتكلم والـ AI يملأ خانات الجلسة والأهداف تلقائياً'],
                                        ['key' => 'ai_feature_child_analyzer',   'icon' => 'fa-chart-line',         'title' => 'محلّل تقدم الطفل والخطة IEP',   'desc' => 'توليد تقرير تقدم شهري وأهداف مقترحة من بروفايل الطفل'],
                                        ['key' => 'ai_feature_medical_reader',   'icon' => 'fa-file-medical',       'title' => 'قراءة التقارير الطبية (صور/PDF)','desc' => 'تلخيص تقارير المخ والأعصاب والروشتات والمقاييس'],
                                        ['key' => 'ai_feature_reports_advisor',  'icon' => 'fa-lightbulb',          'title' => 'المستشار الإداري في التقارير',  'desc' => 'توصيات تنفيذية فورية من أرقام شاشة التقارير'],
                                        ['key' => 'ai_feature_parent_guide',     'icon' => 'fa-hands-holding-child','title' => 'مرشد ولي الأمر الذكي',          'desc' => 'شات آمن مقيّد بملف طفله فقط لشرح التمارين والمواعيد'],
                                    ];
                                @endphp
                                @foreach($aiFeatures as $feat)
                                <label class="p-3 rounded-2xl border border-[var(--tk-primary-border)] bg-[var(--tk-card-alt)] flex items-start gap-2.5 cursor-pointer hover:border-[var(--tk-primary)] transition">
                                    <input type="checkbox" name="{{ $feat['key'] }}" value="1" {{ (!array_key_exists($feat['key'], $settings) || !empty($settings[$feat['key']])) ? 'checked' : '' }} class="w-4 h-4 mt-0.5 accent-[var(--tk-primary)]">
                                    <div>
                                        <div class="font-extrabold flex items-center gap-1.5">
                                            <i class="fa-solid {{ $feat['icon'] }}" style="color: var(--tk-primary);"></i>
                                            <span>{{ $feat['title'] }}</span>
                                        </div>
                                        <div class="text-[11px] opacity-75 mt-0.5">{{ $feat['desc'] }}</div>
                                    </div>
                                </label>
                                @endforeach
                            </div>
                        </div>

                        <!-- نتيجة اختبار الاتصال -->
                        <template x-if="testResult">
                            <div class="p-3.5 rounded-2xl text-xs font-bold flex items-center gap-2.5"
                                 :class="testResult.ok ? 'bg-[#D5F7EA] text-[#075A41]' : 'bg-[#FFE0DC] text-[#8F1F14]'">
                                <i class="fa-solid text-base" :class="testResult.ok ? 'fa-circle-check' : 'fa-triangle-exclamation'"></i>
                                <span x-text="testResult.message"></span>
                            </div>
                        </template>

                        <!-- أزرار الاختبار والحفظ -->
                        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                            <button type="button" @click="runTest()" :disabled="testing" class="tk-btn soft">
                                <i class="fa-solid" :class="testing ? 'fa-spinner fa-spin' : 'fa-plug-circle-check'"></i>
                                <span x-text="testing ? 'جاري اختبار الاتصال...' : 'اختبار الاتصال بـ Gemini الآن'"></span>
                            </button>

                            <div class="flex items-center gap-2">
                                <label class="text-xs font-bold opacity-75 cursor-pointer inline-flex items-center gap-1.5 ml-2">
                                    <input type="checkbox" name="reset_ai_usage" value="1" class="accent-rose-600">
                                    <span>تصفير عدّاد اليوم</span>
                                </label>
                                <button type="submit" class="tk-btn shadow-lg px-6" :style="'background:' + primaryColor">
                                    <i class="fa-solid fa-floppy-disk"></i>
                                    <span>حفظ إعدادات الذكاء الاصطناعي</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

        </div>

        <!-- ==================== العمود الأيسر: معاينة حية كاملة لثيم النظام ==================== -->
        <div class="space-y-4 lg:sticky lg:top-6">
            <div class="tk-card">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <h3 class="text-base">معاينة حية لثيم النظام</h3>
                    </div>
                    <span class="tk-tag" x-text="themeMode === 'dark' ? 'ليلي' : 'نهاري'"></span>
                </div>

                <!-- مصغّر واجهة النظام (سايد بار + هيدر + تابات + كارت) -->
                <div class="rounded-3xl overflow-hidden border-2 shadow-lg grid grid-cols-12 min-h-[340px]"
                     :style="'background:' + (themeMode === 'dark' ? '#110E22' : '#FFF6EA') + '; border-color:' + primaryColor + '44'">

                    <!-- السايد بار المصغر -->
                    <div class="col-span-5 p-3.5 flex flex-col gap-3 text-white"
                         :style="'background:' + secondaryColor">
                        <div class="flex items-center gap-2 pb-2.5 border-b border-white/15">
                            <div class="w-9 h-9 rounded-[12px_12px_4px_12px] shrink-0 grid place-items-center text-sm shadow-sm"
                                 :style="'background:' + accentColor + '; color:' + secondaryColor">
                                <i class="fa-solid" :class="logoIcon"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="font-extrabold text-[11px] leading-tight truncate" x-text="centerName"></div>
                                <div class="text-[9px] truncate" :style="'color:' + accentColor" x-text="centerSlogan"></div>
                            </div>
                        </div>

                        <div class="space-y-1.5 text-[11px] font-bold">
                            <div class="px-2.5 py-2 rounded-xl flex items-center gap-2"
                                 :style="themeMode === 'dark' ? ('background:' + primaryColor + '; color:#fff') : ('background:#fff; color:' + secondaryColor)">
                                <i class="fa-solid fa-house text-[10px]"></i>
                                <span>لوحة التحكم</span>
                            </div>
                            <div class="px-2.5 py-1.5 rounded-xl flex items-center gap-2 text-white/80">
                                <i class="fa-solid fa-calendar-days text-[10px]"></i>
                                <span>الكالندر</span>
                            </div>
                            <div class="px-2.5 py-1.5 rounded-xl flex items-center gap-2 text-white/80">
                                <i class="fa-solid fa-child-reaching text-[10px]"></i>
                                <span>ملفات الأطفال</span>
                            </div>
                            <div class="px-2.5 py-1.5 rounded-xl flex items-center gap-2 text-white/80">
                                <i class="fa-solid fa-chart-column text-[10px]"></i>
                                <span>التقارير</span>
                            </div>
                        </div>

                        <div class="mt-auto rounded-xl p-2 text-[10px] font-bold bg-white/10 text-center" x-text="'العملة: ' + currency"></div>
                    </div>

                    <!-- محتوى الصفحة المصغر -->
                    <div class="col-span-7 p-3.5 flex flex-col gap-3">
                        <!-- شريط تابات مصغر -->
                        <div class="flex gap-1 border-b-2 pb-0" :style="'border-color:' + primaryColor">
                            <span class="px-2.5 py-1 rounded-t-lg text-[10px] font-extrabold text-white" :style="'background:' + primaryColor">لوحة التحكم</span>
                            <span class="px-2 py-1 rounded-t-lg text-[10px] font-bold"
                                  :style="'background:' + (themeMode === 'dark' ? '#241E44' : '#EEE8FF') + '; color:' + (themeMode === 'dark' ? '#E4DEFF' : secondaryColor)">التقارير ×</span>
                        </div>

                        <!-- ترويسة مصغرة -->
                        <div class="rounded-2xl p-3 text-white space-y-1" :style="'background:' + primaryColor">
                            <div class="font-extrabold text-xs truncate" x-text="centerName"></div>
                            <div class="text-[9.5px] text-white/85">تأهيل وتخاطب وتنمية مهارات</div>
                        </div>

                        <!-- كارت إحصائية -->
                        <div class="grid grid-cols-2 gap-2">
                            <div class="rounded-2xl p-2.5 text-center font-extrabold" :style="'background:' + accentColor + '; color:#2E1A00'">
                                <div class="text-base leading-none">24</div>
                                <div class="text-[9px] mt-1">جلسات اليوم</div>
                            </div>
                            <div class="rounded-2xl p-2.5 text-center font-extrabold"
                                 :style="'background:' + (themeMode === 'dark' ? '#1B1633' : '#FFFFFF') + '; color:' + (themeMode === 'dark' ? '#F4F1FF' : '#221A45') + '; border:1px solid ' + primaryColor + '33'">
                                <div class="text-base leading-none" :style="'color:' + primaryColor">92%</div>
                                <div class="text-[9px] mt-1 opacity-75">نسبة الحضور</div>
                            </div>
                        </div>

                        <!-- زر إجراء -->
                        <div class="mt-auto">
                            <div class="w-full py-2 rounded-full text-center text-[11px] font-extrabold text-white shadow-sm"
                                 :style="'background:' + primaryColor">
                                + حجز جلسة جديدة
                            </div>
                        </div>
                    </div>
                </div>

                <p class="text-[11px] opacity-75 leading-relaxed">
                    <i class="fa-solid fa-sparkles ml-1" style="color: var(--tk-primary);"></i>
                    أي تغيير في الألوان أو الوضع الليلي يظهر أمامك مباشرة الآن — اضغط <strong>حفظ وتطبيق</strong> لتثبيته للجميع.
                </p>
            </div>
        </div>

    </div>

</div>
@endsection
