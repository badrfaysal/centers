@extends('layouts.app')

@section('title', 'ملف الطفل: ' . $child->name)

@push('styles')
<style>
    .pf-card {
        background: var(--tk-card);
        border-radius: 28px;
        padding: 22px 26px;
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
        align-items: center;
        justify-content: space-between;
    }
    .pf-ava {
        position: relative;
        flex: none;
        width: 92px;
        height: 92px;
        border-radius: 50%;
        background: #FF9BC4;
        color: #45061F;
        display: grid;
        place-items: center;
        font-size: 38px;
        font-weight: 800;
    }
    .pf-ava img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 50%;
    }
    .pf-ava .dot {
        position: absolute;
        bottom: 2px;
        left: 2px;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        border: 3px solid var(--tk-card);
    }
    .pf-name { font-size: clamp(22px, 3vw, 30px); font-weight: 800; color: var(--tk-ink); line-height: 1.25; }
    .pf-code { font-family: monospace; background: var(--tk-card); border: 2px solid var(--tk-primary-border); color: var(--tk-primary-ink); }

    .pf-tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(270px, 1fr)); gap: 14px; }
    .pf-tile {
        border-radius: 24px;
        padding: 16px 20px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        font-weight: 700;
        min-width: 0;
    }
    .pf-tile > span { font-size: 13px; opacity: 0.82; }
    .pf-tile b { font-size: 21px; font-weight: 800; line-height: 1.35; }
    .pf-tile small { font-size: 12px; font-weight: 600; opacity: 0.85; }
    .pf-t-sun { background: var(--tk-accent); color: #3A2500; }
    .pf-t-coral { background: #FF8F82; color: #3D0A05; }
    .pf-t-sky { background: #7CD4FF; color: #052F47; }
    .pf-t-mint { background: #5EE0B5; color: #043526; }
    .pf-t-soft { background: var(--tk-primary-soft); color: var(--tk-primary-ink); }
    .pf-t-pink { background: #FF9BC4; color: #45061F; }

    .pf-age2 { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 2px; }
    .pf-age2 div { background: rgba(255, 255, 255, 0.62); border-radius: 14px; padding: 6px 10px; display: flex; flex-direction: column; }
    .pf-age2 em { font-style: normal; font-size: 11px; font-weight: 700; opacity: 0.78; }
    .pf-age2 b { font-size: 16px; }

    .pf-mbar { display: flex; height: 10px; border-radius: 99px; overflow: hidden; background: rgba(255, 255, 255, 0.55); margin: 6px 0 2px; }
    .pf-mbar i { display: block; height: 100%; }
    .pf-att { display: flex; flex-wrap: wrap; gap: 12px; font-size: 12px; font-weight: 800; }

    /* Keep pastel tiles crisp in dark mode */
    html[data-theme="dark"] .pf-t-sun, html[data-theme="dark"] .pf-t-sun * { color: #2E1A00 !important; }
    html[data-theme="dark"] .pf-t-coral, html[data-theme="dark"] .pf-t-coral * { color: #3D0A05 !important; }
    html[data-theme="dark"] .pf-t-sky, html[data-theme="dark"] .pf-t-sky * { color: #052F47 !important; }
    html[data-theme="dark"] .pf-t-mint, html[data-theme="dark"] .pf-t-mint * { color: #043526 !important; }
    html[data-theme="dark"] .pf-t-pink, html[data-theme="dark"] .pf-t-pink * { color: #45061F !important; }

    .pf-subtabs { display: flex; flex-wrap: wrap; gap: 8px; }
    .pf-subtabs button {
        border: 0;
        border-radius: 99px;
        min-height: 44px;
        padding: 0 20px;
        background: var(--tk-card);
        color: var(--tk-primary-ink);
        font-weight: 700;
        font-size: 15px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        transition: background-color .15s ease, color .15s ease;
    }
    .pf-subtabs button:hover { background: var(--tk-primary-soft); }
    .pf-subtabs button.on { background: var(--tk-deep); color: #FFFFFF; }
    html[data-theme="dark"] .pf-subtabs button.on { background: var(--tk-primary); color: #FFFFFF; }
    .pf-subtabs button .cnt {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 22px;
        height: 22px;
        padding: 0 7px;
        border-radius: 99px;
        background: var(--tk-accent);
        color: #3A2500;
        font-size: 12px;
        font-weight: 800;
    }
    .pf-subtabs button.on .cnt { background: #FFFFFF; color: var(--tk-deep); }

    .pf-mgrid { display: grid; grid-template-columns: repeat(auto-fit, minmax(380px, 1fr)); gap: 18px; align-items: start; }
    @media (max-width: 520px) { .pf-mgrid { grid-template-columns: 1fr; } }

    .pf-kv { display: flex; flex-direction: column; gap: 6px; }
    .pf-kv > h4 { font-size: 13px; font-weight: 700; color: var(--tk-muted); margin: 0; }
    .pf-val {
        border-radius: 16px;
        padding: 12px 16px;
        font-weight: 700;
        font-size: 14px;
        background: var(--tk-primary-soft);
        color: var(--tk-primary-ink);
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
    }
    .pf-val.sky { background: #E4F6FF; color: #052F47; }
    .pf-val.sun { background: #FFF0C9; color: #3A2500; }
    .pf-val.mint { background: #E3F8EF; color: #075A41; }
    .pf-val.plain { background: var(--tk-card-alt); color: var(--tk-ink); font-weight: 600; }

    html[data-theme="dark"] .pf-val.sky { background: #14324A; color: #D4F0FF; }
    html[data-theme="dark"] .pf-val.sun { background: #433210; color: #FFE394; }
    html[data-theme="dark"] .pf-val.mint { background: #103A2E; color: #8DF2D0; }
    html[data-theme="dark"] .pf-val.plain { background: #231D42; color: #E8E3FF; }

    .pf-item2 {
        border: 2px solid var(--tk-primary-border);
        border-radius: 18px;
        padding: 12px 16px;
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        background: var(--tk-card);
    }
    .pf-addbox {
        background: var(--tk-card-alt);
        border: 2px dashed var(--tk-primary-border);
        border-radius: 22px;
        padding: 16px;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    html[data-theme="dark"] .pf-addbox { background: #221C3E; }
    .pf-btn-dark {
        min-height: 44px;
        padding: 0 20px;
        border: 0;
        border-radius: 99px;
        font-size: 14px;
        font-weight: 800;
        background: var(--tk-deep);
        color: #FFFFFF;
        cursor: pointer;
        transition: filter .15s ease;
    }
    .pf-btn-dark:hover { filter: brightness(1.1); }
    html[data-theme="dark"] .pf-btn-dark { background: var(--tk-primary); }

    @media print {
        .pf-actions, .pf-subtabs, .pf-addbox, .pf-med-upload { display: none !important; }
    }
</style>
@endpush

@section('content')
@php
    $childSchedules = $child->sessionSchedules()->get();
    $attendedCount = $childSchedules->where('attendance_status', 'attended')->count();
    $excusedCount = $childSchedules->filter(function ($s) {
        return $s->status === 'cancelled' || str_contains($s->notes ?? '', 'اعتذار');
    })->count();
    $absentCount = $childSchedules->where('attendance_status', 'absent')->count() - $childSchedules->filter(function ($s) {
        return $s->attendance_status === 'absent' && ($s->status === 'cancelled' || str_contains($s->notes ?? '', 'اعتذار'));
    })->count();
    $absentCount = max(0, $absentCount);

    $totalStats = $attendedCount + $absentCount + $excusedCount;
    $attPct = $totalStats > 0 ? round(($attendedCount / $totalStats) * 100) : 0;
    $absPct = $totalStats > 0 ? round(($absentCount / $totalStats) * 100) : 0;
    $excPct = $totalStats > 0 ? round(($excusedCount / $totalStats) * 100) : 0;

    $registeredSince = $child->created_at ? clone $child->created_at : now();
    $registeredSinceStr = $registeredSince->diffForHumans(['parts' => 2, 'join' => ' و ', 'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]);
    $uniqueSpecialists = $child->sessionSchedules()->whereNotNull('specialist_id')->distinct('specialist_id')->count('specialist_id');

    $cleanPhone = preg_replace('/\D+/', '', (string) $child->phone);
    $firstChar = mb_substr(trim((string) $child->name), 0, 1, 'UTF-8') ?: 'ط';
    $hasRealPhoto = !empty($child->photo_path);
    $statusLabel = $child->status === 'active' ? 'نشط في الخطة التأهيلية' : ($child->status === 'on_hold' ? 'معلق / انتظار' : 'منتهي / خارج الخطة');
    $statusClass = $child->status === 'active' ? 'ok' : ($child->status === 'on_hold' ? 'warn' : 'bad');
@endphp

<div class="space-y-5" x-data="{
    activeTab: 'medical',
    videoModalOpen: false,
    activeVideoSrc: null,
    activeVideoTitle: '',
    whatsappModalOpen: {{ session('whatsapp_url') ? 'true' : 'false' }},
    isYoutube(url) {
        if (!url) return false;
        return url.includes('youtube.com') || url.includes('youtu.be');
    },
    getYoutubeId(url) {
        let match = url.match(/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^\x22&?\/\s]{11})/i);
        return match ? match[1] : '';
    },
    openVideo(src, title) {
        this.activeVideoSrc = src;
        this.activeVideoTitle = title;
        this.videoModalOpen = true;
    },
    // ==================== Gemini AI Child Progress & Medical Reader ====================
    aiModalOpen: false,
    aiModalTitle: '',
    aiLoading: false,
    aiContent: '',
    aiError: '',
    aiQuotaExhausted: false,
    aiMeta: '',
    aiCopied: false,
    renderAiMd(raw) {
        const esc = String(raw || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
        let html = esc
            .replace(/^###\s+(.+)$/gm, '<h4 class=\'font-extrabold text-sm mt-3 mb-1\'>' + '$1' + '</h4>')
            .replace(/^##\s+(.+)$/gm, '<h3 class=\'font-black text-base mt-3 mb-1\'>' + '$1' + '</h3>')
            .replace(/\*\*(.+?)\*\*/g, '<strong>' + '$1' + '</strong>');
        const lines = html.split('\n');
        let out = '', inList = false;
        for (const l of lines) {
            const t = l.trim();
            if (/^[-*•]\s+/.test(t)) {
                if (!inList) { out += '<ul class=\'list-disc pr-5 my-1.5 space-y-1\'>'; inList = true; }
                out += '<li>' + t.replace(/^[-*•]\s+/, '') + '</li>';
            } else {
                if (inList) { out += '</ul>'; inList = false; }
                out += t === '' ? '<div class=\'h-2\'></div>' : '<div class=\'my-0.5\'>' + t + '</div>';
            }
        }
        if (inList) out += '</ul>';
        return out;
    },
    async runChildProgressAi() {
        this.aiModalOpen = true;
        this.aiModalTitle = 'تقرير التقدم الشهري وخطة IEP المقترحة (Gemini AI)';
        this.aiLoading = true;
        this.aiContent = '';
        this.aiError = '';
        this.aiQuotaExhausted = false;
        this.aiMeta = '';
        try {
            const res = await fetch('{{ route('ai.child.progress', $child) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: '{}'
            });
            const json = await res.json();
            if (!res.ok || !json.ok) {
                this.aiQuotaExhausted = !!json.quota_exhausted;
                this.aiError = json.message || 'تعذر إنشاء التقرير الذكي.';
                return;
            }
            this.aiContent = json.report || '';
            this.aiMeta = (json.switched_from ? ('تبديل تلقائي إلى ' + json.model_used) : (json.model_used || '')) + (json.tokens ? (' • ' + json.tokens + ' توكن') : '');
        } catch (e) {
            this.aiError = 'تعذر الاتصال بالخادم.';
        } finally {
            this.aiLoading = false;
        }
    },
    async runMedicalFileAi(sourceType, testId = null, fileObj = null, label = '') {
        this.aiModalOpen = true;
        this.aiModalTitle = 'قراءة وتلخيص الملف الطبي: ' + (label || 'تقرير طبي');
        this.aiLoading = true;
        this.aiContent = '';
        this.aiError = '';
        this.aiQuotaExhausted = false;
        this.aiMeta = '';
        try {
            const fd = new FormData();
            fd.append('source_type', sourceType);
            if (testId) fd.append('test_id', testId);
            if (fileObj) fd.append('file', fileObj);
            const res = await fetch('{{ route('ai.child.analyze_file', $child) }}', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: fd
            });
            const json = await res.json();
            if (!res.ok || !json.ok) {
                this.aiQuotaExhausted = !!json.quota_exhausted;
                this.aiError = json.message || 'تعذر قراءة الملف الطبي.';
                return;
            }
            this.aiContent = json.summary || '';
            this.aiMeta = (json.switched_from ? ('تبديل تلقائي إلى ' + json.model_used) : (json.model_used || '')) + (json.tokens ? (' • ' + json.tokens + ' توكن') : '');
        } catch (e) {
            this.aiError = 'تعذر الاتصال بالخادم.';
        } finally {
            this.aiLoading = false;
        }
    },
    copyAiContent() {
        if (!this.aiContent) return;
        navigator.clipboard.writeText(this.aiContent).then(() => {
            this.aiCopied = true;
            setTimeout(() => { this.aiCopied = false; }, 2000);
        });
    }
}">

    <!-- رسالة النجاح -->
    @if(session('success'))
    <div class="tk-card flex-row items-center justify-between flex-wrap gap-3 border-2" style="background: #E3F8EF; border-color: #8BE8BD; color: #075A41;">
        <div class="flex items-center gap-2.5 font-extrabold text-sm">
            <i class="fa-solid fa-circle-check text-lg"></i>
            <span>{{ session('success') }}</span>
        </div>
        @if(session('whatsapp_url'))
        <a href="{{ session('whatsapp_url') }}" target="_blank" class="tk-btn green sm">
            <i class="fa-brands fa-whatsapp"></i>
            <span>إرسال الملخص للأهل عبر واتساب</span>
        </a>
        @endif
    </div>
    @endif

    <!-- مودال واتساب عند تسجيل جلسة جديدة -->
    @if(session('whatsapp_url'))
    <div x-show="whatsappModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/70 backdrop-blur-xs">
        <div @click.outside="whatsappModalOpen = false" class="tk-card max-w-md w-full p-0 overflow-hidden shadow-2xl">
            <div class="tk-modal-head" style="background: #0F7A58;">
                <h3 class="text-white font-extrabold text-base flex items-center gap-2">
                    <i class="fa-brands fa-whatsapp text-xl"></i>
                    <span>تم تسجيل الجلسة بنجاح!</span>
                </h3>
                <button type="button" @click="whatsappModalOpen = false" class="text-white/80 hover:text-white text-lg">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="p-6 space-y-4">
                <p class="text-sm font-bold" style="color: var(--tk-ink);">هل تريد إرسال ملخص الجلسة لولي الأمر عبر واتساب الآن؟</p>
                <div class="pf-val mint text-xs flex-col items-start gap-1.5">
                    <div>📅 تاريخ ووقت الجلسة</div>
                    <div>📝 تقرير الأخصائي والتمرين المنزلي</div>
                    <div>🎯 الأهداف المتدرب عليها</div>
                </div>
                <div class="flex gap-2.5 pt-2">
                    <a href="{{ session('whatsapp_url') }}" target="_blank" @click="whatsappModalOpen = false" class="tk-btn green flex-1">
                        <i class="fa-brands fa-whatsapp"></i>
                        <span>فتح واتساب وإرسال</span>
                    </a>
                    <button type="button" @click="whatsappModalOpen = false" class="tk-btn soft">لاحقاً</button>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- ==================== 1. بطاقة تعريف الطفل (Profile Header) ==================== -->
    <div class="pf-card">
        <div class="flex flex-wrap items-center gap-5">
            <div class="pf-ava">
                @if($hasRealPhoto)
                    <img src="{{ asset('storage/' . $child->photo_path) }}" alt="{{ $child->name }}" onerror="this.remove()">
                @endif
                <span>{{ $firstChar }}</span>
                <span class="dot" style="background: {{ $child->status === 'active' ? '#12B886' : '#94A3B8' }};"></span>
            </div>

            <div class="flex flex-col gap-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="pf-name">{{ $child->name }}</h1>
                    <span class="tk-tag pf-code">{{ $child->code }}</span>
                    <span class="tk-tag {{ $statusClass }}">{{ $statusLabel }}</span>
                </div>

                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach($child->diagnoses_list as $diag)
                        <span class="tk-tag warn">{{ $diag }}</span>
                    @endforeach
                    @if($child->diagnosis_category)
                        <span class="tk-tag">{{ $child->diagnosis_category }}</span>
                    @endif
                </div>

                <p class="text-sm" style="color: var(--tk-muted);">
                    ولي الأمر: <strong style="color: var(--tk-ink);">{{ $child->parent_name }}</strong> ({{ $child->parent_relation }})
                    @if($child->phone)
                        · هاتف: <span dir="ltr" class="font-mono font-bold">{{ $child->phone }}</span>
                    @endif
                </p>
            </div>
        </div>

        <div class="pf-actions flex flex-wrap items-center gap-2">
            <button type="button" @click="runChildProgressAi()" class="tk-btn sm" style="background: linear-gradient(135deg, var(--tk-primary), #12C2A0); color: #fff;">
                <i class="fa-solid fa-wand-magic-sparkles"></i>
                <span>تحليل التقدم وخطة IEP (AI)</span>
            </button>

            @if(Auth::check() && Auth::user()->role === 'specialist')
            <a href="{{ route('doctor.sessions.create', ['child_id' => $child->id]) }}" class="tk-btn sun sm">
                <i class="fa-solid fa-notes-medical"></i>
                <span>تسجيل جلسة</span>
            </a>
            @endif

            @if($cleanPhone)
            <a href="https://wa.me/2{{ $cleanPhone }}" target="_blank" rel="noopener" class="tk-btn green sm">
                <i class="fa-brands fa-whatsapp"></i>
                <span>واتساب</span>
            </a>
            @endif

            <a href="{{ route('children.edit', $child) }}" class="tk-btn soft sm">
                <i class="fa-solid fa-pen-to-square"></i>
                <span>تعديل</span>
            </a>

            <a href="{{ route('children.print', $child) }}" target="_blank" class="tk-btn sm">
                <i class="fa-solid fa-print"></i>
                <span>طباعة A4</span>
            </a>

            <a href="{{ route('children.index') }}" class="tk-btn soft sm">العودة</a>
        </div>
    </div>

    <!-- ==================== 2. البطاقات الست الملونة (Quick Tiles) ==================== -->
    <div class="pf-tiles">
        <div class="pf-tile pf-t-sun">
            <span>العمر الزمني / العقلي</span>
            <div class="pf-age2">
                <div><em>الزمني</em><b>{{ $child->age_text }}</b></div>
                <div><em>العقلي</em><b>{{ $child->mental_age ?: '—' }}</b></div>
            </div>
        </div>

        <div class="pf-tile pf-t-coral">
            <span>الأخصائي المعالج</span>
            <b>{{ $child->main_specialist ?: 'غير محدد' }}</b>
            <small>متابع الحالة بالمركز</small>
        </div>

        <div class="pf-tile pf-t-sky">
            <span>دكتور المخ والأعصاب</span>
            <b>{{ $child->neurologist_name ?: 'لا يوجد' }}</b>
            <small>{{ $child->current_medications ? 'يتناول أدوية مسجلة' : 'بدون أدوية' }}</small>
        </div>

        <div class="pf-tile pf-t-mint">
            <span>الحضور (الإجمالي: {{ $totalStats }})</span>
            <div class="pf-mbar" title="حضور / غياب / اعتذار">
                <i style="width: {{ $attPct }}%; background: #0F7A58;"></i>
                <i style="width: {{ $absPct }}%; background: #D9361F;"></i>
                <i style="width: {{ $excPct }}%; background: #E8A317;"></i>
            </div>
            <div class="pf-att">
                <span>حضر {{ $attendedCount }} ({{ $attPct }}%)</span>
                <span>غاب {{ $absentCount }}</span>
                <span>اعتذر {{ $excusedCount }} ({{ $excPct }}%)</span>
            </div>
        </div>

        <div class="pf-tile pf-t-soft">
            <span>رصيد باقي الجلسات</span>
            <b>متبقي {{ $packageInfo['remaining_sessions'] }} من {{ $packageInfo['total_sessions'] }}</b>
            <small>جلسات منتظمة</small>
        </div>

        <div class="pf-tile pf-t-pink">
            <span>إحصائيات الطفل</span>
            <b>مسجل منذ {{ $registeredSinceStr }}</b>
            <small>{{ $uniqueSpecialists > 0 ? 'يتدرب مع ' . $uniqueSpecialists . ' أخصائيين' : 'لم يبدأ التدريب بعد' }}</small>
        </div>
    </div>

    <!-- ==================== 3. شريط التبويبات الفرعية ==================== -->
    <div class="pf-subtabs" role="tablist">
        <button type="button" @click="activeTab = 'iep'" :class="{ 'on': activeTab === 'iep' }">
            <i class="fa-solid fa-bullseye text-sm"></i>
            <span>الخطة العلاجية</span>
            @if(count($iepGoals) > 0)
                <span class="cnt">{{ count($iepGoals) }}</span>
            @endif
        </button>

        <button type="button" @click="activeTab = 'medical'" :class="{ 'on': activeTab === 'medical' }">
            <i class="fa-solid fa-brain text-sm"></i>
            <span>الملف الطبي</span>
        </button>

        <button type="button" @click="activeTab = 'sessions'" :class="{ 'on': activeTab === 'sessions' }">
            <i class="fa-solid fa-calendar-check text-sm"></i>
            <span>تقارير الجلسات</span>
            @if(count($recentSessions) > 0)
                <span class="cnt">{{ count($recentSessions) }}</span>
            @endif
        </button>

        <button type="button" @click="activeTab = 'parent_notes'" :class="{ 'on': activeTab === 'parent_notes' }">
            <i class="fa-solid fa-comments text-sm"></i>
            <span>ملاحظات ولي الأمر</span>
            @if(count($parentNotes) > 0)
                <span class="cnt">{{ count($parentNotes) }}</span>
            @endif
        </button>
    </div>

    <!-- ==================== تبويب 1: الخطة العلاجية الفردية ==================== -->
    <div x-show="activeTab === 'iep'" x-cloak class="space-y-4">
        <div class="tk-card">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-extrabold">الخطة العلاجية والأهداف الفردية</h2>
                    <p class="text-xs" style="color: var(--tk-muted);">متابعة نسب التقدم ومراحل الإنجاز لكل هدف تأهيلي</p>
                </div>
                @if(Auth::check() && Auth::user()->role === 'specialist')
                <a href="{{ route('doctor.sessions.create', ['child_id' => $child->id]) }}" class="tk-btn sm">
                    <i class="fa-solid fa-plus"></i>
                    <span>تقييم أهداف بجلسة جديدة</span>
                </a>
                @endif
            </div>

            @if(count($iepGoals) > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($iepGoals as $goal)
                <div class="pf-item2 flex-col items-stretch gap-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="tk-tag">{{ $goal['category'] }}</span>
                            <h3 class="font-extrabold text-base mt-1.5">{{ $goal['title'] }}</h3>
                        </div>
                        <span class="tk-tag {{ $goal['status'] === 'achieved' ? 'ok' : 'warn' }}">
                            {{ $goal['status'] === 'achieved' ? '✓ مكتمل' : 'قيد التدريب' }}
                        </span>
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex justify-between text-xs font-bold" style="color: var(--tk-muted);">
                            <span>نسبة الإنجاز</span>
                            <span style="color: var(--tk-primary);">{{ $goal['progress'] }}%</span>
                        </div>
                        <div class="h-3 rounded-full overflow-hidden" style="background: var(--tk-primary-soft);">
                            <div class="h-full rounded-full transition-all duration-700" style="width: {{ $goal['progress'] }}%; background: {{ $goal['progress'] >= 100 ? '#0F7A58' : 'var(--tk-primary)' }};"></div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs pt-2 border-t" style="border-color: var(--tk-row-line); color: var(--tk-muted);">
                        <span>المعالج: <strong style="color: var(--tk-ink);">{{ $goal['specialist'] }}</strong></span>
                        <span>المستهدف: <strong class="font-mono" style="color: var(--tk-ink);">{{ $goal['target_date'] }}</strong></span>
                    </div>
                </div>
                @endforeach
            </div>
            @else
            <div class="text-center py-8" style="color: var(--tk-muted);">
                لم تُحدد خطة علاجية لـ <strong>{{ $child->name }}</strong> بعد — تظهر الأهداف تلقائياً بمجرد تقييمها في أول تقرير جلسة.
            </div>
            @endif
        </div>
    </div>

    <!-- ==================== تبويب 2: الملف الطبي والسريري ==================== -->
    <div x-show="activeTab === 'medical'" class="pf-mgrid">

        <!-- بطاقة 1: التشخيصات والمخ والأعصاب والأدوية -->
        <div class="tk-card">
            <h2 class="text-xl font-extrabold">التشخيصات الطبية والمخ والأعصاب</h2>

            <div class="pf-kv">
                <h4>سطور التشخيصات المعتمدة</h4>
                @forelse($child->diagnoses_list as $idx => $d)
                    <div class="pf-val">
                        <span class="tk-tag" style="background: var(--tk-card);">{{ $idx + 1 }}</span>
                        <span>{{ $d }}</span>
                    </div>
                @empty
                    <div class="pf-val"><span class="tk-tag">1</span><span>لم يتم التشخيص بعد</span></div>
                @endforelse
            </div>

            <div class="pf-kv">
                <h4>طبيب المخ والأعصاب المتابع</h4>
                <div class="pf-val sky">{{ $child->neurologist_name ?: 'لا يوجد طبيب مخ وأعصاب مسجل' }}</div>
            </div>

            <div class="pf-kv">
                <h4>الأدوية والعلاجات الحالية</h4>
                <div class="pf-val sun">{{ $child->current_medications ?: 'لا يتناول أدوية حالياً' }}</div>

                @if($child->medications_file)
                <div class="pf-val mint justify-between">
                    <span><i class="fa-solid fa-file-medical ml-1"></i> ملف الأدوية المرفق</span>
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="runMedicalFileAi('medications', null, null, 'روشتة / تقرير الأدوية')" class="tk-btn sm" style="background: var(--tk-primary); color:#fff;">
                            <i class="fa-solid fa-wand-magic-sparkles"></i>
                            <span>تلخيص بالـ AI</span>
                        </button>
                        <a href="{{ asset('storage/' . $child->medications_file) }}" target="_blank" class="tk-btn green sm">
                            <i class="fa-solid fa-download"></i>
                            <span>عرض</span>
                        </a>
                    </div>
                </div>
                @endif

                <form action="{{ route('children.upload_medications', $child) }}" method="POST" enctype="multipart/form-data" class="pf-med-upload flex flex-wrap gap-2 mt-1">
                    @csrf
                    <input type="file" name="medications_file" accept="image/*,.pdf" required class="tk-field flex-1 text-xs" style="padding-top: 8px;">
                    <button type="submit" class="pf-btn-dark">رفع</button>
                </form>

                <!-- قراءة سريعة لأي تقرير طبي أو صورة روشتة بالذكاء الاصطناعي -->
                <div class="pt-1">
                    <label class="tk-btn soft sm cursor-pointer w-full justify-center">
                        <i class="fa-solid fa-wand-magic-sparkles"></i>
                        <span>قراءة وتلخيص أي صورة أو PDF لتقرير طبي فوراً بالـ AI</span>
                        <input type="file" accept="image/*,.pdf" class="hidden"
                               @change="if ($event.target.files[0]) { runMedicalFileAi('upload', null, $event.target.files[0], $event.target.files[0].name); $event.target.value = ''; }">
                    </label>
                </div>
            </div>
        </div>

        <!-- بطاقة 2: اختبارات الذكاء والمقاييس السابقة -->
        <div class="tk-card">
            <h2 class="text-xl font-extrabold">اختبارات الذكاء والمقاييس السابقة</h2>

            @if($child->iq_tests_history)
                <div class="pf-val plain leading-relaxed">{{ $child->iq_tests_history }}</div>
            @endif

            @if($child->tests->count() > 0)
                <div class="flex flex-col gap-2.5">
                    @foreach($child->tests as $test)
                    <div class="pf-item2 justify-between">
                        <div class="flex flex-wrap items-center gap-2">
                            <strong class="text-sm">{{ $test->test_name }}</strong>
                            @if($test->score)
                                <span class="tk-tag ok">{{ $test->score }}</span>
                            @endif
                            <span class="text-xs font-mono" style="color: var(--tk-muted);">{{ $test->test_date->format('Y-m-d') }}</span>
                        </div>

                        <div class="flex items-center gap-1.5">
                            @if($test->file_path)
                                <button type="button" @click="runMedicalFileAi('test', {{ $test->id }}, null, @js($test->test_name))" class="tk-btn sm" style="background: var(--tk-primary); color:#fff;" title="قراءة وتلخيص التقرير بالذكاء الاصطناعي">
                                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                                    <span>تلخيص AI</span>
                                </button>
                                <a href="{{ asset('storage/' . $test->file_path) }}" target="_blank" class="tk-btn soft sm">
                                    <i class="fa-solid fa-file-pdf"></i>
                                    <span>عرض</span>
                                </a>
                            @endif
                            <form action="{{ route('children.tests.destroy', $test) }}" method="POST" onsubmit="return confirm('تأكيد حذف هذا الاختبار؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="tk-btn red sm">حذف</button>
                            </form>
                        </div>

                        @if($test->notes)
                            <p class="w-full text-xs m-0" style="color: var(--tk-muted);">{{ $test->notes }}</p>
                        @endif
                    </div>
                    @endforeach
                </div>
            @elseif(!$child->iq_tests_history)
                <p class="text-center py-4 text-sm" style="color: var(--tk-muted);">لا توجد اختبارات مسجلة بعد</p>
            @endif

            <!-- فورم إضافة اختبار / مقياس جديد -->
            <form action="{{ route('children.tests.store', $child) }}" method="POST" enctype="multipart/form-data" class="pf-addbox">
                @csrf
                <h3 class="text-base font-extrabold m-0">إضافة تقييم / اختبار جديد</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="flex flex-col gap-1 text-xs font-bold">
                        <span>اسم الاختبار *</span>
                        <input type="text" name="test_name" required placeholder="مثل: ستانفورد بينيه" class="tk-field w-full">
                    </label>
                    <label class="flex flex-col gap-1 text-xs font-bold">
                        <span>التاريخ *</span>
                        <input type="date" name="test_date" required value="{{ date('Y-m-d') }}" class="tk-field w-full">
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="flex flex-col gap-1 text-xs font-bold">
                        <span>الدرجة أو النتيجة (اختياري)</span>
                        <input type="text" name="score" placeholder="مثال: 85" class="tk-field w-full">
                    </label>
                    <label class="flex flex-col gap-1 text-xs font-bold">
                        <span>ملف الاختبار (PDF / صورة)</span>
                        <input type="file" name="file_path" class="tk-field w-full text-xs" style="padding-top: 8px;">
                    </label>
                </div>

                <label class="flex flex-col gap-1 text-xs font-bold">
                    <span>ملاحظات إضافية (اختياري)</span>
                    <input type="text" name="notes" placeholder="تفاصيل التقييم أو التوصيات..." class="tk-field w-full">
                </label>

                <button type="submit" class="pf-btn-dark w-full">حفظ الاختبار</button>
            </form>
        </div>

        <!-- بطاقة 3: الأجهزة المساعدة -->
        <div class="tk-card">
            <h2 class="text-xl font-extrabold">الأجهزة المساعدة المستخدمة</h2>
            <div class="pf-val plain">{{ $child->assistive_devices ?: 'لا توجد أجهزة مساعدة مسجلة' }}</div>
        </div>

        <!-- بطاقة 4: التاريخ المرضي والحمل والولادة -->
        <div class="tk-card">
            <h2 class="text-xl font-extrabold">التاريخ المرضي والحمل والولادة</h2>
            <div class="pf-val plain leading-relaxed">{{ $child->medical_notes ?: 'لا توجد ملاحظات مرضية سابقة مسجلة' }}</div>
        </div>

    </div>

    <!-- ==================== تبويب 3: تقارير الجلسات ==================== -->
    <div x-show="activeTab === 'sessions'" x-cloak class="space-y-4">
        <div class="tk-card">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-extrabold">تقارير الجلسات المنفذة</h2>
                    <p class="text-xs" style="color: var(--tk-muted);">تقارير الجلسات الموثقة بواسطة الأخصائيين والتمارين المنزلية</p>
                </div>
                @if(Auth::check() && Auth::user()->role === 'specialist')
                <a href="{{ route('doctor.sessions.create', ['child_id' => $child->id]) }}" class="tk-btn sm">
                    <i class="fa-solid fa-plus"></i>
                    <span>تسجيل تقرير جلسة جديدة</span>
                </a>
                @endif
            </div>

            @forelse($recentSessions as $sess)
            <div class="pf-item2 flex-col items-stretch gap-3">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-2.5 border-b" style="border-color: var(--tk-row-line);">
                    <div class="flex items-center gap-3">
                        <span class="tk-ava" style="background: var(--tk-primary); color: #FFFFFF;">
                            <i class="fa-solid fa-calendar-day text-sm"></i>
                        </span>
                        <div>
                            <div class="font-extrabold text-base">جلسة بتاريخ {{ $sess['date'] }}</div>
                            <div class="text-xs font-mono" style="color: var(--tk-muted);">{{ $sess['time'] }} · {{ $sess['room'] }} · الأخصائي: {{ $sess['specialist'] }}</div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if(!empty($sess['mood']))
                            <span class="tk-tag ok">استجابة الطفل: {{ $sess['mood'] }}</span>
                        @endif
                        @if($sess['has_video'])
                            <button type="button" @click="openVideo(@js($sess['video_path'] ?? '#'), @js('فيديو جلسة ' . $sess['date']))" class="tk-btn sm">
                                <i class="fa-solid fa-play text-xs"></i>
                                <span>مشاهدة الفيديو ({{ $sess['video_duration'] }})</span>
                            </button>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="pf-val plain flex-col items-start gap-1">
                        <span class="text-xs font-extrabold" style="color: var(--tk-primary-ink);">تقرير الأخصائي:</span>
                        <p class="text-sm m-0 leading-relaxed">{{ $sess['notes'] ?: 'لا توجد ملاحظات إضافية' }}</p>
                    </div>
                    <div class="pf-val sun flex-col items-start gap-1">
                        <span class="text-xs font-extrabold">التمرين المنزلي لولي الأمر:</span>
                        <p class="text-sm m-0 leading-relaxed">{{ $sess['home_exercise'] ?: 'متابعة التوجيهات العامة' }}</p>
                    </div>
                </div>

                @if(!empty($sess['goals']) && is_array($sess['goals']))
                <div class="space-y-2 pt-1">
                    <div class="text-xs font-extrabold" style="color: var(--tk-muted);">الأهداف التي تم تقييمها ({{ count($sess['goals']) }}):</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @foreach($sess['goals'] as $g)
                            @php
                                $goalText = is_array($g) ? ($g['text'] ?? 'هدف') : $g;
                                $goalPct = is_array($g) ? (int) ($g['percentage'] ?? 0) : 0;
                            @endphp
                            <div class="pf-val plain flex-col items-stretch gap-1.5 py-2.5">
                                <div class="flex justify-between items-center text-xs font-extrabold">
                                    <span>{{ $goalText }}</span>
                                    <span style="color: var(--tk-primary);">{{ $goalPct }}%</span>
                                </div>
                                <div class="h-2 rounded-full overflow-hidden" style="background: var(--tk-primary-soft);">
                                    <div class="h-full rounded-full" style="width: {{ $goalPct }}%; background: {{ $goalPct >= 100 ? '#0F7A58' : 'var(--tk-primary)' }};"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
            @empty
            <div class="text-center py-8" style="color: var(--tk-muted);">لا توجد تقارير جلسات مسجلة لهذا الطفل بعد.</div>
            @endforelse
        </div>
    </div>

    <!-- ==================== تبويب 4: ملاحظات ولي الأمر ==================== -->
    <div x-show="activeTab === 'parent_notes'" x-cloak class="space-y-4">
        <div class="tk-card">
            <h2 class="text-xl font-extrabold">ملاحظات وتواصل ولي الأمر</h2>

            @forelse($parentNotes as $pnote)
            <div class="pf-item2 flex-col items-stretch gap-3">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2">
                        <strong class="text-sm">{{ $pnote['author'] }}</strong>
                        <span class="tk-tag">{{ $pnote['relation'] }}</span>
                        @if(!empty($pnote['is_urgent']))
                            <span class="tk-tag bad">عاجلة</span>
                        @endif
                    </div>
                    <span class="font-mono" style="color: var(--tk-muted);">{{ $pnote['date'] }}</span>
                </div>

                <div class="tk-bubble text-sm font-semibold leading-relaxed">{{ $pnote['text'] }}</div>

                @if(!empty($pnote['reply']))
                <div class="tk-reply text-sm font-semibold leading-relaxed mr-4">
                    <div class="text-xs font-extrabold mb-1"><i class="fa-solid fa-reply ml-1"></i> رد {{ $pnote['doctor'] }}</div>
                    {{ $pnote['reply'] }}
                </div>
                @else
                <div class="text-xs font-bold" style="color: var(--tk-muted);">بانتظار الرد من الإدارة أو الأخصائي</div>
                @endif
            </div>
            @empty
            <div class="text-center py-8" style="color: var(--tk-muted);">لا توجد ملاحظات مسجلة من ولي الأمر حتى الآن.</div>
            @endforelse
        </div>
    </div>

    <!-- ==================== مودال تشغيل الفيديو ==================== -->
    <div x-show="videoModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/80 backdrop-blur-xs">
        <div @click.outside="videoModalOpen = false" class="tk-card max-w-lg w-full p-0 overflow-hidden shadow-2xl">
            <div class="tk-modal-head">
                <span class="font-extrabold text-sm flex items-center gap-2">
                    <i class="fa-solid fa-video"></i>
                    <span x-text="activeVideoTitle"></span>
                </span>
                <button type="button" @click="videoModalOpen = false" class="text-white/80 hover:text-white text-lg">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="p-5 space-y-4">
                <div class="rounded-2xl overflow-hidden bg-slate-950 flex items-center justify-center aspect-video">
                    <template x-if="activeVideoSrc && activeVideoSrc !== '#' && !isYoutube(activeVideoSrc)">
                        <video :src="activeVideoSrc" controls class="w-full h-full object-contain" autoplay></video>
                    </template>
                    <template x-if="activeVideoSrc && activeVideoSrc !== '#' && isYoutube(activeVideoSrc)">
                        <iframe :src="'https://www.youtube.com/embed/' + getYoutubeId(activeVideoSrc) + '?autoplay=1'" title="YouTube video" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen class="w-full h-full"></iframe>
                    </template>
                    <template x-if="!activeVideoSrc || activeVideoSrc === '#'">
                        <div class="text-center text-white/70 p-6 space-y-2">
                            <i class="fa-solid fa-play text-4xl"></i>
                            <p class="text-xs font-bold">معاينة فيديو الجلسة التوثيقي</p>
                        </div>
                    </template>
                </div>
                <div class="flex justify-end">
                    <button type="button" @click="videoModalOpen = false" class="tk-btn soft sm">إغلاق</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== مودال التحليل الذكي (Gemini AI Progress & Medical Reader) ==================== -->
    <div x-show="aiModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/75 backdrop-blur-xs">
        <div @click.outside="aiModalOpen = false" class="tk-card max-w-2xl w-full p-0 overflow-hidden shadow-2xl max-h-[88vh] flex flex-col">
            <div class="tk-modal-head shrink-0" style="background: linear-gradient(135deg, var(--tk-deep), var(--tk-primary));">
                <span class="font-extrabold text-sm flex items-center gap-2 text-white">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                    <span x-text="aiModalTitle"></span>
                </span>
                <button type="button" @click="aiModalOpen = false" class="text-white/80 hover:text-white text-lg">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="p-6 overflow-y-auto flex-1 space-y-4 text-sm leading-relaxed">
                <div x-show="aiLoading" class="py-10 text-center space-y-3">
                    <i class="fa-solid fa-spinner fa-spin text-3xl" style="color: var(--tk-primary);"></i>
                    <p class="font-bold text-xs opacity-75">جاري التحليل بالذكاء الاصطناعي عبر Google Gemini...</p>
                </div>

                <div x-show="aiError" class="p-4 rounded-2xl text-xs font-bold flex items-start gap-2.5"
                     :class="aiQuotaExhausted ? 'bg-amber-50 border border-amber-300 text-amber-900' : 'bg-rose-50 border border-rose-200 text-rose-800'">
                    <i class="fa-solid text-base mt-0.5" :class="aiQuotaExhausted ? 'fa-battery-empty text-amber-600' : 'fa-triangle-exclamation text-rose-600'"></i>
                    <span x-text="aiError"></span>
                </div>

                <div x-show="aiContent && !aiLoading" class="space-y-3">
                    <div x-show="aiMeta" class="flex justify-end">
                        <span class="tk-tag font-mono text-[11px]" x-text="aiMeta"></span>
                    </div>
                    <div class="p-4 rounded-2xl border border-[var(--tk-primary-border)] bg-[var(--tk-card-alt)]" x-html="renderAiMd(aiContent)"></div>
                </div>
            </div>
            <div class="px-6 py-3.5 border-t border-[var(--tk-primary-border)] flex flex-wrap items-center justify-between gap-2 shrink-0">
                <button type="button" x-show="aiContent" @click="copyAiContent()" class="tk-btn sm">
                    <i class="fa-regular fa-copy"></i>
                    <span x-text="aiCopied ? 'تم نسخ التقرير ✓' : 'نسخ التقرير'"></span>
                </button>
                <button type="button" @click="aiModalOpen = false" class="tk-btn soft sm mr-auto">إغلاق</button>
            </div>
        </div>
    </div>

</div>
@endsection
