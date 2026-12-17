@if(Auth::check())
<style>
    /* ==================== Full-Screen Urgent Alert Takeover Popup ==================== */
    .tk-takeover-backdrop {
        position: fixed;
        inset: 0;
        z-index: 99990;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 18px;
        direction: rtl;
        backdrop-filter: blur(14px);
        -webkit-backdrop-filter: blur(14px);
        animation: tkTakeoverFade 220ms ease-out both;
    }
    .tk-takeover-backdrop[hidden] { display: none !important; }
    .tk-takeover-backdrop[data-tone="coral"] {
        background: radial-gradient(circle at 50% 35%, rgba(225, 29, 72, 0.42), rgba(20, 8, 28, 0.88));
    }
    .tk-takeover-backdrop[data-tone="mint"] {
        background: radial-gradient(circle at 50% 35%, rgba(16, 185, 129, 0.38), rgba(8, 28, 32, 0.88));
    }
    .tk-takeover-backdrop[data-tone="amber"] {
        background: radial-gradient(circle at 50% 35%, rgba(245, 158, 11, 0.38), rgba(28, 20, 8, 0.88));
    }

    .tk-takeover-card {
        width: min(640px, 100%);
        max-height: 92vh;
        overflow-y: auto;
        border-radius: 34px;
        background: #140F2B;
        color: #FFFFFF;
        padding: 28px 26px 24px;
        box-shadow: 0 32px 90px rgba(0, 0, 0, 0.65), 0 0 0 2px rgba(255, 255, 255, 0.14) inset;
        animation: tkTakeoverPop 320ms cubic-bezier(0.22, 1, 0.36, 1) both;
        position: relative;
    }
    .tk-takeover-backdrop[data-tone="coral"] .tk-takeover-card {
        box-shadow: 0 32px 90px rgba(225, 29, 72, 0.45), 0 0 0 2.5px rgba(255, 111, 97, 0.65) inset;
    }
    .tk-takeover-backdrop[data-tone="mint"] .tk-takeover-card {
        box-shadow: 0 32px 90px rgba(16, 185, 129, 0.42), 0 0 0 2.5px rgba(94, 224, 181, 0.65) inset;
    }

    .tk-takeover-halo {
        width: 84px;
        height: 84px;
        border-radius: 50%;
        margin: 0 auto 16px;
        display: grid;
        place-items: center;
        font-size: 36px;
        position: relative;
    }
    .tk-takeover-halo::before,
    .tk-takeover-halo::after {
        content: '';
        position: absolute;
        inset: -10px;
        border-radius: 50%;
        border: 3px solid currentColor;
        opacity: 0.45;
        animation: tkPulseRing 1.5s cubic-bezier(0.22, 1, 0.36, 1) infinite;
    }
    .tk-takeover-halo::after {
        animation-delay: 0.75s;
    }
    .tk-takeover-backdrop[data-tone="coral"] .tk-takeover-halo {
        background: rgba(244, 63, 94, 0.24);
        color: #FF808B;
    }
    .tk-takeover-backdrop[data-tone="mint"] .tk-takeover-halo {
        background: rgba(16, 185, 129, 0.24);
        color: #5EE0B5;
    }
    .tk-takeover-backdrop[data-tone="amber"] .tk-takeover-halo {
        background: rgba(245, 158, 11, 0.24);
        color: #FFD166;
    }

    .tk-takeover-alarm-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 5px 14px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 800;
        background: rgba(255, 255, 255, 0.12);
        color: #FFF;
    }
    .tk-takeover-meta {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 10px;
        margin-top: 16px;
    }
    .tk-takeover-meta-item {
        background: rgba(255, 255, 255, 0.07);
        border: 1px solid rgba(255, 255, 255, 0.12);
        border-radius: 18px;
        padding: 10px 14px;
        text-align: right;
    }
    .tk-takeover-body {
        margin-top: 14px;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.13);
        border-radius: 20px;
        padding: 14px 16px;
        font-size: 14.5px;
        line-height: 1.7;
        color: #F4F0FF;
        white-space: pre-line;
    }
    .tk-takeover-reassign {
        margin-top: 16px;
        background: rgba(255, 209, 102, 0.12);
        border: 1.5px solid rgba(255, 209, 102, 0.48);
        border-radius: 22px;
        padding: 16px;
        text-align: right;
    }
    .tk-takeover-select {
        width: 100%;
        padding: 11px 14px;
        border-radius: 14px;
        border: 1.5px solid rgba(255, 255, 255, 0.25);
        background: #231B47;
        color: #FFFFFF;
        font-family: inherit;
        font-size: 13.5px;
        font-weight: 700;
        outline: none;
    }
    .tk-takeover-select:focus {
        border-color: #FFD166;
    }
    .tk-takeover-primary-ack {
        width: 100%;
        min-height: 54px;
        border-radius: 18px;
        border: 0;
        font-family: inherit;
        font-size: 16px;
        font-weight: 900;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        transition: transform .15s ease, filter .15s ease;
        box-shadow: 0 12px 28px rgba(0, 0, 0, 0.35);
    }
    .tk-takeover-primary-ack:hover {
        filter: brightness(1.08);
        transform: translateY(-2px);
    }
    .tk-takeover-backdrop[data-tone="mint"] .tk-takeover-primary-ack {
        background: linear-gradient(135deg, #10B981, #059669);
        color: #FFFFFF;
    }
    .tk-takeover-backdrop[data-tone="coral"] .tk-takeover-primary-ack {
        background: linear-gradient(135deg, #F43F5E, #E11D48);
        color: #FFFFFF;
    }
    .tk-takeover-backdrop[data-tone="amber"] .tk-takeover-primary-ack {
        background: linear-gradient(135deg, #F59E0B, #D97706);
        color: #FFFFFF;
    }

    @keyframes tkTakeoverFade {
        from { opacity: 0; }
        to   { opacity: 1; }
    }
    @keyframes tkTakeoverPop {
        from { opacity: 0; transform: scale(0.9) translateY(20px); }
        to   { opacity: 1; transform: scale(1) translateY(0); }
    }
    @keyframes tkPulseRing {
        0%   { transform: scale(0.92); opacity: 0.7; }
        100% { transform: scale(1.45); opacity: 0; }
    }
</style>

<!-- ==================== 1. Full-Screen Urgent Alert Takeover Overlay ==================== -->
<div id="tkUrgentTakeover" class="tk-takeover-backdrop" data-tone="coral" role="alertdialog" aria-modal="true" hidden>
    <div class="tk-takeover-card">
        <div class="flex items-center justify-between gap-2 mb-3">
            <span class="tk-takeover-alarm-pill" id="tkToAlarmBadge">
                <i class="fa-solid fa-volume-high animate-pulse"></i>
                <span id="tkToAlarmText">جرس التنبيه يعمل حتى تضغط «فهمت»</span>
            </span>
            <div class="flex items-center gap-2">
                <span class="tk-takeover-alarm-pill" id="tkToQueueCount" hidden>1 / 1</span>
                <button type="button" id="tkToMuteBtn" class="tk-di-btn ghost" style="min-height:32px;padding:0 12px;font-size:11.5px;">
                    <i class="fa-solid fa-volume-xmark"></i>
                    <span>كتم مؤقت</span>
                </button>
            </div>
        </div>

        <div class="text-center">
            <div class="tk-takeover-halo" id="tkToIcon"><i class="fa-solid fa-bell"></i></div>
            <div class="inline-block px-3.5 py-1 rounded-full text-xs font-extrabold bg-white/15 text-white mb-2" id="tkToBadge">تنبيه عاجل</div>
            <h2 class="text-2xl sm:text-3xl font-black text-white m-0 leading-snug" id="tkToTitle"></h2>
            <p class="text-sm font-bold text-white/75 mt-1 m-0" id="tkToSubtitle"></p>
        </div>

        <!-- Structured Session / Specialist Meta Cards -->
        <div class="tk-takeover-meta" id="tkToMeta" hidden></div>

        <!-- Full Message Body -->
        <div class="tk-takeover-body" id="tkToBody"></div>

        <!-- Inline 1-Click Quick Specialist Reassignment (for Specialist Session Apologies!) -->
        <div class="tk-takeover-reassign" id="tkToReassignBox" hidden>
            <div class="font-extrabold text-sm text-[#FFD166] flex items-center gap-2 mb-2.5">
                <i class="fa-solid fa-right-left"></i>
                <span>نقل الجلسة فوراً لأخصائي بديل (بدون مغادرة الشاشة أو ريفريش):</span>
            </div>
            <div class="flex flex-col sm:flex-row gap-2.5">
                <select id="tkToReassignSelect" class="tk-takeover-select flex-1"></select>
                <button type="button" id="tkToReassignBtn" class="tk-di-btn amber shrink-0" style="min-height:46px;padding:0 20px;font-size:13.5px;">
                    <i class="fa-solid fa-shuffle"></i>
                    <span>تأكيد نقل الجلسة الآن</span>
                </button>
            </div>
            <div id="tkToReassignError" class="mt-2 text-xs font-bold text-[#FFA89E]" hidden></div>
        </div>

        <!-- Secondary Actions (WhatsApp / Calendar / Waitlist) -->
        <div class="flex flex-wrap gap-2 mt-4" id="tkToActions"></div>

        <!-- Primary Giant Acknowledge & Stop Alarm Button -->
        <div class="mt-5 pt-4 border-t border-white/15 flex flex-col sm:flex-row gap-2.5">
            <button type="button" id="tkToAckBtn" class="tk-takeover-primary-ack flex-1">
                <i class="fa-solid fa-circle-check text-xl"></i>
                <span>حسناً، فهمت — إيقاف التنبيه</span>
            </button>
        </div>
    </div>
</div>

<!-- ==================== 2. Apple-Style Dynamic Island Stage ==================== -->
<div class="tk-di-stage" aria-live="polite" aria-atomic="false">
    <div id="tkDynamicIsland" class="tk-di is-hidden" data-tone="purple" role="region" aria-label="مركز الإشعارات المباشر">
        <!-- 1. Compact Live Pill -->
        <div class="tk-di-pill" id="tkDiPill" title="اضغط للتفاصيل والإجراءات">
            <div class="tk-di-ic" id="tkDiPillIcon"><i class="fa-solid fa-bell"></i></div>
            <div class="min-w-0 flex-1 text-right">
                <div class="text-[12.5px] font-extrabold text-white truncate leading-tight" id="tkDiPillTitle">إشعار جديد</div>
                <div class="text-[11px] text-white/70 truncate leading-tight" id="tkDiPillSub">اضغط لعرض التفاصيل</div>
            </div>
            <span id="tkDiPillCount" class="tk-di-badge" hidden>+1</span>
            <div class="tk-di-wave" id="tkDiWave" style="color: #C4B5FD;">
                <i></i><i></i><i></i><i></i>
            </div>
        </div>

        <!-- 2. Expanded Interactive Dynamic Island Card -->
        <div class="tk-di-card" id="tkDiCard">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="tk-di-ic" id="tkDiCardIcon"><i class="fa-solid fa-bell"></i></div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="tk-di-badge" id="tkDiBadge">إشعار</span>
                            <span class="text-[11px] text-white/60 font-bold" id="tkDiTime">الآن</span>
                        </div>
                        <div class="text-[14.5px] font-extrabold text-white truncate mt-0.5" id="tkDiTitle"></div>
                    </div>
                </div>

                <div class="flex items-center gap-1 shrink-0">
                    <div id="tkDiNav" class="flex items-center gap-1" hidden>
                        <button type="button" class="tk-di-btn icon" id="tkDiPrev" title="السابق" aria-label="السابق"><i class="fa-solid fa-chevron-right text-[10px]"></i></button>
                        <span class="text-[11px] font-extrabold text-white/80 px-1" id="tkDiPager">1 / 1</span>
                        <button type="button" class="tk-di-btn icon" id="tkDiNext" title="التالي" aria-label="التالي"><i class="fa-solid fa-chevron-left text-[10px]"></i></button>
                    </div>
                    <button type="button" class="tk-di-btn icon" id="tkDiMuteBtn" title="كتم / تفعيل الصوت" aria-label="كتم الصوت"><i class="fa-solid fa-volume-high text-[11px]"></i></button>
                    <button type="button" class="tk-di-btn icon" id="tkDiCollapse" title="تصغير" aria-label="تصغير"><i class="fa-solid fa-minus text-[11px]"></i></button>
                </div>
            </div>

            <div class="text-xs font-bold text-white/75 flex flex-wrap gap-2" id="tkDiMeta"></div>
            <div class="tk-di-body" id="tkDiBody"></div>

            <!-- Action Buttons (Calendar / Transfer / WhatsApp / Open) -->
            <div class="flex flex-wrap gap-2" id="tkDiActions"></div>

            <!-- Footer Controls -->
            <div class="flex items-center justify-between gap-2 pt-2 border-t border-white/10">
                <div class="flex items-center gap-1.5">
                    <button type="button" class="tk-di-btn primary" id="tkDiAck">
                        <i class="fa-solid fa-check"></i>
                        <span>حسناً، فهمت</span>
                    </button>
                    <button type="button" class="tk-di-btn ghost" id="tkDiSnooze">
                        <i class="fa-regular fa-clock"></i>
                        <span>تأجيل 10 د</span>
                    </button>
                </div>
                <button type="button" class="tk-di-btn ghost text-[11px]" id="tkDiAckAll" hidden>تأكيد الكل</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    /* ==================== 1. Loud Continuous Alarm & Context-Aware Sound Engine ==================== */
    const MUTE_KEY = 'tk_notif_muted';
    let audioCtx = null;
    let masterComp = null;
    let alarmInterval = null;
    let currentAlarmKind = null;
    let currentAlarmId = null;

    function getAudioBus() {
        if (!audioCtx) {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return null;
            audioCtx = new Ctx();
            masterComp = audioCtx.createDynamicsCompressor();
            masterComp.threshold.setValueAtTime(-12, audioCtx.currentTime);
            masterComp.knee.setValueAtTime(18, audioCtx.currentTime);
            masterComp.ratio.setValueAtTime(6, audioCtx.currentTime);
            masterComp.attack.setValueAtTime(0.004, audioCtx.currentTime);
            masterComp.release.setValueAtTime(0.18, audioCtx.currentTime);
            masterComp.connect(audioCtx.destination);
        }
        if (audioCtx && audioCtx.state === 'suspended') {
            audioCtx.resume().catch(() => {});
        }
        return { ctx: audioCtx, out: masterComp || audioCtx.destination };
    }

    // Unlock Web Audio on first user interaction AND kick off any pending looping alarm immediately
    ['pointerdown', 'keydown'].forEach(evt => {
        document.addEventListener(evt, () => {
            const bus = getAudioBus();
            if (bus && bus.ctx.state === 'suspended') {
                bus.ctx.resume().then(() => {
                    if (currentAlarmKind && !SoundEngine.isMuted()) {
                        SoundEngine.playLoudBurst(currentAlarmKind);
                    }
                }).catch(() => {});
            }
        }, { passive: true });
    });

    function tone(bus, freq, startOffset, duration, volume, type, harmonicRatio) {
        const now = bus.ctx.currentTime + startOffset;
        const osc = bus.ctx.createOscillator();
        const gain = bus.ctx.createGain();
        osc.type = type || 'sine';
        osc.frequency.setValueAtTime(freq, now);

        gain.gain.setValueAtTime(0.0001, now);
        gain.gain.exponentialRampToValueAtTime(volume, now + 0.015);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + duration);

        osc.connect(gain);
        gain.connect(bus.out);
        osc.start(now);
        osc.stop(now + duration + 0.04);

        if (harmonicRatio) {
            const osc2 = bus.ctx.createOscillator();
            const g2 = bus.ctx.createGain();
            osc2.type = 'triangle';
            osc2.frequency.setValueAtTime(freq * harmonicRatio, now);
            g2.gain.setValueAtTime(0.0001, now);
            g2.gain.exponentialRampToValueAtTime(volume * 0.42, now + 0.012);
            g2.gain.exponentialRampToValueAtTime(0.0001, now + duration * 0.78);
            osc2.connect(g2);
            g2.connect(bus.out);
            osc2.start(now);
            osc2.stop(now + duration + 0.02);
        }
    }

    const SoundEngine = {
        isMuted() {
            try { return localStorage.getItem(MUTE_KEY) === '1'; } catch (e) { return false; }
        },
        syncMuteUI() {
            const muted = this.isMuted();
            const hdrBtn = document.getElementById('tkMuteToggleBtn');
            const hdrIc = hdrBtn ? hdrBtn.querySelector('[data-mute-icon]') : null;
            if (hdrBtn) hdrBtn.classList.toggle('is-muted', muted);
            if (hdrIc) hdrIc.className = muted ? 'fa-solid fa-volume-xmark text-sm' : 'fa-solid fa-volume-high text-sm';

            const diBtn = document.getElementById('tkDiMuteBtn');
            if (diBtn) {
                diBtn.innerHTML = muted
                    ? '<i class="fa-solid fa-volume-xmark text-[11px] text-rose-400"></i>'
                    : '<i class="fa-solid fa-volume-high text-[11px]"></i>';
            }

            const toMuteBtn = document.getElementById('tkToMuteBtn');
            if (toMuteBtn) {
                toMuteBtn.innerHTML = muted
                    ? '<i class="fa-solid fa-volume-high"></i><span>تشغيل الصوت</span>'
                    : '<i class="fa-solid fa-volume-xmark"></i><span>كتم مؤقت</span>';
            }
            const toAlarmText = document.getElementById('tkToAlarmText');
            if (toAlarmText) {
                toAlarmText.textContent = muted
                    ? 'الصوت مكتوم — اضغط تشغيل الصوت أو «فهمت» للإغلاق'
                    : 'جرس التنبيه يعمل بصوت عالٍ حتى تضغط «فهمت»';
            }
        },
        toggleMute() {
            const next = !this.isMuted();
            try { localStorage.setItem(MUTE_KEY, next ? '1' : '0'); } catch (e) {}
            this.syncMuteUI();
            if (next) {
                this.pauseAlarmLoop();
            } else {
                if (currentAlarmKind) {
                    this.playLoudBurst(currentAlarmKind);
                    this.ensureAlarmInterval();
                } else {
                    this.play('success', true);
                }
            }
        },
        // One-shot pleasant sound for normal notifications
        play(kind, force) {
            if (!force && this.isMuted()) return;
            try {
                const bus = getAudioBus();
                if (!bus) return;

                if (kind === 'apology') {
                    tone(bus, 880.00, 0.00, 0.34, 0.55, 'triangle', 1.5);
                    tone(bus, 659.25, 0.22, 0.38, 0.52, 'triangle', 1.5);
                    tone(bus, 523.25, 0.44, 0.52, 0.48, 'sine', 2.0);
                } else if (kind === 'ready') {
                    tone(bus, 523.25, 0.00, 0.32, 0.50, 'triangle', 2.0);
                    tone(bus, 659.25, 0.14, 0.34, 0.50, 'triangle', 2.0);
                    tone(bus, 783.99, 0.28, 0.38, 0.52, 'triangle', 2.0);
                    tone(bus, 1046.50, 0.42, 0.65, 0.58, 'sine', 1.5);
                } else if (kind === 'booking') {
                    tone(bus, 783.99, 0.00, 0.26, 0.34, 'sine', 2.0);
                    tone(bus, 987.77, 0.13, 0.28, 0.34, 'sine', 2.0);
                    tone(bus, 1174.66, 0.26, 0.44, 0.36, 'sine', 1.5);
                } else if (kind === 'success') {
                    tone(bus, 523.25, 0.00, 0.24, 0.28, 'sine', 2.0);
                    tone(bus, 783.99, 0.11, 0.34, 0.30, 'sine', 2.0);
                } else {
                    tone(bus, 698.46, 0.00, 0.18, 0.26, 'sine', 2.0);
                    tone(bus, 880.00, 0.11, 0.28, 0.28, 'sine', 2.0);
                }
            } catch (e) {}
        },
        // LOUD, LONG, unmistakable multi-second alarm burst for Full-Screen Takeovers!
        playLoudBurst(kind) {
            if (this.isMuted()) return;
            try {
                const bus = getAudioBus();
                if (!bus) return;

                if (kind === 'ready') {
                    // Loud unmistakable reception concierge chime (long 1.85s rich sequence)
                    tone(bus, 523.25, 0.00, 0.40, 0.72, 'triangle', 2.0);
                    tone(bus, 659.25, 0.16, 0.40, 0.74, 'triangle', 2.0);
                    tone(bus, 783.99, 0.32, 0.44, 0.76, 'triangle', 2.0);
                    tone(bus, 1046.50, 0.48, 0.72, 0.82, 'triangle', 1.5);
                    tone(bus, 783.99, 0.96, 0.36, 0.68, 'triangle', 2.0);
                    tone(bus, 1046.50, 1.14, 0.78, 0.85, 'sine', 2.0);
                } else {
                    // Loud urgent dual-tone apology/emergency alert (long 1.75s high-attention bell cadence)
                    tone(bus, 932.33, 0.00, 0.34, 0.78, 'sawtooth', 0.5);
                    tone(bus, 698.46, 0.28, 0.36, 0.74, 'triangle', 2.0);
                    tone(bus, 932.33, 0.62, 0.34, 0.78, 'sawtooth', 0.5);
                    tone(bus, 698.46, 0.90, 0.42, 0.74, 'triangle', 2.0);
                    tone(bus, 1046.50, 1.24, 0.52, 0.80, 'triangle', 1.5);
                }
            } catch (e) {}
        },
        ensureAlarmInterval() {
            if (alarmInterval) clearInterval(alarmInterval);
            const periodMs = currentAlarmKind === 'ready' ? 2500 : 2200;
            alarmInterval = setInterval(() => {
                if (currentAlarmKind && !this.isMuted()) {
                    this.playLoudBurst(currentAlarmKind);
                }
            }, periodMs);
        },
        startAlarmLoop(id, kind) {
            if (currentAlarmId === id && alarmInterval) return;
            currentAlarmId = id;
            currentAlarmKind = kind || 'apology';
            this.playLoudBurst(currentAlarmKind);
            this.ensureAlarmInterval();
        },
        pauseAlarmLoop() {
            if (alarmInterval) {
                clearInterval(alarmInterval);
                alarmInterval = null;
            }
        },
        stopAlarmLoop() {
            this.pauseAlarmLoop();
            currentAlarmId = null;
            currentAlarmKind = null;
        }
    };
    window.TkSoundEngine = SoundEngine;
    window.playNotificationBeep = () => SoundEngine.play('booking');
    SoundEngine.syncMuteUI();

    /* ==================== 2. Dynamic Island + Full-Screen Takeover + Live Sync Bus ==================== */
    const island = document.getElementById('tkDynamicIsland');
    const takeoverEl = document.getElementById('tkUrgentTakeover');
    if (!island) return;

    const LIVE_URL = @json(route('api.live-notifications'));
    const ACK_URL  = @json(route('api.notifications.ack'));
    const CSRF     = @json(csrf_token());
    const ACK_STORE    = 'tk_acked_ids_v2';
    const SNOOZE_STORE = 'tk_snoozed_ids_v2';
    const PLAYED_STORE = 'tk_played_sounds_v2';

    const ICONS = {
        apology_parent:       'fa-hand-paper',
        apology_spec_day:     'fa-calendar-xmark',
        apology_spec_session: 'fa-user-clock',
        specialist_ready:     'fa-bell-concierge',
        new_booking:          'fa-calendar-plus',
        homework:             'fa-microphone-lines',
        security:             'fa-shield-halved',
        center_notice:        'fa-bullhorn',
        parent_message:       'fa-envelope-open-text',
        refund_notice:        'fa-rotate-left',
        postpone_notice:      'fa-calendar-days',
    };

    const WAVE_COLORS = {
        coral: '#FF8F82',
        mint: '#5EE0B5',
        purple: '#C4B5FD',
        amber: '#FFD166',
        sky: '#7CD4FF',
    };

    let queue = [];
    let activeIdx = 0;
    let isExpanded = false;
    let toastTimer = null;
    let inToastMode = false;
    let activeTakeoverItem = null;
    let lastSyncVersion = null;

    const readJson = (store, key, fallback) => {
        try { return JSON.parse(store.getItem(key) || JSON.stringify(fallback)); }
        catch (e) { return fallback; }
    };
    const writeJson = (store, key, val) => {
        try { store.setItem(key, JSON.stringify(val)); } catch (e) {}
    };

    function getAcked() { return readJson(localStorage, ACK_STORE, []); }
    function addAcked(ids) {
        const list = Array.from(new Set([...getAcked(), ...ids])).slice(-250);
        writeJson(localStorage, ACK_STORE, list);
    }
    function getSnoozed() {
        const map = readJson(localStorage, SNOOZE_STORE, {});
        const now = Date.now();
        let changed = false;
        Object.keys(map).forEach(k => { if (now >= map[k]) { delete map[k]; changed = true; } });
        if (changed) writeJson(localStorage, SNOOZE_STORE, map);
        return map;
    }
    function snoozeId(id, ms) {
        const map = getSnoozed();
        map[id] = Date.now() + ms;
        writeJson(localStorage, SNOOZE_STORE, map);
    }
    function getPlayed() { return readJson(sessionStorage, PLAYED_STORE, []); }
    function markPlayed(id) {
        const list = Array.from(new Set([...getPlayed(), id])).slice(-200);
        writeJson(sessionStorage, PLAYED_STORE, list);
    }

    function setVisualState(state) {
        island.classList.remove('is-hidden', 'is-compact', 'is-expanded');
        island.classList.add('is-' + state);
    }

    function renderTakeover() {
        if (!takeoverEl) return;
        const urgentList = queue.filter(n => n.takeover);
        if (!urgentList.length) {
            activeTakeoverItem = null;
            takeoverEl.hidden = true;
            SoundEngine.stopAlarmLoop();
            return;
        }

        const item = urgentList[0];
        const isSameItem = activeTakeoverItem && activeTakeoverItem.id === item.id;
        activeTakeoverItem = item;

        const tone = item.tone || 'coral';
        const iconCls = 'fa-solid ' + (ICONS[item.kind] || 'fa-bell');
        takeoverEl.setAttribute('data-tone', tone);
        takeoverEl.hidden = false;

        // Start or continue the loud looping alarm until user acknowledges!
        if (item.loop_sound) {
            SoundEngine.startAlarmLoop(item.id, item.sound || 'apology');
        }

        const qBadge = document.getElementById('tkToQueueCount');
        if (urgentList.length > 1) {
            qBadge.textContent = `تنبيه 1 من ${urgentList.length}`;
            qBadge.hidden = false;
        } else {
            qBadge.hidden = true;
        }

        if (isSameItem) return; // Don't clobber dropdown selection while admin is picking an alternative specialist!

        document.getElementById('tkToIcon').innerHTML = `<i class="${iconCls}"></i>`;
        document.getElementById('tkToBadge').textContent = item.badge || 'تنبيه عاجل';
        document.getElementById('tkToTitle').textContent = item.title || '';
        document.getElementById('tkToSubtitle').textContent = (item.subtitle || '') + (item.time ? (' • ' + item.time) : '');
        document.getElementById('tkToBody').textContent = item.body || '';

        // Structured metadata cards
        const metaBox = document.getElementById('tkToMeta');
        metaBox.textContent = '';
        const cards = [];
        if (item.child_name) cards.push({ k: 'الطفل / التوجيه', v: item.child_name });
        if (item.sender) cards.push({ k: 'الأخصائي / المرسل', v: item.sender });
        if (item.session_meta) {
            if (item.session_meta.date) cards.push({ k: 'تاريخ ووقت الجلسة', v: item.session_meta.date + ' • ' + (item.session_meta.time || '') });
            if (item.session_meta.room) cards.push({ k: 'القاعة / الغرفة', v: item.session_meta.room });
        }
        if (cards.length) {
            metaBox.hidden = false;
            cards.forEach(c => {
                const div = document.createElement('div');
                div.className = 'tk-takeover-meta-item';
                div.innerHTML = `<div style="font-size:11px;opacity:.68;font-weight:700;">${c.k}</div><div style="font-size:13.5px;font-weight:900;margin-top:2px;"></div>`;
                div.lastElementChild.textContent = c.v;
                metaBox.appendChild(div);
            });
        } else {
            metaBox.hidden = true;
        }

        // Inline 1-Click Specialist Quick Reassignment (for Specialist Session Apologies)
        const reassignBox = document.getElementById('tkToReassignBox');
        const reassignSel = document.getElementById('tkToReassignSelect');
        const reassignErr = document.getElementById('tkToReassignError');
        reassignErr.hidden = true;
        reassignErr.textContent = '';

        if (item.can_quick_reassign && Array.isArray(item.alternative_specialists) && item.alternative_specialists.length) {
            reassignSel.textContent = '';
            const placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = '-- اختر الأخصائي البديل لنقل الجلسة الآن --';
            reassignSel.appendChild(placeholder);
            item.alternative_specialists.forEach(sp => {
                const opt = document.createElement('option');
                opt.value = sp.id;
                opt.textContent = `${sp.name} (${sp.specialization})`;
                reassignSel.appendChild(opt);
            });
            reassignBox.hidden = false;
        } else {
            reassignBox.hidden = true;
        }

        // Secondary action buttons (WhatsApp, Calendar, Waitlists)
        const actionsBox = document.getElementById('tkToActions');
        actionsBox.textContent = '';
        (item.actions || []).forEach(act => {
            const a = document.createElement('a');
            a.href = act.url;
            a.className = 'tk-di-btn ' + (act.style || 'ghost');
            a.style.minHeight = '40px';
            if (act.external) {
                a.target = '_blank';
                a.rel = 'noopener';
            }
            a.textContent = act.label;
            a.addEventListener('click', () => {
                if (!act.external) ackOne(item.id, true);
            });
            actionsBox.appendChild(a);
        });

        SoundEngine.syncMuteUI();
    }

    function render() {
        renderTakeover();

        if (inToastMode) return;
        if (!queue.length) {
            isExpanded = false;
            setVisualState('hidden');
            return;
        }
        if (activeIdx >= queue.length) activeIdx = 0;
        if (activeIdx < 0) activeIdx = queue.length - 1;

        const item = queue[activeIdx];
        const tone = item.tone || 'purple';
        const iconCls = 'fa-solid ' + (ICONS[item.kind] || 'fa-bell');

        island.setAttribute('data-tone', tone);
        document.getElementById('tkDiWave').style.color = WAVE_COLORS[tone] || '#C4B5FD';

        // Compact pill
        document.getElementById('tkDiPillIcon').innerHTML = `<i class="${iconCls}"></i>`;
        document.getElementById('tkDiPillTitle').textContent = item.title || 'إشعار جديد';
        document.getElementById('tkDiPillSub').textContent = item.subtitle || item.body || 'اضغط للتفاصيل';

        const pillCount = document.getElementById('tkDiPillCount');
        if (queue.length > 1) {
            pillCount.textContent = '+' + (queue.length - 1);
            pillCount.hidden = false;
        } else {
            pillCount.hidden = true;
        }

        // Expanded card
        document.getElementById('tkDiCardIcon').innerHTML = `<i class="${iconCls}"></i>`;
        document.getElementById('tkDiBadge').textContent = item.badge || 'إشعار';
        document.getElementById('tkDiTime').textContent = item.time || 'الآن';
        document.getElementById('tkDiTitle').textContent = item.title || '';
        document.getElementById('tkDiBody').textContent = item.body || '';

        const metaEl = document.getElementById('tkDiMeta');
        metaEl.textContent = '';
        if (item.child_name) {
            const chip = document.createElement('span');
            chip.className = 'tk-di-badge';
            chip.textContent = 'الطفل: ' + item.child_name;
            metaEl.appendChild(chip);
        }
        if (item.sender) {
            const chip = document.createElement('span');
            chip.className = 'tk-di-badge';
            chip.textContent = 'المرسل: ' + item.sender;
            metaEl.appendChild(chip);
        }

        const actionsEl = document.getElementById('tkDiActions');
        actionsEl.textContent = '';
        (item.actions || []).forEach(act => {
            const a = document.createElement('a');
            a.href = act.url;
            a.className = 'tk-di-btn ' + (act.style || 'primary');
            if (act.external) {
                a.target = '_blank';
                a.rel = 'noopener';
            }
            a.textContent = act.label;
            a.addEventListener('click', () => {
                ackOne(item.id, true);
            });
            actionsEl.appendChild(a);
        });

        const navEl = document.getElementById('tkDiNav');
        const ackAllBtn = document.getElementById('tkDiAckAll');
        if (queue.length > 1) {
            navEl.hidden = false;
            ackAllBtn.hidden = false;
            document.getElementById('tkDiPager').textContent = `${activeIdx + 1} / ${queue.length}`;
        } else {
            navEl.hidden = true;
            ackAllBtn.hidden = true;
        }

        SoundEngine.syncMuteUI();
        setVisualState(isExpanded ? 'expanded' : 'compact');
    }

    function sendAckToServer(id) {
        return fetch(ACK_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF,
            },
            body: JSON.stringify({ id }),
            keepalive: true,
        }).catch(() => {});
    }

    function ackOne(id, silentNav) {
        if (activeTakeoverItem && activeTakeoverItem.id === id) {
            SoundEngine.stopAlarmLoop();
            activeTakeoverItem = null;
        }
        addAcked([id]);
        sendAckToServer(id);
        queue = queue.filter(x => x.id !== id);
        if (!queue.length) isExpanded = false;
        if (!silentNav) render();
    }

    function ackAll() {
        SoundEngine.stopAlarmLoop();
        activeTakeoverItem = null;
        const ids = queue.map(x => x.id);
        addAcked(ids);
        ids.forEach(id => sendAckToServer(id));
        queue = [];
        isExpanded = false;
        render();
    }

    async function poll() {
        if (document.visibilityState === 'hidden') return;
        try {
            const res = await fetch(LIVE_URL, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
            if (!res.ok) return;
            const data = await res.json();

            // Broadcast live sync event whenever any portal modified schedules/payments/messages!
            if (data.sync_version !== undefined && data.sync_version !== null) {
                if (lastSyncVersion !== null && String(data.sync_version) !== String(lastSyncVersion)) {
                    window.dispatchEvent(new CustomEvent('tk-live-sync', { detail: { version: data.sync_version } }));
                }
                lastSyncVersion = data.sync_version;
            }

            const incoming = Array.isArray(data.notifications) ? data.notifications : [];
            const acked = getAcked();
            const snoozed = getSnoozed();
            const played = getPlayed();

            const filtered = incoming.filter(n => !acked.includes(n.id) && !snoozed[n.id]);

            // Play one-shot sound for non-takeover new notifications (takeover ones run their own loud looping alarm!)
            const firstNormalNew = filtered.find(n => !n.takeover && !played.includes(n.id));
            if (firstNormalNew) {
                filtered.filter(n => !n.takeover).forEach(n => markPlayed(n.id));
                SoundEngine.play(firstNormalNew.sound || 'message');
            }

            const activeId = queue[activeIdx] ? queue[activeIdx].id : null;
            queue = filtered;
            if (activeId) {
                const keepIdx = queue.findIndex(x => x.id === activeId);
                activeIdx = keepIdx >= 0 ? keepIdx : 0;
            } else {
                activeIdx = 0;
            }
            render();
        } catch (e) {}
    }

    // Dynamic Island Toast API
    window.tkIslandToast = function (tone, title, subtitle) {
        clearTimeout(toastTimer);
        inToastMode = true;
        island.setAttribute('data-tone', tone || 'mint');
        document.getElementById('tkDiWave').style.color = WAVE_COLORS[tone] || '#5EE0B5';
        document.getElementById('tkDiPillIcon').innerHTML = '<i class="fa-solid fa-sparkles"></i>';
        document.getElementById('tkDiPillTitle').textContent = title || '';
        document.getElementById('tkDiPillSub').textContent = subtitle || '';
        document.getElementById('tkDiPillCount').hidden = true;
        setVisualState('compact');

        toastTimer = setTimeout(() => {
            inToastMode = false;
            render();
        }, 3200);
    };

    // Full-Screen Takeover Interactions
    document.getElementById('tkToAckBtn').addEventListener('click', () => {
        if (activeTakeoverItem) {
            ackOne(activeTakeoverItem.id, false);
        } else {
            SoundEngine.stopAlarmLoop();
            takeoverEl.hidden = true;
        }
    });
    document.getElementById('tkToMuteBtn').addEventListener('click', () => SoundEngine.toggleMute());

    // Inline 1-Click Specialist Reassignment Submit Handler
    document.getElementById('tkToReassignBtn').addEventListener('click', async () => {
        if (!activeTakeoverItem || !activeTakeoverItem.session_id) return;
        const sel = document.getElementById('tkToReassignSelect');
        const errEl = document.getElementById('tkToReassignError');
        const btn = document.getElementById('tkToReassignBtn');
        const newSpecId = sel.value;

        errEl.hidden = true;
        if (!newSpecId) {
            errEl.textContent = 'يرجى اختيار الأخصائي البديل من القائمة أولاً.';
            errEl.hidden = false;
            return;
        }

        btn.disabled = true;
        const origHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>جاري النقل...</span>';

        try {
            const res = await fetch(`/api/schedules/${activeTakeoverItem.session_id}/quick-reassign`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF,
                },
                body: JSON.stringify({
                    specialist_id: Number(newSpecId),
                    msg_id: activeTakeoverItem.msg_id || null,
                }),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                errEl.textContent = data.message || 'تعذر نقل الجلسة، يرجى المحاولة بأخصائي آخر.';
                errEl.hidden = false;
                return;
            }

            // Success! Silence alarm, dismiss alert, fire live sync across all portals!
            const doneId = activeTakeoverItem.id;
            ackOne(doneId, false);
            SoundEngine.play('success');
            window.tkIslandToast('mint', 'تم نقل الجلسة بنجاح!', data.message || '');
            window.dispatchEvent(new CustomEvent('tk-live-sync', { detail: { version: Date.now() } }));
        } catch (e) {
            errEl.textContent = 'حدث خطأ في الاتصال بالخادم أثناء نقل الجلسة.';
            errEl.hidden = false;
        } finally {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    });

    // Dynamic Island UI Interactions
    document.getElementById('tkDiPill').addEventListener('click', () => {
        if (inToastMode) {
            clearTimeout(toastTimer);
            inToastMode = false;
            render();
            return;
        }
        isExpanded = true;
        render();
    });
    document.getElementById('tkDiCollapse').addEventListener('click', () => {
        isExpanded = false;
        render();
    });
    document.getElementById('tkDiPrev').addEventListener('click', () => {
        activeIdx--;
        render();
    });
    document.getElementById('tkDiNext').addEventListener('click', () => {
        activeIdx++;
        render();
    });
    document.getElementById('tkDiMuteBtn').addEventListener('click', () => SoundEngine.toggleMute());
    document.getElementById('tkDiAck').addEventListener('click', () => {
        if (queue[activeIdx]) ackOne(queue[activeIdx].id, false);
    });
    document.getElementById('tkDiAckAll').addEventListener('click', ackAll);
    document.getElementById('tkDiSnooze').addEventListener('click', () => {
        if (queue[activeIdx]) {
            snoozeId(queue[activeIdx].id, 10 * 60 * 1000);
            queue.splice(activeIdx, 1);
            if (!queue.length) isExpanded = false;
            render();
        }
    });

    document.addEventListener('click', (e) => {
        if (isExpanded && !island.contains(e.target)) {
            isExpanded = false;
            render();
        }
    });

    // Cross-tab instant synchronization (acknowledging in Tab 1 silences & dismisses Tab 2 + instant calendar sync!)
    window.addEventListener('storage', (e) => {
        if (e.key === ACK_STORE || e.key === SNOOZE_STORE) {
            const acked = getAcked();
            const snoozed = getSnoozed();
            queue = queue.filter(n => !acked.includes(n.id) && !snoozed[n.id]);
            if (activeTakeoverItem && (acked.includes(activeTakeoverItem.id) || snoozed[activeTakeoverItem.id])) {
                SoundEngine.stopAlarmLoop();
                activeTakeoverItem = null;
            }
            if (!queue.length) isExpanded = false;
            render();
        }
        if (e.key === 'tk_live_sync_ping' && e.newValue) {
            window.dispatchEvent(new CustomEvent('tk-live-sync', { detail: { version: e.newValue } }));
            poll();
        }
        if (e.key === MUTE_KEY) SoundEngine.syncMuteUI();
    });

    // Helper for any portal page to immediately ping sibling browser tabs on save/booking
    window.tkBroadcastLiveSync = function () {
        try { localStorage.setItem('tk_live_sync_ping', String(Date.now())); } catch (e) {}
    };
    @if(session('success'))
    window.tkBroadcastLiveSync();
    @endif

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') poll();
    });

    // Real-time 2-second polling across all portals & devices (zero refresh needed!)
    poll();
    setInterval(poll, 2000);

    // Specialist "I am ready" button helper
    window.notifyAdminReady = function () {
        Swal.fire({
            title: 'هل أنت متأكد؟',
            text: 'سيتم إرسال نداء جاهزية عاجل بصوت عالٍ وبوبب فوري لشاشة الإدارة لاستقبال الطفل التالي.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#12C2A0',
            cancelButtonColor: '#55507A',
            confirmButtonText: 'نعم، أنا جاهز الآن',
            cancelButtonText: 'إلغاء'
        }).then((result) => {
            if (!result.isConfirmed) return;
            fetch(@json(route('api.specialist-ready')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF
                },
                body: JSON.stringify({})
            })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success') {
                    SoundEngine.play('ready');
                    window.tkIslandToast('mint', 'تم إرسال نداء الجاهزية!', 'الإدارة استلمت التنبيه الآن');
                } else {
                    Swal.fire('خطأ', 'تعذّر إرسال الإشعار', 'error');
                }
            })
            .catch(() => Swal.fire('خطأ', 'حدث خطأ في الاتصال', 'error'));
        });
    };
})();
</script>
@endif
