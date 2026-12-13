@extends('layouts.app')

@section('title', 'تسجيل طفل جديد')

@push('styles')
<style>
    .ch-idstrip {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
        align-items: center;
        background: var(--tk-card);
        border-radius: 26px;
        padding: 20px 24px;
    }
    .ch-photo {
        position: relative;
        flex: none;
        width: 104px;
        height: 104px;
        border-radius: 50%;
        background: var(--tk-primary-soft);
        border: 3px dashed var(--tk-primary-border);
        display: grid;
        place-items: center;
        overflow: hidden;
        cursor: pointer;
        color: var(--tk-primary-ink);
        font-size: 13px;
        font-weight: 700;
        text-align: center;
        line-height: 1.4;
        transition: border-color .18s ease, transform .15s ease;
    }
    .ch-photo:hover { border-color: var(--tk-primary); transform: scale(1.03); }
    .ch-photo input { display: none; }
    .ch-photo img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }

    .ch-sec {
        background: var(--tk-card);
        border-radius: 26px;
        padding: 22px 24px;
        display: flex;
        flex-direction: column;
        gap: 18px;
    }
    .ch-sec-h { display: flex; align-items: center; gap: 12px; }
    .ch-sec-h h2 { font-size: 20px; font-weight: 800; color: var(--tk-ink); margin: 0; }
    .ch-sec-h p { font-size: 13px; color: var(--tk-muted); margin: 0; }
    .ch-num {
        flex: none;
        width: 40px;
        height: 40px;
        border-radius: 14px;
        display: grid;
        place-items: center;
        font-weight: 800;
        font-size: 18px;
        background: var(--tk-accent);
        color: #3A2500;
    }
    .ch-sec.s2 .ch-num { background: #7CD4FF; color: #052F47; }
    .ch-sec.s3 .ch-num { background: #5EE0B5; color: #043526; }

    .ch-fg { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; }
    .ch-f { display: flex; flex-direction: column; gap: 6px; font-weight: 700; font-size: 14px; min-width: 0; color: var(--tk-ink); }
    .ch-f.full { grid-column: 1 / -1; }
    .ch-req::after { content: " *"; color: #D9361F; }
    .ch-ltr { direction: ltr; text-align: right; }
    .ch-f .tk-field { width: 100%; }
    .ch-f .tk-field[readonly] { background: var(--tk-primary-soft); font-family: monospace; font-weight: 800; color: var(--tk-primary-ink); }

    .ch-seg { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .ch-seg label {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-height: 44px;
        border: 2px solid var(--tk-primary-border);
        border-radius: 16px;
        background: var(--tk-input-bg);
        cursor: pointer;
        font-weight: 700;
        color: var(--tk-primary-ink);
        transition: all .15s ease;
    }
    .ch-seg input { position: absolute; opacity: 0; pointer-events: none; }
    .ch-seg label:has(input:checked) { background: var(--tk-primary); border-color: var(--tk-primary); color: #FFFFFF; }
    .ch-hint { color: var(--tk-primary-ink); font-size: 12.5px; font-weight: 700; min-height: 18px; }

    .ch-dxbox {
        background: var(--tk-card-alt);
        border: 2px dashed var(--tk-primary-border);
        border-radius: 22px;
        padding: 16px;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .ch-dxbox.off .ch-dxrow,
    .ch-dxbox.off .ch-add-dx { opacity: 0.42; pointer-events: none; }
    .ch-dxtop { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; }
    .ch-dxrow { display: flex; gap: 8px; align-items: center; }
    .ch-dxrow .tk-field { flex: 1; }
    .ch-dxrow .tk-tag { flex: none; min-width: 34px; justify-content: center; }

    .ch-chk {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #FFE9B0;
        color: #4A3000;
        border-radius: 99px;
        padding: 6px 16px;
        font-weight: 700;
        font-size: 13.5px;
        cursor: pointer;
    }
    .ch-chk input { accent-color: var(--tk-primary); width: 17px; height: 17px; }
    html[data-theme="dark"] .ch-chk { background: #4A3712; color: #FFE394; }

    .ch-savebar {
        position: sticky;
        bottom: 12px;
        z-index: 15;
        display: flex;
        flex-wrap: wrap;
        gap: 14px;
        align-items: center;
        background: var(--tk-deep);
        color: #FFFFFF;
        border-radius: 99px;
        padding: 10px 14px 10px 22px;
        box-shadow: 0 12px 28px rgba(0, 0, 0, 0.28);
    }
    .ch-savebar .pg { flex: 1 1 220px; display: flex; flex-direction: column; gap: 6px; font-size: 13px; font-weight: 700; }
    .ch-prog { height: 10px; background: rgba(255, 255, 255, 0.18); border-radius: 99px; overflow: hidden; }
    .ch-prog i { display: block; height: 100%; width: 0; background: #5EE0B5; border-radius: 99px; transition: width .25s ease; }
    .ch-savebar .tk-btn.cancel { background: rgba(255, 255, 255, 0.16); color: #FFFFFF; }
    @media (max-width: 640px) { .ch-savebar { border-radius: 26px; padding: 14px; } }
</style>
@endpush

@section('content')
@php
    $oldDiagnoses = old('diagnoses');
    if (!is_array($oldDiagnoses) || empty($oldDiagnoses)) {
        $oldDiagnoses = [''];
    }
@endphp

<div class="space-y-5" x-data="{
    gender: @js(old('gender', 'male')),
    photoPreview: null,
    noDiagnosis: false,
    diagnoses: @js(array_values($oldDiagnoses)),
    medFileName: '',
    nameVal: @js(old('name', '')),
    dobVal: @js(old('birth_date', '')),
    parentVal: @js(old('parent_name', '')),
    phoneVal: @js(old('phone', '')),
    catVal: @js(old('diagnosis_category', $diagnoses[0] ?? '')),
    ageHint() {
        if (!this.dobVal) return '';
        const d = new Date(this.dobVal + 'T12:00:00');
        const now = new Date();
        let m = (now.getFullYear() - d.getFullYear()) * 12 + now.getMonth() - d.getMonth();
        if (now.getDate() < d.getDate()) m--;
        if (isNaN(m) || m < 0) return '';
        const y = Math.floor(m / 12), r = m % 12, p = [];
        if (y) p.push(y === 1 ? 'سنة' : y === 2 ? 'سنتان' : y + (y <= 10 ? ' سنوات' : ' سنة'));
        if (r) p.push(r === 1 ? 'شهر' : r === 2 ? 'شهران' : r + (r <= 10 ? ' شهور' : ' شهراً'));
        return 'العمر الحالي: ' + (p.join(' و ') || 'أقل من شهر');
    },
    completedCount() {
        let c = 0;
        if (this.nameVal.trim()) c++;
        if (this.dobVal.trim()) c++;
        if (this.parentVal.trim()) c++;
        if (this.phoneVal.trim().length >= 8) c++;
        if (this.catVal.trim()) c++;
        return c;
    },
    addDiagnosis() {
        this.diagnoses.push('');
    },
    removeDiagnosis(idx) {
        if (this.diagnoses.length > 1) {
            this.diagnoses.splice(idx, 1);
        } else {
            this.diagnoses[0] = '';
        }
    },
    previewImage(e) {
        const file = e.target.files[0];
        if (file) this.photoPreview = URL.createObjectURL(file);
    }
}">

    <!-- الترويسة -->
    <div class="tk-head">
        <div>
            <h1>تسجيل وفتح ملف طفل جديد</h1>
            <p>البيانات الشخصية والطبية، ودكتور المخ والأعصاب، واختبارات الذكاء والأدوية</p>
        </div>
        <a href="{{ route('children.index') }}" class="tk-btn white">
            <i class="fa-solid fa-arrow-right text-xs"></i>
            <span>العودة لقائمة الأطفال</span>
        </a>
    </div>

    <!-- رسائل الأخطاء -->
    @if($errors->any())
    <div class="tk-card border-2 border-rose-300" style="background: #FFF1F2;">
        <p class="font-extrabold text-rose-800 text-sm flex items-center gap-2">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span>يرجى مراجعة الحقول التالية:</span>
        </p>
        <ul class="list-disc pr-5 text-xs font-bold text-rose-700 space-y-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form action="{{ route('children.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
        @csrf

        <!-- شريط الصورة والكود وحالة الملف -->
        <div class="ch-idstrip">
            <label class="ch-photo" title="رفع صورة الطفل">
                <input type="file" name="photo" accept="image/*" @change="previewImage">
                <span x-show="!photoPreview">+ صورة<br>الطفل</span>
                <img x-show="photoPreview" :src="photoPreview" alt="صورة الطفل" x-cloak>
            </label>

            <div class="flex-1 min-w-[200px]">
                <h2 class="text-lg font-extrabold" style="color: var(--tk-ink);">الصورة الشخصية</h2>
                <p class="text-xs" style="color: var(--tk-muted);">التقط صورة من الكاميرا أو ارفع صورة واضحة للطفل (JPG / PNG / WEBP)</p>
            </div>

            <div class="flex flex-wrap gap-3.5 flex-[2_1_360px]">
                <label class="ch-f flex-1 min-w-[160px]">
                    <span>كود الطفل (تلقائي)</span>
                    <input type="text" name="code" value="{{ $nextCode }}" readonly class="tk-field ch-ltr">
                </label>

                <label class="ch-f flex-1 min-w-[180px]">
                    <span>حالة الملف</span>
                    <select name="status" class="tk-field">
                        <option value="active" @selected(old('status', 'active') === 'active')>نشط في الخطة التأهيلية</option>
                        <option value="on_hold" @selected(old('status') === 'on_hold')>معلق / قائمة انتظار</option>
                        <option value="discharged" @selected(old('status') === 'discharged')>منتهي / متخرج</option>
                    </select>
                </label>
            </div>
        </div>

        <!-- 1. البيانات الشخصية والعمر -->
        <div class="ch-sec">
            <div class="ch-sec-h">
                <span class="ch-num">1</span>
                <div>
                    <h2>البيانات الشخصية والعمر</h2>
                    <p>العمر الزمني والعقلي وعنوان السكن</p>
                </div>
            </div>

            <div class="ch-fg">
                <label class="ch-f full">
                    <span class="ch-req">الاسم الرباعي للطفل</span>
                    <input type="text" name="name" x-model="nameVal" required placeholder="مثال: سيف الدين محمود السعدني" class="tk-field">
                </label>

                <div class="ch-f">
                    <span class="ch-req">النوع (الجنس)</span>
                    <div class="ch-seg">
                        <label>
                            <input type="radio" name="gender" value="male" x-model="gender">
                            <i class="fa-solid fa-mars text-xs"></i>
                            <span>ذكر</span>
                        </label>
                        <label>
                            <input type="radio" name="gender" value="female" x-model="gender">
                            <i class="fa-solid fa-venus text-xs"></i>
                            <span>أنثى</span>
                        </label>
                    </div>
                </div>

                <label class="ch-f">
                    <span class="ch-req">تاريخ الميلاد (العمر الزمني)</span>
                    <input type="date" name="birth_date" x-model="dobVal" max="{{ date('Y-m-d') }}" required class="tk-field">
                    <span class="ch-hint" x-text="ageHint()"></span>
                </label>

                <label class="ch-f">
                    <span>العمر العقلي / اللغوي (إن وجد)</span>
                    <input type="text" name="mental_age" value="{{ old('mental_age') }}" placeholder="مثال: 3 سنوات ونصف أو 40 شهر" class="tk-field">
                </label>

                <label class="ch-f full">
                    <span>عنوان السكن والمنطقة</span>
                    <input type="text" name="address" value="{{ old('address') }}" placeholder="مثال: مدينة نصر - الحي السابع - شارع الطيران" class="tk-field">
                </label>
            </div>
        </div>

        <!-- 2. بيانات ولي الأمر والتواصل -->
        <div class="ch-sec s2">
            <div class="ch-sec-h">
                <span class="ch-num">2</span>
                <div>
                    <h2>بيانات ولي الأمر والتواصل</h2>
                    <p>الواتساب هو وسيلة التذكير بمواعيد الجلسات وإرسال الملخصات</p>
                </div>
            </div>

            <div class="ch-fg">
                <label class="ch-f">
                    <span class="ch-req">اسم ولي الأمر</span>
                    <input type="text" name="parent_name" x-model="parentVal" required placeholder="الاسم الكامل" class="tk-field">
                </label>

                <label class="ch-f">
                    <span class="ch-req">صلة القرابة</span>
                    <select name="parent_relation" class="tk-field">
                        <option value="الأب" @selected(old('parent_relation', 'الأب') === 'الأب')>الأب</option>
                        <option value="الأم" @selected(old('parent_relation') === 'الأم')>الأم</option>
                        <option value="الجد" @selected(old('parent_relation') === 'الجد')>الجد</option>
                        <option value="الجدة" @selected(old('parent_relation') === 'الجدة')>الجدة</option>
                        <option value="الوصي / ولي الأمر" @selected(old('parent_relation') === 'الوصي / ولي الأمر')>الوصي / ولي الأمر</option>
                    </select>
                </label>

                <label class="ch-f">
                    <span class="ch-req">رقم هاتف ولي الأمر (الواتساب)</span>
                    <input type="tel" name="phone" x-model="phoneVal" inputmode="numeric" required placeholder="01012345678" class="tk-field ch-ltr font-mono">
                </label>

                <label class="ch-f">
                    <span>رقم هاتف إضافي (للطوارئ)</span>
                    <input type="tel" name="emergency_phone" value="{{ old('emergency_phone') }}" inputmode="numeric" placeholder="رقم آخر أو هاتف المنزل" class="tk-field ch-ltr font-mono">
                </label>
            </div>
        </div>

        <!-- 3. التشخيص الطبي وسطور التشخيصات المستقلة -->
        <div class="ch-sec s3">
            <div class="ch-sec-h">
                <span class="ch-num">3</span>
                <div>
                    <h2>التشخيص الطبي وسطور التشخيصات المستقلة</h2>
                    <p>أضف كل تشخيص أو اضطراب في سطر مستقل لتسهيل المتابعة وخطة العلاج</p>
                </div>
            </div>

            <div class="ch-fg">
                <label class="ch-f">
                    <span class="ch-req">تصنيف الحالة الرئيسي</span>
                    <select name="diagnosis_category" x-model="catVal" required class="tk-field">
                        <option value="">اختر التصنيف</option>
                        @foreach($diagnoses as $label)
                            <option value="{{ $label }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="ch-f">
                    <span>الأخصائي المعالج المتابع بالمركز</span>
                    <select name="main_specialist" class="tk-field">
                        <option value="">-- لم يتم تعيين أخصائي بعد --</option>
                        @foreach($specialists as $spec)
                            <option value="{{ $spec }}" @selected(old('main_specialist') === $spec)>{{ $spec }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <!-- سطور التشخيصات الديناميكية -->
            <div class="ch-dxbox" :class="{ 'off': noDiagnosis }">
                <div class="ch-dxtop">
                    <strong class="text-sm" style="color: var(--tk-ink);">سطور التشخيصات الطبية والتأهيلية</strong>
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="ch-chk">
                            <input type="checkbox" x-model="noDiagnosis">
                            <span>لم يتم التشخيص بعد</span>
                        </label>
                        <button type="button" @click="addDiagnosis()" class="tk-btn sm ch-add-dx">
                            <i class="fa-solid fa-plus text-xs"></i>
                            <span>إضافة سطر تشخيص</span>
                        </button>
                    </div>
                </div>

                <template x-if="noDiagnosis">
                    <input type="hidden" name="diagnoses[]" value="لم يتم التشخيص بعد">
                </template>

                <div class="space-y-2.5">
                    <template x-for="(item, index) in diagnoses" :key="index">
                        <div class="ch-dxrow">
                            <span class="tk-tag" x-text="index + 1"></span>
                            <input type="text"
                                   :name="noDiagnosis ? '' : 'diagnoses[]'"
                                   x-model="diagnoses[index]"
                                   :required="!noDiagnosis"
                                   :disabled="noDiagnosis"
                                   :placeholder="'مثال: ' + (index === 0 ? 'طيف توحد (ASD) خفيف إلى متوسط' : (index === 1 ? 'تأخر نمو لغوي تعبيري واستقبالي' : 'اضطراب معالجة حسية وتشتت انتباه'))"
                                   class="tk-field">
                            <button type="button" @click="removeDiagnosis(index)" class="tk-btn red sm" title="حذف السطر">حذف</button>
                        </div>
                    </template>
                </div>
            </div>

            <div class="ch-fg">
                <label class="ch-f full">
                    <span>دكتور المخ والأعصاب المتابع (إن وجد)</span>
                    <input type="text" name="neurologist_name" value="{{ old('neurologist_name') }}" placeholder="مثال: د. مجدي يوسف - استشاري مخ وأعصاب أطفال" class="tk-field">
                </label>

                <label class="ch-f full">
                    <span>اختبارات ومقاييس الذكاء السابقة (IQ Assessments)</span>
                    <textarea name="iq_tests_history" rows="3" placeholder="مثال: تم عمل مقياس ستانفورد بينيه (الدرجة 82)، مقياس جيليام للتوحد (درجة احتمال خفيف)، اختبار اللغة المعرب..." class="tk-field">{{ old('iq_tests_history') }}</textarea>
                </label>

                <div class="ch-f full space-y-2">
                    <label class="ch-f">
                        <span>الأدوية والعلاجات التي يتناولها بانتظام (إن وجدت)</span>
                        <textarea name="current_medications" rows="2" placeholder="مثال: كونسيرتا 18 مجم صباحاً، مكمل أوميجا 3، فيتامين د..." class="tk-field">{{ old('current_medications') }}</textarea>
                    </label>
                    <div>
                        <label class="tk-btn soft sm cursor-pointer">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                            <span x-text="medFileName || 'إرفاق صورة روشتة أو علاج'"></span>
                            <input type="file" name="medications_image" accept="image/*" class="hidden" @change="medFileName = $event.target.files[0] ? $event.target.files[0].name : ''">
                        </label>
                    </div>
                </div>

                <label class="ch-f">
                    <span>أجهزة مساعدة مستخدمة</span>
                    <input type="text" name="assistive_devices" value="{{ old('assistive_devices') }}" placeholder="مثال: قوقعة إلكترونية، سماعة طبية، نظارة" class="tk-field">
                </label>

                <label class="ch-f">
                    <span>التاريخ المرضي وملاحظات الحمل والولادة</span>
                    <input type="text" name="medical_notes" value="{{ old('medical_notes') }}" placeholder="نقص أكسجين عند الولادة، عمليات جراحية، إلخ" class="tk-field">
                </label>
            </div>
        </div>

        <!-- شريط الحفظ العائم ومؤشر اكتمال البيانات -->
        <div class="ch-savebar">
            <div class="pg">
                <span x-text="'اكتمل ' + completedCount() + ' من 5 بيانات أساسية'"></span>
                <div class="ch-prog"><i :style="'width:' + (completedCount() / 5 * 100) + '%'"></i></div>
            </div>
            <a href="{{ route('children.index') }}" class="tk-btn cancel">إلغاء</a>
            <button type="submit" class="tk-btn sun">
                <i class="fa-solid fa-check"></i>
                <span>حفظ وفتح الملف</span>
            </button>
        </div>
    </form>

</div>
@endsection
