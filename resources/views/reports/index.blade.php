@extends('layouts.app')

@section('title', 'التقارير والإحصائيات')

@push('styles')
<style>
    .r-filters .tk-field { flex: 1 1 180px; max-width: 260px; }
    .r-demo { background: #FFE9B0; color: #4A3000; border-radius: 14px; padding: 10px 16px; font-weight: 700; font-size: 14px; }
    .r-subtabs { display: flex; flex-wrap: wrap; gap: 8px; }
    .r-subtabs button { border: 0; border-radius: 99px; min-height: 42px; padding: 0 20px; background: var(--tk-card); color: var(--tk-primary-ink); font-weight: 700; font-size: 15px; cursor: pointer; transition: background-color .15s, color .15s; }
    .r-subtabs button:hover { background: var(--tk-primary-soft); }
    .r-subtabs button.on { background: var(--tk-deep); color: #FFFFFF; }

    .r-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 12px; }
    .r-kpi { background: var(--tk-card); border-radius: 20px; padding: 14px 16px; border-top: 6px solid var(--tk-primary); display: flex; flex-direction: column; gap: 2px; }
    .r-kpi span.r-klbl { font-size: 14px; color: var(--tk-muted); font-weight: 700; }
    .r-kpi b { font-size: 28px; font-weight: 800; color: var(--tk-ink); line-height: 1.3; }
    .r-kpi small { font-size: 12px; color: var(--tk-muted); }

    .r-insights { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 10px; }
    .r-insights li { display: flex; gap: 12px; align-items: flex-start; border-radius: 18px; padding: 12px 16px; font-size: 14px; font-weight: 600; color: #221A45; }
    .r-insights li strong { flex: none; font-size: 13px; }
    .r-insights small { display: block; color: #55507A; font-size: 13px; font-weight: 500; margin-top: 2px; }
    .r-insights .ok { background: #E3F8EF; }
    .r-insights .warn { background: #FFF0C9; }
    .r-insights .bad { background: #FFE7E4; }

    .r-bars { display: flex; flex-direction: column; gap: 8px; }
    .r-bar { display: grid; grid-template-columns: minmax(90px, 150px) 1fr auto; gap: 10px; align-items: center; font-size: 14px; }
    .r-bar i { height: 14px; background: var(--tk-primary-soft); border-radius: 6px; overflow: hidden; display: block; }
    .r-bar em { display: block; height: 100%; border-radius: 6px; font-style: normal; }

    .r-cols { display: flex; gap: 10px; align-items: flex-end; height: 240px; min-width: 560px; padding-bottom: 28px; direction: rtl; }
    .r-col { flex: 1; height: 100%; display: flex; gap: 3px; align-items: flex-end; justify-content: center; position: relative; border-bottom: 1px solid var(--tk-primary-border); }
    .r-col em { width: 40%; max-width: 26px; border-radius: 5px 5px 0 0; font-style: normal; cursor: pointer; }
    .r-col span { position: absolute; bottom: -26px; font-size: 12px; color: var(--tk-muted); white-space: nowrap; }

    .r-legend { display: flex; gap: 18px; font-size: 13px; font-weight: 700; color: var(--tk-ink); }
    .r-legend i { display: inline-block; width: 12px; height: 12px; border-radius: 3px; margin-left: 6px; vertical-align: middle; }

    .r-heat { display: grid; gap: 3px; min-width: 640px; font-size: 13px; text-align: center; align-items: center; }
    .r-heat b { border-radius: 6px; padding: 8px 0; font-weight: 700; cursor: pointer; }

    .r-grid2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 18px; align-items: start; }
    @media (max-width: 860px) { .r-grid2 { grid-template-columns: 1fr; } }

    .r-view { display: flex; flex-direction: column; gap: 18px; }
    .r-view[hidden] { display: none !important; }

    details summary { cursor: pointer; font-size: 13px; color: var(--tk-primary-ink); font-weight: 700; margin-bottom: 8px; }
    .r-tip { position: fixed; z-index: 9999; background: var(--tk-deep); color: #FFFFFF; border-radius: 10px; padding: 6px 12px; font-size: 13px; font-weight: 600; pointer-events: none; box-shadow: 0 8px 20px rgba(0,0,0,.35); }

    /* Dark Mode Overrides for Reports */
    html[data-theme="dark"] .r-demo { background: #463510; color: #FFE394; }
    html[data-theme="dark"] .r-subtabs button.on { background: var(--tk-primary); color: #FFFFFF; }
    html[data-theme="dark"] .r-insights li { color: #F4F1FF; }
    html[data-theme="dark"] .r-insights small { color: #D4CCE8; }
    html[data-theme="dark"] .r-insights .ok { background: #10382C; }
    html[data-theme="dark"] .r-insights .warn { background: #433210; }
    html[data-theme="dark"] .r-insights .bad { background: #471A1D; }
    html[data-theme="dark"] .r-kpi { border: 1px solid #2F2754; border-top-width: 6px; }

    @media print {
        .r-filters, .r-subtabs, .tk-head .r-actions { display: none !important; }
        .r-view[hidden] { display: flex !important; }
        .tk-card, .r-kpi { break-inside: avoid; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>
@endpush

@section('content')
<div id="reportsRoot" class="space-y-5"></div>

@push('scripts')
<script>
(() => {
const REAL = @json($reportData);
const TODAY = REAL.today;
const CUR_YEAR = REAL.year;
const CURRENCY = REAL.currency || 'ج.م';
const root = document.getElementById('reportsRoot');
const C = { a: getComputedStyle(document.documentElement).getPropertyValue('--tk-primary').trim() || '#6C43E0', b: '#D9542B', c: '#0F8F6E' };
const day = s => new Date(s + 'T12:00:00');
const daysSince = s => Math.round((day(TODAY) - day(s)) / 864e5);
const sum = (a, f) => a.reduce((t, x) => t + f(x), 0);
const num = n => Math.round(n).toLocaleString('en-US');
const egp = n => num(n) + ' ' + CURRENCY;
const pct = (a, b) => (b ? Math.round((a / b) * 100) + '%' : '—');
const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const MONTHS = ['يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'];
const DOW = ['الأحد','الإثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت'];

/* بيانات توضيحية لمعاينة شكل التقرير فقط */
function demoData() {
  let seed = 7;
  const rnd = () => (seed = (seed * 16807) % 2147483647) / 2147483647;
  const pick = a => a[Math.floor(rnd() * a.length)];
  const therapists = ['أ', 'ب', 'ج', 'د'].map((l, i) => ({ name: 'أخصائي ' + l, salary_type: 'fixed', salary: [4200, 3800, 3500, 3000][i], session_rate: 0 }));
  const dx = ['تأخر لغوي', 'تأخر لغوي', 'تأخر لغوي', 'ADHD', 'ADHD', 'طيف التوحد', 'تلعثم', 'صعوبات نطق', 'صعوبات نطق'];
  const children = Array.from({ length: 42 }, (_, i) => ({
    name: 'طفل ' + (i + 1), dx: pick(dx), gender: rnd() < .68 ? 'ذكر' : 'أنثى', age: 3 + Math.floor(rnd() * 8),
    joined: Math.floor(rnd() * 12), th: pick(therapists).name, lastSeen: null
  }));
  const sessions = [], invoices = [], expenses = [];
  const curMonthIdx = day(TODAY).getMonth();
  const curDayNum = day(TODAY).getDate();
  for (let m = 0; m <= curMonthIdx; m++) {
    const active = children.filter(c => c.joined <= m);
    const maxD = m === curMonthIdx ? Math.min(28, curDayNum) : 28;
    for (let d = 1; d <= maxD; d++) {
      const date = `${CUR_YEAR}-${String(m + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
      const w = day(date).getDay();
      if (w === 5 || !active.length) continue;
      const n = Math.round(2 + m / 2 + rnd() * 3);
      for (let k = 0; k < n; k++) {
        const c = pick(active), r = rnd();
        const status = r < .79 ? 'حضور' : r < .89 ? 'اعتذار الأهل' : r < .93 ? 'اعتذار الأخصائي' : 'غياب';
        sessions.push({ date, child: c.name, th: c.th, status, type: pick(['تخاطب', 'تخاطب', 'تخاطب', 'تكامل حسي', 'مهارات']),
          room: rnd() < .56 ? 'غرفة التخاطب 1' : 'غرفة التخاطب 2', hour: pick([10, 11, 12, 14, 15, 16, 16, 17, 17, 18, 18, 19]) });
        if (status === 'حضور') {
          c.lastSeen = date;
          const p = rnd();
          invoices.push({ date, child: c.name, parent: 'ولي أمر ' + c.name, th: c.th, total: 250, paid: p < .86 ? 250 : p < .92 ? 125 : 0 });
        }
      }
    }
    const md = `${CUR_YEAR}-${String(m + 1).padStart(2, '0')}-01`;
    [['إيجار', 6000], ['مرافق', 900 + rnd() * 500], ['أدوات وألعاب', 300 + rnd() * 900], ['تسويق', 400 + rnd() * 800]]
      .forEach(([cat, v]) => expenses.push({ date: md, cat, amount: Math.round(v) }));
  }
  return { therapists, employeesMonthlySalary: 0, children, sessions, invoices, expenses, notes: { total: 96, pending: 11, urgent: 7, replied: 85 }, waiting: 6 };
}

// الافتراضي: بيانات المركز الحقيقية من الباك إند
const state = { mode: 'real', period: 'all', th: '', view: 'overview', aiLoading: false, aiText: '', aiError: '', aiQuota: false, aiMeta: '' };
let data;

function isoDate(d) {
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

function range() {
  const now = day(TODAY);
  const y = now.getFullYear(), m = now.getMonth(), d = now.getDate();
  if (state.period === 'month') {
    const curStart = isoDate(new Date(y, m, 1));
    const prevStart = isoDate(new Date(y, m - 1, 1));
    const prevEnd = isoDate(new Date(y, m - 1, Math.min(d, new Date(y, m, 0).getDate())));
    return [curStart, TODAY, prevStart, prevEnd];
  }
  if (state.period === 'quarter') {
    const qm = Math.floor(m / 3) * 3;
    const curStart = isoDate(new Date(y, qm, 1));
    const prevStart = isoDate(new Date(y, qm - 3, 1));
    const prevEnd = isoDate(new Date(y, qm - 1, Math.min(d, new Date(y, qm, 0).getDate())));
    return [curStart, TODAY, prevStart, prevEnd];
  }
  if (state.period === 'year') {
    return [`${y}-01-01`, TODAY, `${y - 1}-01-01`, `${y - 1}-${String(m + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`];
  }
  return ['0000', TODAY, null, null];
}

function therapistCost(t, sessList) {
  const thSess = sessList.filter(x => x.th === t.name);
  if (t.salary_type === 'per_session') {
    const att = thSess.filter(x => x.status === 'حضور').length;
    return att * (t.session_rate || 0);
  }
  const months = new Set(thSess.map(x => x.date.slice(0, 7))).size;
  return (t.salary || 0) * months;
}

function compute(from, to) {
  const ok = x => x.date >= from && x.date <= to && (!state.th || x.th === state.th);
  const s = data.sessions.filter(ok), inv = data.invoices.filter(ok);
  const exp = data.expenses.filter(x => x.date >= from && x.date <= to);
  const billed = sum(inv, i => i.total), collected = sum(inv, i => i.paid);
  const months = new Set(s.map(x => x.date.slice(0, 7))).size;
  const activeTh = data.therapists.filter(t => !state.th || t.name === state.th);
  const thSalaries = sum(activeTh, t => therapistCost(t, s));
  const empSalaries = !state.th ? (data.employeesMonthlySalary || 0) * months : 0;
  const salaries = thSalaries + empSalaries;
  const spent = sum(exp, e => e.amount);
  const attended = s.filter(x => x.status === 'حضور').length;
  return { s, inv, exp, billed, collected, spent, salaries, attended, net: collected - spent - salaries };
}

/* ---------- عناصر العرض ---------- */
const card = (title, body, note = '') =>
  `<div class="tk-card"><div><h2 class="text-[20px] font-extrabold text-[#221A45] m-0">${title}</h2>${note ? `<p class="text-[13px] text-[#55507A] mt-0.5">${note}</p>` : ''}</div>${body}</div>`;
const none = '<p class="text-center py-7 text-[#55507A] text-sm font-semibold">لا توجد بيانات في هذه الفترة</p>';

function kpi(label, value, now, before, note, lowerIsBetter) {
  let delta = note || '';
  if (before) {
    const d = Math.round(((now - before) / Math.abs(before)) * 100);
    const good = lowerIsBetter ? d <= 0 : d >= 0;
    delta = `<span class="tk-tag ${good ? 'ok' : 'bad'}">${d >= 0 ? '▲' : '▼'} ${Math.abs(d)}%</span> عن الفترة السابقة`;
  }
  return `<div class="r-kpi"><span class="r-klbl">${label}</span><b>${value}</b><small>${delta}</small></div>`;
}

function bars(rows, fmt = num, color = C.a) {
  const max = Math.max(0, ...rows.map(r => r[1]));
  if (!max) return none;
  return '<div class="r-bars">' + rows.map(([l, v]) =>
    `<div class="r-bar" data-tip="${esc(l)}: ${fmt(v)}" tabindex="0"><span class="truncate font-semibold text-[#221A45]">${esc(l)}</span><i><em style="width:${(v / max) * 100}%;background:${color}"></em></i><strong class="text-[#221A45]">${fmt(v)}</strong></div>`).join('') + '</div>';
}

const table = (head, rows) => rows.length
  ? `<div class="overflow-x-auto"><table class="tk-table min-w-[640px]"><thead><tr>${head.map(h => `<th>${h}</th>`).join('')}</tr></thead><tbody>${rows.map(r => `<tr>${r.map(c => `<td>${c}</td>`).join('')}</tr>`).join('')}</tbody></table></div>`
  : none;

const group = (list, key, val = () => 1) => {
  const m = new Map();
  list.forEach(x => m.set(key(x), (m.get(key(x)) || 0) + val(x)));
  return [...m].sort((a, b) => b[1] - a[1]);
};

function monthly(cur) {
  const keys = [...new Set([...cur.inv, ...cur.exp, ...cur.s].map(x => x.date.slice(0, 7)))].sort();
  if (!keys.length) return none;
  const series = [['المحصّل', C.a, k => sum(cur.inv.filter(i => i.date.startsWith(k)), i => i.paid)]];
  if (!state.th) {
    series.push(['المصروفات + المرتبات', C.b, k => {
      const mSess = cur.s.filter(s => s.date.startsWith(k));
      const mExp = sum(cur.exp.filter(e => e.date.startsWith(k)), e => e.amount);
      const mSal = mSess.length
        ? sum(data.therapists, t => therapistCost(t, mSess)) + (data.employeesMonthlySalary || 0)
        : 0;
      return mExp + mSal;
    }]);
  }
  const vals = keys.map(k => series.map(s => s[2](k)));
  const max = Math.max(1, ...vals.flat());
  const legend = series.map(s => `<span><i style="background:${s[1]}"></i>${s[0]}</span>`).join('');
  const cols = keys.map((k, i) => {
    const mName = MONTHS[+k.slice(5) - 1] + (keys.some(x => x.slice(0, 4) !== k.slice(0, 4)) ? ' ' + k.slice(2, 4) : '');
    return `<div class="r-col">${series.map((s, j) => `<em tabindex="0" data-tip="${mName} - ${s[0]}: ${egp(vals[i][j])}" style="height:${(vals[i][j] / max) * 100}%;background:${s[1]}"></em>`).join('')}<span>${mName}</span></div>`;
  }).join('');
  return `<div class="r-legend">${legend}</div><p class="text-[13px] text-[#55507A]">أعلى قيمة على المقياس: ${egp(max)}</p><div class="overflow-x-auto"><div class="r-cols">${cols}</div></div>
    <details><summary>عرض كجدول</summary>${table(['الشهر', ...series.map(s => s[0])], keys.map((k, i) => [MONTHS[+k.slice(5) - 1] + ' ' + k.slice(0, 4), ...vals[i].map(egp)]))}</details>`;
}

function heatmap(s) {
  if (!s.length) return none;
  const hours = [...new Set(s.map(x => x.hour))].sort((a, b) => a - b);
  const count = (w, h) => s.filter(x => day(x.date).getDay() === w && x.hour === h).length;
  const days = [6, 0, 1, 2, 3, 4];
  const max = Math.max(1, ...days.flatMap(w => hours.map(h => count(w, h))));
  return `<div class="overflow-x-auto"><div class="r-heat" style="grid-template-columns:70px repeat(${hours.length},minmax(46px,1fr))"><span></span>${hours.map(h => `<span class="font-bold text-[#55507A]">${h}:00</span>`).join('')}${days.map(w => `<span class="font-bold text-[#3C1F94]">${DOW[w]}</span>` + hours.map(h => {
    const v = count(w, h), k = v / max;
    return `<b tabindex="0" data-tip="${DOW[w]} ${h}:00 - ${v} جلسة" style="background:rgba(108,67,224,${.08 + k * .92});color:${k > .65 ? '#fff' : '#221A45'}">${v}</b>`;
  }).join('')).join('')}</div></div>`;
}

function aging(inv) {
  const buckets = [['0 - 30 يوم', 0], ['31 - 60 يوم', 0], ['61 - 90 يوم', 0], ['أكثر من 90 يوم', 0]];
  inv.forEach(i => { if (i.total > i.paid) buckets[Math.min(3, Math.max(0, Math.ceil(daysSince(i.date) / 30) - 1))][1] += i.total - i.paid; });
  return buckets;
}

/* ---------- الأقسام ---------- */
function views(cur, prev) {
  const all = data.invoices.filter(i => !state.th || i.th === state.th);
  const debt = sum(all, i => Math.max(0, i.total - i.paid));
  const oldDebt = sum(all.filter(i => daysSince(i.date) > 60), i => Math.max(0, i.total - i.paid));
  const kids = data.children.filter(c => !state.th || c.th === state.th || data.invoices.some(i => i.th === state.th && i.child === c.name));
  const atRisk = kids.filter(c => !c.lastSeen || daysSince(c.lastSeen) > 30);
  const by = st => cur.s.filter(x => x.status === st).length;

  const insights = [];
  if (debt) insights.push(['warn', `ديون قائمة ${egp(debt)}، منها ${pct(oldDebt, debt)} أقدم من 60 يوم.`, 'ابدأ المتابعة بأقدم الفواتير.']);
  if (cur.billed) insights.push([cur.collected / cur.billed < .85 ? 'bad' : 'ok', `نسبة التحصيل ${pct(cur.collected, cur.billed)} من قيمة الفواتير.`, cur.collected / cur.billed < .85 ? 'فكّر في الدفع قبل الجلسة أو نظام الباقات.' : 'التحصيل في وضع جيد.']);
  if (atRisk.length) insights.push(['bad', `${atRisk.length} طفل بدون حضور مسجل من أكثر من 30 يوم.`, 'كلّم أولياء الأمور قبل ما ينقطعوا.']);
  if (cur.s.length) {
    const d = group(cur.s, x => day(x.date).getDay());
    insights.push(['ok', `أزحم يوم ${DOW[d[0][0]]} وأهدى يوم ${DOW[d.at(-1)[0]]}.`, 'وجّه الحجوزات الجديدة للأيام الهادية.']);
    insights.push([by('اعتذار الأخصائي') / cur.s.length > .03 ? 'warn' : 'ok', `اعتذارات الأخصائيين ${pct(by('اعتذار الأخصائي'), cur.s.length)} من الجلسات.`, 'جهّز أخصائي بديل للأيام المتكررة.']);
  } else {
    insights.push(['warn', 'مفيش سجلات حضور جلسات في الفترة دي.', 'سجّل حالة كل جلسة عشان تقارير التشغيل تشتغل.']);
  }
  if (data.notes.pending) insights.push(['bad', `${data.notes.pending} ملاحظة من الأهل لسه من غير رد.`, 'حدد مسؤول ومهلة رد 24 ساعة.']);

  const thRows = data.therapists.filter(t => !state.th || t.name === state.th).map(t => {
    const s = cur.s.filter(x => x.th === t.name), inv = cur.inv.filter(x => x.th === t.name);
    const rev = sum(inv, i => i.paid);
    const cost = therapistCost(t, s);
    return {
      name: t.name,
      n: s.length,
      att: s.filter(x => x.status === 'حضور').length,
      sorry: s.filter(x => x.status === 'اعتذار الأخصائي').length,
      kids: new Set([...s, ...inv].map(x => x.child)).size,
      rev,
      cost
    };
  }).sort((a, b) => b.rev - a.rev);

  const notCompare = !prev;
  const p = prev || {};
  const insightLbl = { ok: '✓ جيد', warn: '! انتبه', bad: '‼ عاجل' };
  return {
    overview: `<div class="r-kpis">
      ${kpi('المحصّل', egp(cur.collected), cur.collected, p.collected)}
      ${kpi('صافي الربح', state.th ? '—' : egp(cur.net), cur.net, state.th ? 0 : p.net, state.th ? 'لا يُحسب لأخصائي واحد' : cur.salaries ? 'المحصّل − المصروفات − المرتبات' : 'لم تُخصم مرتبات: لا توجد جلسات مسجلة')}
      ${kpi('الديون القائمة', egp(debt), 0, 0, 'كل الفترات')}
      ${kpi('الجلسات', num(cur.s.length), cur.s.length, p.s && p.s.length)}
      ${kpi('نسبة الحضور', pct(cur.attended, cur.s.length), 0, 0, notCompare ? '' : 'من كل الجلسات')}
      ${kpi('أطفال محتاجين متابعة', num(atRisk.length), 0, 0, `من ${kids.length} طفل`)}
    </div>
    ${card('أهم الاستنتاجات والإجراءات', '<ul class="r-insights">' + insights.map(i => `<li class="${i[0]}"><strong>${insightLbl[i[0]]}</strong><div>${i[1]}<small>${i[2]}</small></div></li>`).join('') + '</ul>')}
    ${card('الإيراد المحصّل مقابل التكاليف', monthly(cur))}`,

    money: `<div class="r-kpis">
      ${kpi('قيمة الفواتير', egp(cur.billed), cur.billed, p.billed)}
      ${kpi('نسبة التحصيل', pct(cur.collected, cur.billed), 0, 0, `${num(cur.inv.length)} فاتورة`)}
      ${kpi('المصروفات', state.th ? '—' : egp(cur.spent), cur.spent, state.th ? 0 : p.spent, '', true)}
      ${kpi('المرتبات (تقديرية)', egp(cur.salaries), cur.salaries, p.salaries, '', true)}
      ${kpi('متوسط الفاتورة', cur.inv.length ? egp(cur.billed / cur.inv.length) : '—', 0, 0)}
      ${kpi('هامش الربح', state.th ? '—' : pct(cur.net, cur.collected), 0, 0)}
    </div>
    ${card('الإيراد المحصّل مقابل التكاليف', monthly(cur))}
    <div class="r-grid2">
      ${card('أعمار الديون', bars(aging(all), egp, C.b), 'كل الفواتير غير المسددة')}
      ${card('المصروفات حسب البند', state.th ? none : bars(group(cur.exp, e => e.cat, e => e.amount), egp))}
    </div>
    ${card('أكبر المديونين', table(['ولي الأمر', 'المستحق', 'أقدم فاتورة'], group(all.filter(i => i.total > i.paid), i => i.parent, i => i.total - i.paid).slice(0, 8).map(([n, v]) => [esc(n), egp(v), Math.max(...all.filter(i => i.parent === n && i.total > i.paid).map(i => daysSince(i.date))) + ' يوم'])))}`,

    ops: `<div class="r-kpis">
      ${['حضور', 'غياب', 'اعتذار الأهل', 'اعتذار الأخصائي'].map(st => kpi(st, num(by(st)), 0, 0, pct(by(st), cur.s.length) + ' من الجلسات')).join('')}
      ${kpi('قائمة الانتظار', num(data.waiting), 0, 0, 'الآن')}
    </div>
    ${card('خريطة الزحمة: اليوم والساعة', heatmap(cur.s), 'اللون الأغمق يعني جلسات أكتر')}
    <div class="r-grid2">
      ${card('الجلسات حسب النوع', bars(group(cur.s, x => x.type)))}
      ${card('الجلسات حسب الغرفة', bars(group(cur.s, x => x.room)))}
    </div>`,

    team: `${card('أداء الأخصائيين', table(['الأخصائي', 'الأطفال', 'الجلسات', 'الحضور', 'اعتذاراته', 'المحصّل', 'المرتب', 'الهامش'],
        thRows.map(t => [esc(t.name), t.kids, t.n, pct(t.att, t.n), t.sorry, egp(t.rev), egp(t.cost), `<span class="tk-tag ${t.rev >= t.cost ? 'ok' : 'bad'}">${egp(t.rev - t.cost)}</span>`])), 'الهامش = المحصّل من جلساته − مرتبه')}
    <div class="r-grid2">
      ${card('المحصّل لكل أخصائي', bars(thRows.map(t => [t.name, t.rev]), egp))}
      ${card('الجلسات لكل أخصائي', bars(thRows.map(t => [t.name, t.n])))}
    </div>`,

    kids: `<div class="r-kpis">
      ${kpi('إجمالي الأطفال', num(kids.length), 0, 0)}
      ${kpi('حضروا آخر 30 يوم', num(kids.length - atRisk.length), 0, 0, pct(kids.length - atRisk.length, kids.length))}
      ${kpi('متوسط الجلسات للطفل', cur.s.length ? (cur.s.length / new Set(cur.s.map(x => x.child)).size).toFixed(1) : '—', 0, 0, 'في الفترة المختارة')}
    </div>
    <div class="r-grid2">
      ${card('حسب التشخيص', bars(group(kids, c => c.dx)))}
      ${card('حسب النوع', bars(group(kids, c => c.gender)))}
      ${card('حسب العمر', kids.some(c => c.age !== null && c.age !== undefined) ? bars([['3 - 4 سنوات', 0, 4], ['5 - 6 سنوات', 5, 6], ['7 - 8 سنوات', 7, 8], ['9 سنوات فأكثر', 9, 99]].map(([l, a, b]) => [l, kids.filter(c => c.age !== null && c.age >= a && c.age <= b).length])) : '<p class="text-center py-6 text-[#55507A] text-sm">أعمار الأطفال محتاجة مراجعة في السيستم</p>')}
      ${card('أطفال جدد كل شهر', kids.some(c => c.joined != null) ? bars(MONTHS.map((m, i) => [m, kids.filter(c => c.joined === i).length])) : '<p class="text-center py-6 text-[#55507A] text-sm">لا توجد تسجيلات جديدة هذه السنة</p>', 'سنة ' + CUR_YEAR)}
    </div>
    ${card('معرضين للانقطاع', table(['الطفل', 'التشخيص', 'آخر حضور', 'أيام الغياب'], atRisk.map(c => [esc(c.name), esc(c.dx), c.lastSeen || '—', `<span class="tk-tag bad">${c.lastSeen ? daysSince(c.lastSeen) + ' يوم' : 'لم يحضر'}</span>`])), 'أكثر من 30 يوم بدون حضور')}`,

    comms: `<div class="r-kpis">
      ${kpi('كل الملاحظات', num(data.notes.total), 0, 0, 'كل الفترات')}
      ${kpi('تم الرد', num(data.notes.replied), 0, 0, 'نسبة الرد ' + pct(data.notes.replied, data.notes.total))}
      ${kpi('بانتظار الرد', num(data.notes.pending), 0, 0)}
      ${kpi('مصنفة عاجلة', num(data.notes.urgent), 0, 0)}
    </div>
    ${card('حالة الردود', bars([['تم الرد', data.notes.replied], ['بانتظار الرد', data.notes.pending]]))}`
  };
}

const TABS = [['overview', 'نظرة عامة'], ['money', 'المالية'], ['ops', 'التشغيل'], ['team', 'الأخصائيين'], ['kids', 'الأطفال'], ['comms', 'تواصل الأهل']];
const option = (v, label, cur) => `<option value="${esc(v)}"${v === cur ? ' selected' : ''}>${esc(label)}</option>`;

function render() {
  data = state.mode === 'demo' ? demoData() : REAL;
  const [from, to, pf, pt] = range();
  const cur = compute(from, to);
  const before = pf && compute(pf, pt);
  const v = views(cur, before && (before.s.length || before.inv.length) ? before : null);
  root.innerHTML = `
    <div class="tk-head">
      <div>
        <h1>التقارير والتحليلات</h1>
        <p>${from === '0000' ? 'كل الفترات' : 'من ' + from} حتى ${to}</p>
      </div>
      <div class="flex flex-wrap gap-2 r-actions">
        <button type="button" class="tk-btn" id="rAiInsights" style="background:linear-gradient(135deg,#12C2A0,var(--tk-primary));color:#fff" ${state.aiLoading ? 'disabled' : ''}>
          <i class="fa-solid ${state.aiLoading ? 'fa-spinner fa-spin' : 'fa-wand-magic-sparkles'}"></i>
          <span>${state.aiLoading ? 'جاري التحليل...' : 'تحليل ذكي لأداء المركز (AI)'}</span>
        </button>
        <button type="button" class="tk-btn sun" id="rPrint">طباعة / PDF</button>
        <button type="button" class="tk-btn white" id="rCsv">تصدير Excel (CSV)</button>
      </div>
    </div>

    ${(state.aiText || state.aiError) ? `
    <div class="tk-card space-y-3" style="border:2px solid ${state.aiError ? (state.aiQuota ? '#F59E0B' : '#F43F5E') : 'var(--tk-primary-border)'}">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2 font-extrabold text-sm">
          <i class="fa-solid ${state.aiError ? (state.aiQuota ? 'fa-battery-empty text-amber-600' : 'fa-triangle-exclamation text-rose-600') : 'fa-wand-magic-sparkles'}" style="${state.aiError ? '' : 'color:var(--tk-primary)'}"></i>
          <span>${state.aiError ? 'تنبيه الذكاء الاصطناعي' : 'التحليل التنفيذي الذكي (Gemini AI)'}</span>
        </div>
        <div class="flex items-center gap-2">
          ${state.aiMeta ? `<span class="tk-tag font-mono text-[11px]">${esc(state.aiMeta)}</span>` : ''}
          <button type="button" class="tk-btn soft sm" id="rAiClose">إخفاء</button>
        </div>
      </div>
      ${state.aiError
        ? `<div class="text-xs font-bold ${state.aiQuota ? 'text-amber-800' : 'text-rose-700'}">${esc(state.aiError)}</div>`
        : `<div class="text-sm leading-relaxed space-y-1.5">${formatAiMd(state.aiText)}</div>`
      }
    </div>` : ''}

    <div class="flex flex-wrap gap-2.5 items-center r-filters">
      <select class="tk-field" id="rMode" aria-label="مصدر البيانات">
        ${option('real', 'بيانات مركزك الحقيقية', state.mode)}
        ${option('demo', 'بيانات توضيحية (للمعاينة)', state.mode)}
      </select>
      <select class="tk-field" id="rPeriod" aria-label="الفترة">
        ${[['all', 'كل الفترات'], ['month', 'هذا الشهر'], ['quarter', 'آخر ربع'], ['year', 'سنة ' + CUR_YEAR]].map(o => option(o[0], o[1], state.period)).join('')}
      </select>
      <select class="tk-field" id="rTh" aria-label="الأخصائي">
        ${option('', 'كل الأخصائيين', state.th)}
        ${data.therapists.map(t => option(t.name, t.name, state.th)).join('')}
      </select>
    </div>

    ${state.mode === 'demo' ? '<p class="r-demo">⚠ الأرقام دي توضيحية لمعاينة شكل التقرير، ومش أرقام مركزك الحقيقية.</p>' : ''}

    <div class="r-subtabs">
      ${TABS.map(([id, l]) => `<button type="button" data-view="${id}" class="${id === state.view ? 'on' : ''}">${l}</button>`).join('')}
    </div>

    ${TABS.map(([id]) => `<div class="r-view" data-id="${id}"${id === state.view ? '' : ' hidden'}>${v[id]}</div>`).join('')}
  `;
}

function exportCsv() {
  const [from, to] = range();
  const cur = compute(from, to);
  const rows = [
    [state.mode === 'demo' ? 'بيانات توضيحية' : 'بيانات المركز'],
    ['التاريخ', 'الطفل', 'ولي الأمر', 'الأخصائي', 'القيمة', 'المدفوع', 'الباقي'],
    ...cur.inv.map(i => [i.date, i.child, i.parent, i.th, i.total, i.paid, Math.max(0, i.total - i.paid)])
  ];
  const cell = v => `"${String(v).replace(/^[=+\-@]/, "'$&").replace(/"/g, '""')}"`;
  const a = document.createElement('a');
  a.href = URL.createObjectURL(new Blob(['\ufeff' + rows.map(r => r.map(cell).join(',')).join('\n')], { type: 'text/csv;charset=utf-8' }));
  a.download = `report-${TODAY}.csv`;
  a.click();
}

root.addEventListener('change', e => {
  if (e.target.id === 'rMode') { state.mode = e.target.value; state.th = ''; }
  else if (e.target.id === 'rPeriod') state.period = e.target.value;
  else if (e.target.id === 'rTh') state.th = e.target.value;
  else return;
  render();
});

function formatAiMd(raw) {
  const s = esc(raw || '').replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
  return s.split('\n').map(l => {
    const t = l.trim();
    if (!t) return '<div style="height:6px"></div>';
    if (/^[-*•]\s+/.test(t)) return '<div style="padding-right:14px">• ' + t.replace(/^[-*•]\s+/, '') + '</div>';
    return '<div>' + t + '</div>';
  }).join('');
}

async function runAiReportInsights() {
  if (state.aiLoading) return;
  state.aiLoading = true;
  state.aiError = '';
  state.aiQuota = false;
  render();
  try {
    const res = await fetch('{{ route('ai.reports.insights') }}', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
      },
      body: JSON.stringify({ period: state.period })
    });
    const json = await res.json();
    if (!res.ok || !json.ok) {
      state.aiError = json.message || 'تعذر إنشاء التحليل الذكي حالياً.';
      state.aiQuota = !!json.quota_exhausted;
      state.aiText = '';
    } else {
      state.aiText = json.insights || '';
      state.aiMeta = (json.switched_from ? ('تبديل تلقائي إلى ' + json.model_used) : (json.model_used || '')) + (json.tokens ? (' • ' + json.tokens + ' توكن') : '');
    }
  } catch (err) {
    state.aiError = 'تعذر الاتصال بالخادم لتوليد التحليل.';
  } finally {
    state.aiLoading = false;
    render();
  }
}

root.addEventListener('click', e => {
  const aiBtn = e.target.closest && e.target.closest('#rAiInsights');
  if (aiBtn) { runAiReportInsights(); return; }
  if (e.target.id === 'rAiClose') { state.aiText = ''; state.aiError = ''; render(); return; }
  if (e.target.id === 'rPrint') window.print();
  if (e.target.id === 'rCsv') exportCsv();
  const view = e.target.dataset.view;
  if (view) {
    state.view = view;
    root.querySelectorAll('.r-view').forEach(x => (x.hidden = x.dataset.id !== view));
    root.querySelectorAll('[data-view]').forEach(x => x.classList.toggle('on', x.dataset.view === view));
  }
});

const tip = document.body.appendChild(Object.assign(document.createElement('div'), { className: 'r-tip', hidden: true }));
const show = e => {
  const t = e.target.closest && e.target.closest('[data-tip]');
  tip.hidden = !t;
  if (!t) return;
  tip.textContent = t.dataset.tip;
  const r = t.getBoundingClientRect();
  tip.style.left = Math.max(8, Math.min(innerWidth - tip.offsetWidth - 8, r.left + r.width / 2 - tip.offsetWidth / 2)) + 'px';
  tip.style.top = Math.max(8, r.top - tip.offsetHeight - 8) + 'px';
};
root.addEventListener('mouseover', show);
root.addEventListener('focusin', show);
root.addEventListener('mouseleave', () => (tip.hidden = true));
root.addEventListener('focusout', () => (tip.hidden = true));
addEventListener('scroll', () => (tip.hidden = true));

render();
})();
</script>
@endpush
@endsection
