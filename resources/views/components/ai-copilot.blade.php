@php
    $aiUser = auth()->user();
    $aiRole = $aiUser?->role ?? '';
    $aiSettings = $centerSettings ?? \App\Http\Controllers\SettingController::getSettings();
    $aiShowWidget = false;
    $aiEndpoint = '';
    $aiTitle = 'المساعد الذكي';
    $aiSubtitle = 'مدعوم بـ Google Gemini';
    $aiQuickPrompts = [];
    $aiCanVoice = false;

    if (in_array($aiRole, ['admin', 'user'], true)) {
        $aiShowWidget = true;
        $aiEndpoint = route('ai.admin.chat');
        $aiTitle = 'مساعد الإدارة الذكي';
        $aiSubtitle = 'يسأل قاعدة بيانات المركز مباشرة';
        $aiCanVoice = true;
        $aiQuickPrompts = [
            'مين اعتذر عن الحضور النهارده؟',
            'في كام جلسة النهارده؟',
            'القاعات فاضية امتى النهارده؟',
            'جالنا كام طفل الشهر ده؟',
            'مين أكتر طفل ملتزم ومين أكتر طفل غايب؟',
            'أكتر أخصائي عنده أطفال وشغال معاهم؟',
            'ملخص الإيرادات والديون والاستردادات الشهر ده',
        ];
    } elseif ($aiRole === 'parent' && (!array_key_exists('ai_feature_parent_guide', $aiSettings) || !empty($aiSettings['ai_feature_parent_guide']))) {
        $aiShowWidget = true;
        $aiEndpoint = route('ai.parent.chat');
        $aiTitle = 'المرشد الذكي لولي الأمر';
        $aiSubtitle = 'مواعيد وتمارين طفلك في ثوانٍ';
        $aiQuickPrompts = [
            'امتى الجلسة الجاية لطفلي؟',
            'اشرحلي أطبّق الواجب المنزلي إزاي في البيت؟',
            'كم جلسة متبقية في رصيدي المدفوع؟',
            'إيه ملخص آخر جلسة لطفلي؟',
        ];
    } elseif ($aiRole === 'specialist' && (!array_key_exists('ai_feature_specialist_voice', $aiSettings) || !empty($aiSettings['ai_feature_specialist_voice']))) {
        $aiShowWidget = true;
        $aiTitle = 'مساعد الأخصائي الصوتي';
        $aiSubtitle = 'سجّل جلستك بالصوت في ثوانٍ';
    }
    $aiIsReady = !empty($aiSettings['ai_enabled']) && (!empty($aiSettings['ai_api_key']) || !empty(env('GEMINI_API_KEY')));
@endphp

@if($aiShowWidget)
<style>
    .tk-ai-fab {
        position: fixed;
        left: 22px;
        bottom: 22px;
        z-index: 88;
        height: 54px;
        padding: 0 18px 0 14px;
        border-radius: 999px;
        border: 0;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        color: #FFFFFF;
        font-family: inherit;
        font-weight: 800;
        font-size: 13px;
        background: linear-gradient(135deg, var(--tk-deep, #2E1A73), var(--tk-primary, #6C43E0));
        box-shadow: 0 14px 34px -6px color-mix(in srgb, var(--tk-primary, #6C43E0) 58%, transparent), 0 0 0 3px rgba(255,255,255,0.22) inset;
        transition: transform .22s cubic-bezier(.22,1,.36,1), box-shadow .22s ease;
    }
    .tk-ai-fab:hover {
        transform: translateY(-3px) scale(1.03);
        box-shadow: 0 18px 40px -6px color-mix(in srgb, var(--tk-primary, #6C43E0) 70%, transparent);
    }
    .tk-ai-fab-ic {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: rgba(255,255,255,0.18);
        display: grid;
        place-items: center;
        font-size: 15px;
    }
    .tk-ai-panel {
        position: fixed;
        left: 22px;
        bottom: 86px;
        z-index: 92;
        width: min(420px, calc(100vw - 24px));
        height: min(610px, calc(100vh - 115px));
        border-radius: 28px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        background: var(--tk-card, #FFFFFF);
        border: 1.5px solid var(--tk-primary-border, #E6DCFF);
        box-shadow: 0 28px 70px -12px rgba(22, 14, 58, 0.36);
        direction: rtl;
    }
    html[data-theme="dark"] .tk-ai-panel {
        background: #17122D;
        border-color: #32285C;
        box-shadow: 0 28px 70px -12px rgba(0, 0, 0, 0.65);
    }
    .tk-ai-head {
        background: linear-gradient(135deg, var(--tk-deep, #2E1A73), var(--tk-primary, #6C43E0));
        color: #FFFFFF;
        padding: 15px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex: none;
    }
    .tk-ai-body {
        flex: 1;
        overflow-y: auto;
        padding: 14px;
        display: flex;
        flex-direction: column;
        gap: 11px;
        background: var(--tk-bg, #FFF8F0);
    }
    html[data-theme="dark"] .tk-ai-body {
        background: #120E24;
    }
    .tk-ai-msg {
        max-width: 88%;
        padding: 11px 14px;
        border-radius: 20px;
        font-size: 13px;
        line-height: 1.65;
        word-break: break-word;
    }
    .tk-ai-msg.user {
        align-self: flex-start;
        background: linear-gradient(135deg, var(--tk-primary, #6C43E0), var(--tk-deep, #2E1A73));
        color: #FFFFFF;
        border-bottom-right-radius: 6px;
        font-weight: 700;
    }
    .tk-ai-msg.bot {
        align-self: flex-end;
        background: var(--tk-card, #FFFFFF);
        color: var(--tk-ink, #221A45);
        border: 1.5px solid var(--tk-primary-border, #EEE8FF);
        border-bottom-left-radius: 6px;
        box-shadow: 0 4px 14px rgba(34, 26, 69, 0.05);
    }
    html[data-theme="dark"] .tk-ai-msg.bot {
        background: #201A3B;
        color: #F3EEFF;
        border-color: #342B5E;
    }
    .tk-ai-msg.quota {
        align-self: stretch;
        max-width: 100%;
        background: #FFF3CD;
        color: #664D03;
        border: 1.5px solid #FFDA6A;
        font-weight: 700;
    }
    html[data-theme="dark"] .tk-ai-msg.quota {
        background: #3B2D0B;
        color: #FFE394;
        border-color: #7A5A12;
    }
    .tk-ai-msg.bot ul { margin: 6px 0; padding-right: 18px; list-style: disc; }
    .tk-ai-msg.bot li { margin: 2px 0; }
    .tk-ai-msg.bot strong { font-weight: 800; color: var(--tk-deep, #2E1A73); }
    html[data-theme="dark"] .tk-ai-msg.bot strong { color: #FFD166; }
    .tk-ai-chip {
        border: 1.5px solid var(--tk-primary-border, #E6DCFF);
        background: var(--tk-card, #FFFFFF);
        color: var(--tk-primary-ink, #3C1F94);
        border-radius: 999px;
        padding: 6px 12px;
        font-size: 11.5px;
        font-weight: 700;
        cursor: pointer;
        transition: all .15s ease;
        text-align: right;
    }
    .tk-ai-chip:hover {
        background: var(--tk-primary, #6C43E0);
        color: #FFFFFF;
        border-color: var(--tk-primary, #6C43E0);
        transform: translateY(-1px);
    }
    html[data-theme="dark"] .tk-ai-chip {
        background: #211B3D;
        color: #E4DAFF;
        border-color: #3A3066;
    }
    .tk-ai-foot {
        padding: 10px 12px;
        background: var(--tk-card, #FFFFFF);
        border-top: 1.5px solid var(--tk-primary-border, #EEE8FF);
        display: flex;
        align-items: center;
        gap: 8px;
        flex: none;
    }
    html[data-theme="dark"] .tk-ai-foot {
        background: #1A1433;
        border-top-color: #32285C;
    }
    .tk-ai-dots span {
        display: inline-block;
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: var(--tk-primary, #6C43E0);
        margin: 0 2px;
        animation: tkAiBounce 1.1s infinite ease-in-out both;
    }
    .tk-ai-dots span:nth-child(2) { animation-delay: .16s; }
    .tk-ai-dots span:nth-child(3) { animation-delay: .32s; }
    @keyframes tkAiBounce {
        0%, 80%, 100% { transform: scale(.55); opacity: .45; }
        40% { transform: scale(1.1); opacity: 1; }
    }
    @media print {
        .tk-ai-fab, .tk-ai-panel { display: none !important; }
    }
    @media (max-width: 520px) {
        .tk-ai-fab span.tk-ai-fab-lbl { display: none; }
        .tk-ai-fab { padding: 0 10px; width: 54px; justify-content: center; left: 14px; bottom: 14px; }
        .tk-ai-panel { left: 12px; bottom: 76px; }
    }
</style>

<div x-data="tkAiCopilot()" x-init="init()" class="no-print">
    <!-- Floating Trigger Button -->
    <button type="button" @click="toggle()" class="tk-ai-fab" title="{{ $aiTitle }}">
        <span class="tk-ai-fab-ic">
            <i class="fa-solid" :class="open ? 'fa-xmark' : 'fa-wand-magic-sparkles'"></i>
        </span>
        <span class="tk-ai-fab-lbl" x-text="open ? 'إغلاق المساعد' : '{{ $aiTitle }}'"></span>
    </button>

    <!-- Chat Drawer Window -->
    <div x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-4 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 scale-95"
         class="tk-ai-panel">

        <!-- Header -->
        <div class="tk-ai-head">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-10 h-10 rounded-2xl bg-white/18 grid place-items-center text-base shrink-0 relative">
                    <i class="fa-solid fa-sparkles"></i>
                    <span class="w-2.5 h-2.5 rounded-full absolute -bottom-0.5 -right-0.5 ring-2 ring-[#2E1A73]"
                          style="background: {{ $aiIsReady ? '#34D399' : '#FBBF24' }};"></span>
                </div>
                <div class="min-w-0">
                    <div class="font-extrabold text-sm truncate">{{ $aiTitle }}</div>
                    <div class="text-[11px] opacity-80 truncate" x-text="activeModel ? ('متصل • ' + activeModel) : '{{ $aiSubtitle }}'"></div>
                </div>
            </div>

            <div class="flex items-center gap-1.5 shrink-0">
                @if($aiEndpoint)
                <button type="button" @click="clearChat()" title="محادثة جديدة"
                        class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white grid place-items-center text-xs transition cursor-pointer">
                    <i class="fa-solid fa-rotate-right"></i>
                </button>
                @endif
                <button type="button" @click="open = false" title="إغلاق"
                        class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white grid place-items-center text-xs transition cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        @if($aiRole === 'specialist')
        <!-- Specialist Quick Voice Hub -->
        <div class="tk-ai-body justify-center items-center text-center p-6">
            <div class="w-16 h-16 rounded-3xl flex items-center justify-center text-white text-2xl shadow-lg mb-2"
                 style="background: linear-gradient(135deg, var(--tk-primary), #12C2A0);">
                <i class="fa-solid fa-microphone-lines"></i>
            </div>
            <h4 class="font-black text-base m-0">تسجيل الجلسات بالصوت عبر Gemini AI</h4>
            <p class="text-xs opacity-75 leading-relaxed max-w-xs">
                افتح شاشة تسجيل الجلسة وتكلم بصوتك عن تفاصيل الجلسة، الأهداف، والواجب المنزلي — وسيملأ الذكاء الاصطناعي جميع الخانات تلقائياً في ثوانٍ!
            </p>
            <a href="{{ route('doctor.sessions.create') }}" class="tk-btn mt-2">
                <i class="fa-solid fa-microphone"></i>
                <span>افتح التسجيل الصوتي للجلسة</span>
            </a>
            <a href="{{ route('children.index') }}" class="tk-btn soft sm mt-1">
                <i class="fa-solid fa-chart-line"></i>
                <span>تحليل تقدم طفل من ملفه</span>
            </a>
        </div>
        @else
        <!-- Messages Feed -->
        <div class="tk-ai-body" x-ref="chatScroll">
            @if(!$aiIsReady)
            <div class="tk-ai-msg quota text-xs space-y-2">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-key text-base"></i>
                    <span>الذكاء الاصطناعي جاهز وبانتظار مفتاح Google Gemini API</span>
                </div>
                @if($aiRole === 'admin')
                <a href="{{ route('settings.index') }}" onclick="localStorage.setItem('settingsTab','ai')"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#2E1A73] text-white text-[11px] font-extrabold">
                    <i class="fa-solid fa-sliders"></i> افتح إعدادات Gemini الآن
                </a>
                @endif
            </div>
            @endif

            <!-- Welcome Card + Quick Prompts when chat is empty -->
            <template x-if="messages.length === 0">
                <div class="space-y-3 my-auto">
                    <div class="tk-ai-msg bot" style="max-width: 100%;">
                        <div class="font-extrabold text-sm mb-1">أهلاً بك {{ $aiUser?->name }}! 👋</div>
                        <p class="text-xs opacity-80 m-0">
                            @if(in_array($aiRole, ['admin', 'user'], true))
                                اسألني أي سؤال عن جلسات اليوم، القاعات الفاضية، الاعتذارات، التزام وغياب الأطفال، أحمال الأخصائيين، أو الماليات — بالكتابة أو بالصوت!
                            @else
                                اسألني عن موعد الجلسة الجاية لطفلك، رصيد الجلسات، أو طريقة تطبيق التمرين المنزلي في البيت خطوة بخطوة.
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-1.5">
                        @foreach($aiQuickPrompts as $qp)
                        <button type="button" @click="sendText(@js($qp))" class="tk-ai-chip">{{ $qp }}</button>
                        @endforeach
                    </div>
                </div>
            </template>

            <!-- Conversation Bubbles -->
            <template x-for="(m, idx) in messages" :key="idx">
                <div class="flex flex-col gap-1" :class="m.role === 'user' ? 'items-start' : 'items-end'">
                    <div class="tk-ai-msg" :class="m.quota ? 'quota' : (m.role === 'user' ? 'user' : 'bot')">
                        <div x-show="m.role === 'user'" x-text="m.text"></div>
                        <div x-show="m.role !== 'user'" x-html="renderMd(m.text)"></div>
                        @if($aiRole === 'admin')
                        <div x-show="m.quota" class="mt-2">
                            <a href="{{ route('settings.index') }}" onclick="localStorage.setItem('settingsTab','ai')"
                               class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#2E1A73] text-white text-[11px] font-extrabold">
                                <i class="fa-solid fa-sliders"></i> إعدادات الموديلات والمفاتيح
                            </a>
                        </div>
                        @endif
                    </div>

                    <div x-show="m.meta" class="text-[10px] font-bold opacity-70 px-2 flex items-center gap-1.5"
                         :class="m.switched ? 'text-amber-600 opacity-100' : ''">
                        <i x-show="m.switched" class="fa-solid fa-bolt"></i>
                        <span x-text="m.meta"></span>
                    </div>
                </div>
            </template>

            <!-- Typing Loader -->
            <div x-show="loading" class="tk-ai-msg bot flex items-center gap-2.5">
                <div class="tk-ai-dots"><span></span><span></span><span></span></div>
                <span class="text-xs font-bold opacity-75" x-text="loadingLabel"></span>
            </div>
        </div>

        <!-- Composer Footer -->
        <div class="tk-ai-foot">
            @if($aiCanVoice)
            <button type="button" @click="toggleVoice()" :disabled="loading"
                    :class="recording ? 'bg-rose-600 text-white animate-pulse' : 'bg-[var(--tk-primary-soft)] text-[var(--tk-primary-ink)]'"
                    class="w-10 h-10 rounded-full border-0 grid place-items-center shrink-0 cursor-pointer transition"
                    :title="recording ? 'إيقاف وإرسال السؤال الصوتي' : 'اسأل بصوتك'">
                <i class="fa-solid" :class="recording ? 'fa-stop' : 'fa-microphone'"></i>
            </button>
            @endif

            <input type="text" x-model="draft" @keydown.enter.prevent="sendText()"
                   :disabled="loading || recording"
                   :placeholder="recording ? 'جاري تسجيل سؤالك... اضغط إيقاف للإرسال' : 'اكتب سؤالك هنا...'"
                   class="tk-field flex-1 text-xs rounded-full py-2.5 px-4" style="min-height: 40px;">

            <button type="button" @click="sendText()" :disabled="loading || recording || !draft.trim()"
                    class="w-10 h-10 rounded-full border-0 text-white grid place-items-center shrink-0 cursor-pointer transition disabled:opacity-45"
                    style="background: var(--tk-primary, #6C43E0);" title="إرسال">
                <i class="fa-solid fa-paper-plane text-xs"></i>
            </button>
        </div>
        @endif
    </div>
</div>

<script>
function tkAiCopilot() {
    const storageKey = 'tk_ai_chat_{{ $aiRole }}_{{ $aiUser?->id }}';
    const endpoint = @js($aiEndpoint);

    return {
        open: false,
        draft: '',
        messages: [],
        loading: false,
        loadingLabel: 'جاري البحث في بيانات المركز...',
        activeModel: '',
        recording: false,
        mediaRecorder: null,
        audioChunks: [],

        init() {
            try {
                const saved = sessionStorage.getItem(storageKey);
                if (saved) this.messages = JSON.parse(saved) || [];
            } catch (e) {}
        },

        toggle() {
            this.open = !this.open;
            if (this.open) this.scrollToBottom();
        },

        saveHistory() {
            try {
                sessionStorage.setItem(storageKey, JSON.stringify(this.messages.slice(-24)));
            } catch (e) {}
        },

        clearChat() {
            this.messages = [];
            this.saveHistory();
        },

        scrollToBottom() {
            this.$nextTick(() => {
                if (this.$refs.chatScroll) {
                    this.$refs.chatScroll.scrollTop = this.$refs.chatScroll.scrollHeight;
                }
            });
        },

        renderMd(raw) {
            const esc = String(raw || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
            let html = esc
                .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
                .replace(/`([^`]+)`/g, '<code style="background:rgba(108,67,224,0.12);padding:1px 5px;border-radius:6px;font-size:11px;">$1</code>');

            const lines = html.split('\n');
            let out = '';
            let inList = false;
            for (const line of lines) {
                const trimmed = line.trim();
                if (/^[-*•]\s+/.test(trimmed)) {
                    if (!inList) { out += '<ul>'; inList = true; }
                    out += '<li>' + trimmed.replace(/^[-*•]\s+/, '') + '</li>';
                } else {
                    if (inList) { out += '</ul>'; inList = false; }
                    out += (trimmed === '' ? '<div style="height:6px"></div>' : '<div>' + trimmed + '</div>');
                }
            }
            if (inList) out += '</ul>';
            return out;
        },

        async sendText(customText = null) {
            if (!endpoint) return;
            const text = (customText !== null ? customText : this.draft).trim();
            if (!text || this.loading) return;

            this.draft = '';
            const historyPayload = this.messages
                .filter(m => !m.quota)
                .slice(-8)
                .map(m => ({ role: m.role === 'user' ? 'user' : 'model', text: m.text }));

            this.messages.push({ role: 'user', text });
            this.saveHistory();
            this.scrollToBottom();
            this.loading = true;
            this.loadingLabel = 'جاري البحث والتحليل...';

            try {
                const bodyObj = { message: text, history: historyPayload };
                @if($aiRole === 'parent' && isset($child) && $child)
                bodyObj.child_id = {{ $child->id }};
                @endif

                const res = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    },
                    body: JSON.stringify(bodyObj)
                });
                const json = await res.json();
                this.handleResponse(res.ok, json);
            } catch (e) {
                this.messages.push({ role: 'model', text: 'تعذر الاتصال بالخادم حالياً، يرجى المحاولة مرة أخرى.', quota: false });
            } finally {
                this.loading = false;
                this.saveHistory();
                this.scrollToBottom();
            }
        },

        async toggleVoice() {
            if (this.recording) {
                this.recording = false;
                if (this.mediaRecorder && this.mediaRecorder.state !== 'inactive') {
                    this.mediaRecorder.stop();
                }
                return;
            }
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                this.messages.push({ role: 'model', text: 'متصفحك لا يدعم تسجيل الصوت، يمكنك كتابة سؤالك مباشرة.' });
                return;
            }
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                const mime = MediaRecorder.isTypeSupported('audio/webm;codecs=opus') ? 'audio/webm;codecs=opus' : '';
                this.audioChunks = [];
                this.mediaRecorder = mime ? new MediaRecorder(stream, { mimeType: mime }) : new MediaRecorder(stream);
                this.mediaRecorder.ondataavailable = (ev) => {
                    if (ev.data && ev.data.size > 0) this.audioChunks.push(ev.data);
                };
                this.mediaRecorder.onstop = () => {
                    stream.getTracks().forEach(t => t.stop());
                    const blob = new Blob(this.audioChunks, { type: this.mediaRecorder.mimeType || 'audio/webm' });
                    if (blob.size > 400) this.sendAudioQuestion(blob);
                };
                this.mediaRecorder.start();
                this.recording = true;
            } catch (e) {
                this.messages.push({ role: 'model', text: 'يرجى السماح بصلاحية الميكروفون للاستماع لسؤالك.' });
            }
        },

        async sendAudioQuestion(blob) {
            if (!endpoint || this.loading) return;
            const historyPayload = this.messages
                .filter(m => !m.quota)
                .slice(-8)
                .map(m => ({ role: m.role === 'user' ? 'user' : 'model', text: m.text }));

            this.messages.push({ role: 'user', text: '🎤 سؤال صوتي...' });
            this.scrollToBottom();
            this.loading = true;
            this.loadingLabel = 'جاري الاستماع والبحث في بيانات المركز...';

            try {
                const fd = new FormData();
                fd.append('audio', blob, 'admin_question.webm');
                fd.append('history', JSON.stringify(historyPayload));

                const res = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    },
                    body: fd
                });
                const json = await res.json();
                this.handleResponse(res.ok, json);
            } catch (e) {
                this.messages.push({ role: 'model', text: 'تعذر إرسال التسجيل الصوتي، يرجى المحاولة مرة أخرى.' });
            } finally {
                this.loading = false;
                this.saveHistory();
                this.scrollToBottom();
            }
        },

        handleResponse(ok, json) {
            if (!ok || !json.ok) {
                this.messages.push({
                    role: 'model',
                    text: json.message || 'حدث خطأ غير متوقع أثناء الرد.',
                    quota: !!json.quota_exhausted
                });
                return;
            }
            this.activeModel = json.model_used || '';
            let meta = json.model_used || '';
            if (json.switched_from) {
                meta = 'تم التبديل تلقائياً من ' + json.switched_from + ' إلى ' + json.model_used;
            }
            if (json.tokens) {
                meta += ' • ' + json.tokens + ' توكن';
            }
            this.messages.push({
                role: 'model',
                text: json.reply || 'تمت المعالجة.',
                meta: meta,
                switched: !!json.switched_from,
                quota: false
            });
        }
    };
}
</script>
@endif
