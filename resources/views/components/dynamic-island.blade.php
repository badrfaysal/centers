@if(Auth::check())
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
    /* ==================== 1. Bespoke Context-Aware Sound Engine (Web Audio API) ==================== */
    const MUTE_KEY = 'tk_notif_muted';
    let audioCtx = null;

    function getCtx() {
        if (!audioCtx) {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (Ctx) audioCtx = new Ctx();
        }
        if (audioCtx && audioCtx.state === 'suspended') {
            audioCtx.resume().catch(() => {});
        }
        return audioCtx;
    }

    // Unlock Web Audio cleanly on first user gesture (no audible click/glitch!)
    ['pointerdown', 'keydown'].forEach(evt => {
        document.addEventListener(evt, () => {
            if (audioCtx && audioCtx.state === 'suspended') audioCtx.resume().catch(() => {});
        }, { once: true, passive: true });
    });

    function tone(ctx, freq, startOffset, duration, volume, type, harmonicRatio) {
        const now = ctx.currentTime + startOffset;
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = type || 'sine';
        osc.frequency.setValueAtTime(freq, now);

        gain.gain.setValueAtTime(0.0001, now);
        gain.gain.exponentialRampToValueAtTime(volume, now + 0.018);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + duration);

        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start(now);
        osc.stop(now + duration + 0.03);

        if (harmonicRatio) {
            const osc2 = ctx.createOscillator();
            const g2 = ctx.createGain();
            osc2.type = 'sine';
            osc2.frequency.setValueAtTime(freq * harmonicRatio, now);
            g2.gain.setValueAtTime(0.0001, now);
            g2.gain.exponentialRampToValueAtTime(volume * 0.25, now + 0.014);
            g2.gain.exponentialRampToValueAtTime(0.0001, now + duration * 0.72);
            osc2.connect(g2);
            g2.connect(ctx.destination);
            osc2.start(now);
            osc2.stop(now + duration);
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
        },
        toggleMute() {
            const next = !this.isMuted();
            try { localStorage.setItem(MUTE_KEY, next ? '1' : '0'); } catch (e) {}
            this.syncMuteUI();
            if (!next) this.play('success', true);
            if (window.tkIslandToast) {
                window.tkIslandToast(
                    next ? 'amber' : 'mint',
                    next ? 'تم كتم أصوات الإشعارات' : 'تم تفعيل أصوات الإشعارات',
                    next ? 'ستظهر الإشعارات بصمت في الدايناميك آيلاند' : 'ستسمع نغمة مميزة لكل نوع إشعار'
                );
            }
        },
        play(kind, force) {
            if (!force && this.isMuted()) return;
            try {
                const ctx = getCtx();
                if (!ctx) return;

                if (kind === 'apology') {
                    // Warm attentive descending wooden marimba/bell cadence (E5 -> C5 -> A4)
                    tone(ctx, 659.25, 0.00, 0.34, 0.24, 'triangle', 2.0);
                    tone(ctx, 523.25, 0.19, 0.36, 0.22, 'triangle', 2.0);
                    tone(ctx, 440.00, 0.38, 0.48, 0.20, 'sine', 2.0);
                } else if (kind === 'ready') {
                    // Bright crystalline ascending chime (C5 -> E5 -> G5 -> C6)
                    tone(ctx, 523.25, 0.00, 0.28, 0.20, 'sine', 2.0);
                    tone(ctx, 659.25, 0.11, 0.30, 0.20, 'sine', 2.0);
                    tone(ctx, 783.99, 0.22, 0.34, 0.21, 'sine', 2.0);
                    tone(ctx, 1046.50, 0.34, 0.52, 0.22, 'sine', 1.5);
                } else if (kind === 'booking') {
                    // Cheerful welcoming triad (G5 -> B5 -> D6)
                    tone(ctx, 783.99, 0.00, 0.26, 0.21, 'sine', 2.0);
                    tone(ctx, 987.77, 0.13, 0.28, 0.20, 'sine', 2.0);
                    tone(ctx, 1174.66, 0.26, 0.44, 0.22, 'sine', 1.5);
                } else if (kind === 'success') {
                    // Soft warm fifth bloom (C5 -> G5)
                    tone(ctx, 523.25, 0.00, 0.24, 0.18, 'sine', 2.0);
                    tone(ctx, 783.99, 0.11, 0.34, 0.19, 'sine', 2.0);
                } else {
                    // Subtle iOS-like liquid droplet double-tap (F5 -> A5)
                    tone(ctx, 698.46, 0.00, 0.16, 0.18, 'sine', 2.0);
                    tone(ctx, 880.00, 0.10, 0.26, 0.18, 'sine', 2.0);
                }
            } catch (e) {}
        }
    };
    window.TkSoundEngine = SoundEngine;
    window.playNotificationBeep = () => SoundEngine.play('booking');
    SoundEngine.syncMuteUI();

    /* ==================== 2. Apple-Style Dynamic Island Controller ==================== */
    const island = document.getElementById('tkDynamicIsland');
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

    function render() {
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
        addAcked([id]);
        sendAckToServer(id);
        queue = queue.filter(x => x.id !== id);
        if (!queue.length) isExpanded = false;
        if (!silentNav) render();
    }

    function ackAll() {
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
            const res = await fetch(LIVE_URL, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            const incoming = Array.isArray(data.notifications) ? data.notifications : [];
            const acked = getAcked();
            const snoozed = getSnoozed();
            const played = getPlayed();

            const filtered = incoming.filter(n => !acked.includes(n.id) && !snoozed[n.id]);

            // Play bespoke context sound ONCE for the newest unplayed alert only
            const firstNew = filtered.find(n => !played.includes(n.id));
            if (firstNew) {
                filtered.forEach(n => markPlayed(n.id));
                SoundEngine.play(firstNew.sound || 'message');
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

    // Dynamic Island Toast API (for quick feedback & sound preview)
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

    // UI Interactions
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

    // Collapse expanded Island when clicking outside
    document.addEventListener('click', (e) => {
        if (isExpanded && !island.contains(e.target)) {
            isExpanded = false;
            render();
        }
    });

    // Cross-tab instant synchronization (acknowledging in Tab 1 dismisses Tab 2!)
    window.addEventListener('storage', (e) => {
        if (e.key === ACK_STORE || e.key === SNOOZE_STORE) {
            const acked = getAcked();
            const snoozed = getSnoozed();
            queue = queue.filter(n => !acked.includes(n.id) && !snoozed[n.id]);
            if (!queue.length) isExpanded = false;
            render();
        }
        if (e.key === MUTE_KEY) SoundEngine.syncMuteUI();
    });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') poll();
    });

    poll();
    setInterval(poll, 12000);

    // Specialist "I am ready" button helper
    window.notifyAdminReady = function () {
        Swal.fire({
            title: 'هل أنت متأكد؟',
            text: 'سيتم إرسال إشعار جاهزية فوري للإدارة في الدايناميك آيلاند لاستقبال الطفل التالي.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#12C2A0',
            cancelButtonColor: '#55507A',
            confirmButtonText: 'نعم، أنا جاهز',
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
                    window.tkIslandToast('mint', 'تم إرسال إشعار الجاهزية!', 'الإدارة استلمت تنبيهك الآن');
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
