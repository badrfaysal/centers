<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\ChildTest;
use App\Models\Invoice;
use App\Models\SessionSchedule;
use App\Models\TherapySession;
use App\Services\AiDataTools;
use App\Services\AiQuotaExceededException;
use App\Services\GeminiAIService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

class AiController extends Controller
{
    public function __construct(protected GeminiAIService $ai)
    {
    }

    private function checkRateLimit(Request $request, string $bucket, int $maxPerMinute = 20): ?\Illuminate\Http\JsonResponse
    {
        $key = 'ai:' . $bucket . ':' . (Auth::id() ?? $request->ip());
        if (RateLimiter::tooManyAttempts($key, $maxPerMinute)) {
            $sec = RateLimiter::availableIn($key);
            return response()->json([
                'ok'              => false,
                'quota_exhausted' => true,
                'message'         => "تم إرسال طلبات كثيرة بسرعة. يرجى الانتظار {$sec} ثانية ثم المحاولة مجدداً.",
            ], 429);
        }
        RateLimiter::hit($key, 60);
        return null;
    }

    private function handleAiException(\Throwable $e): \Illuminate\Http\JsonResponse
    {
        if ($e instanceof AiQuotaExceededException) {
            return response()->json([
                'ok'              => false,
                'quota_exhausted' => true,
                'tried_models'    => $e->triedModels,
                'message'         => $e->getMessage(),
            ], 429);
        }

        return response()->json([
            'ok'      => false,
            'message' => $e->getMessage() ?: 'حدث خطأ أثناء الاتصال بالذكاء الاصطناعي.',
        ], 422);
    }

    /**
     * 1. اختبار الاتصال من شاشة الإعدادات (للأدمن فقط).
     */
    public function testConnection(Request $request)
    {
        $request->validate([
            'api_key' => 'nullable|string|max:255',
            'model'   => 'nullable|string|max:80',
        ]);

        try {
            $customKey = trim((string) $request->input('api_key', ''));
            $customModel = trim((string) $request->input('model', ''));
            $result = $this->ai->testConnection(
                $customKey !== '' ? $customKey : null,
                $customModel !== '' ? $customModel : null
            );

            $msg = "تم الاتصال بنجاح بموديل {$result['model_used']} خلال {$result['latency_ms']} مللي ثانية!";
            if (!empty($result['switched_from'])) {
                $msg .= " (تم التبديل تلقائياً من {$result['switched_from']})";
            }

            return response()->json([
                'ok'      => true,
                'message' => $msg,
                'result'  => $result,
            ]);
        } catch (\Throwable $e) {
            return $this->handleAiException($e);
        }
    }

    /**
     * 2. شات بوت الإدارة الذكي (يسأل أي سؤال حي في النظام — نص أو صوت + أدوات قاعدة البيانات الحقيقية).
     */
    public function adminChat(Request $request)
    {
        if ($rl = $this->checkRateLimit($request, 'admin_chat', 25)) {
            return $rl;
        }
        if (!$this->ai->isFeatureEnabled('ai_feature_admin_chat')) {
            return response()->json([
                'ok'      => false,
                'message' => 'المساعد الذكي للإدارة غير مفعّل حالياً. يرجى إدخال مفتاح Gemini API وتفعيله من شاشة الإعدادات.',
            ], 403);
        }

        $request->validate([
            'message' => 'nullable|string|max:2500',
            'history' => 'nullable',
            'audio'   => 'nullable|file|max:12288',
        ]);

        $message = trim((string) $request->input('message', ''));
        $history = $request->input('history', []);
        if (is_string($history)) {
            $history = json_decode($history, true) ?: [];
        }

        $parts = [];
        if ($request->hasFile('audio')) {
            $file = $request->file('audio');
            $mime = $file->getMimeType() ?: 'audio/webm';
            if (str_contains($mime, 'video/webm')) {
                $mime = 'audio/webm';
            }
            $parts[] = [
                'type'      => 'audio',
                'data'      => base64_encode(file_get_contents($file->getRealPath())),
                'mime_type' => $mime,
            ];
            $parts[] = [
                'type' => 'text',
                'text' => $message !== '' ? $message : 'استمع لسؤال المدير في هذا التسجيل الصوتي وأجب عليه بدقة من بيانات النظام باستخدام الأدوات المتاحة.',
            ];
        } elseif ($message !== '') {
            $parts[] = ['type' => 'text', 'text' => $message];
        } else {
            return response()->json(['ok' => false, 'message' => 'يرجى كتابة سؤال أو تسجيل رسالة صوتية.'], 422);
        }

        $centerName = SettingController::getSettings()['center_name'] ?? 'مركز التخاطب';
        $today = today()->toDateString();
        $dayName = ['Saturday' => 'السبت', 'Sunday' => 'الأحد', 'Monday' => 'الإثنين', 'Tuesday' => 'الثلاثاء', 'Wednesday' => 'الأربعاء', 'Thursday' => 'الخميس', 'Friday' => 'الجمعة'][now()->format('l')] ?? '';
        $weekStart = now()->startOfWeek(\Carbon\Carbon::SATURDAY)->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();

        $systemInstruction = <<<PROMPT
أنت "المساعد الذكي لإدارة {$centerName}" — محلل عمليات وماليات ذكي لمركز تخاطب وتأهيل أطفال.
التاريخ اليوم: {$today} ({$dayName}). بداية هذا الأسبوع: {$weekStart}. بداية هذا الشهر: {$monthStart}.

قواعد صارمة:
1. استخدم الأدوات (Tools) المتاحة دائماً لجلب الأرقام والأسماء الحقيقية من قاعدة البيانات — لا تخمّن أو تؤلف أي رقم أو اسم طفل أو موعد أبداً!
2. أجب بالعربية الواضحة والمختصرة والودودة، مع تنظيم الإجابة بنقاط وجداول خفيفة عند الحاجة (Markdown).
3. عند سؤال المدير عن "القاعة فاضية امتى" اعرض المواعيد المحجوزة بوضوح ثم اذكر الفترات الفاضية بدقة.
4. عند سؤال المدير عن "النهارده" مرّر تاريخ {$today}، و"الأسبوع ده" مرّر من {$weekStart} إلى {$today}، و"الشهر ده" مرّر من {$monthStart} إلى {$today}.
5. إذا لم توجد بيانات في الفترة المطلوبة، قل ذلك بوضوح وهدوء بدون اختلاق.
PROMPT;

        try {
            $res = $this->ai->chatWithTools(
                is_array($history) ? $history : [],
                $parts,
                $systemInstruction,
                AiDataTools::adminToolDeclarations(),
                fn (string $name, array $args) => AiDataTools::executeAdminTool($name, $args)
            );

            return response()->json([
                'ok'            => true,
                'reply'         => $res['text'],
                'model_used'    => $res['model_used'],
                'switched_from' => $res['switched_from'],
                'tokens'        => $res['tokens'],
                'tools_used'    => $res['tools_used'],
            ]);
        } catch (\Throwable $e) {
            return $this->handleAiException($e);
        }
    }

    /**
     * 3. مساعد الأخصائي الصوتي الذكي: يستمع للتسجيل الصوتي (أو النص السريع) ويملأ فورم تسجيل الجلسة تلقائياً!
     */
    public function parseSpecialistSession(Request $request)
    {
        if ($rl = $this->checkRateLimit($request, 'specialist_voice', 20)) {
            return $rl;
        }
        if (!$this->ai->isFeatureEnabled('ai_feature_specialist_voice')) {
            return response()->json([
                'ok'      => false,
                'message' => 'ميزة تسجيل الجلسة بالذكاء الاصطناعي غير مفعّلة. يرجى تفعيلها من شاشة الإعدادات.',
            ], 403);
        }

        $request->validate([
            'audio'             => 'nullable|file|max:15360',
            'quick_notes'       => 'nullable|string|max:3000',
            'selected_child_id' => 'nullable|integer',
        ]);

        $quickNotes = trim((string) $request->input('quick_notes', ''));
        if (!$request->hasFile('audio') && $quickNotes === '') {
            return response()->json(['ok' => false, 'message' => 'يرجى تسجيل رسالة صوتية أو كتابة ملاحظات سريعة أولاً.'], 422);
        }

        $children = Child::where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'birth_date', 'diagnoses', 'diagnosis_category']);
        $rooms = SettingController::getDropdownList('rooms');
        $sessionTypes = SettingController::getDropdownList('session_types');
        $allowedMoods = [
            'ممتاز ومتعاون ومتحمس',
            'متوسط / تشتت انتباه متكرر',
            'مقاوم / بكاء وعناد',
            'نشاط حركي زائد / تفريغ حسي',
        ];

        $childrenRef = $children->map(fn ($c) => "ID={$c->id} | {$c->name} ({$c->code})")->implode("\n");
        $roomsRef = implode(' ، ', $rooms);
        $typesRef = implode(' ، ', $sessionTypes);
        $moodsRef = implode(' | ', $allowedMoods);
        $today = today()->toDateString();

        $selectedChildHint = '';
        if ($request->filled('selected_child_id')) {
            $sc = $children->firstWhere('id', (int) $request->selected_child_id);
            if ($sc) {
                $selectedChildHint = "الطفل المختار حالياً في الشاشة: ID={$sc->id} ({$sc->name}) — استخدمه إذا لم يذكر الأخصائي اسم طفل آخر صراحة.";
            }
        }

        $systemInstruction = <<<PROMPT
أنت مساعد إكلينيكي ذكي متخصص في التخاطب وتنمية المهارات والتأهيل الشامل (تفهم اللهجة المصرية والعربية الفصحى بطلاقة).
مهمتك: استخراج بيانات جلسة تأهيلية كاملة من التسجيل الصوتي أو الملاحظات السريعة للأخصائي، وتحويلها إلى JSON منظم يملأ استمارة تسجيل الجلسة مباشرة.

التاريخ اليوم: {$today}
{$selectedChildHint}

قائمة الأطفال المسجلين بالمركز (اختر child_id الأقرب للاسم المذكور بدقة، أو 0 إذا لم يتطابق أي طفل):
{$childrenRef}

القاعات المتاحة (اختر الأقرب من هذه القائمة):
{$roomsRef}

أنواع الجلسات المتاحة (اختر الأقرب من هذه القائمة):
{$typesRef}

قائمة المزاج المسموحة (يجب أن تكون القيمة بالضبط واحدة من هذه الأربع):
{$moodsRef}

قواعد الإخراج:
- اكتب `clinical_notes` كتقرير إكلينيكي احترافي ومنسّق بالعربية الواضحة اعتماداً على ما قاله الأخصائي بدون اختراع أعراض غير مذكورة.
- استخرج `goals` مع نسبة الإنجاز المقربة لأقرب قيمة من (0, 25, 50, 75, 100) لكل هدف ذكره الأخصائي.
- اكتب `home_exercise` كتمرين منزلي واضح وعملي للأهل (إن ذكره الأخصائي فصِغه بوضوح، وإن لم يذكره فاقترح تمريناً عملياً قصيراً يناسب الأهداف المذكورة).
- اكتب `parent_whatsapp_summary` رسالة قصيرة ودودة ومطمئنة لولي الأمر بلغة بسيطة.
- اكتب `transcript` ما فهمته من كلام الأخصائي باختصار.
PROMPT;

        $parts = [];
        if ($request->hasFile('audio')) {
            $file = $request->file('audio');
            $mime = $file->getMimeType() ?: 'audio/webm';
            if (str_contains($mime, 'video/webm')) {
                $mime = 'audio/webm';
            }
            $parts[] = [
                'type'      => 'audio',
                'data'      => base64_encode(file_get_contents($file->getRealPath())),
                'mime_type' => $mime,
            ];
            $parts[] = [
                'type' => 'text',
                'text' => $quickNotes !== ''
                    ? "استمع لتسجيل الأخصائي الصوتي مع أخذ هذه الملاحظة الإضافية بالاعتبار: {$quickNotes}. استخرج كل بيانات الجلسة بصيغة JSON."
                    : 'استمع لتسجيل الأخصائي الصوتي بدقة واستخرج منه كل بيانات الجلسة لملء الاستمارة بصيغة JSON.',
            ];
        } else {
            $parts[] = [
                'type' => 'text',
                'text' => "ملاحظات الأخصائي السريعة:\n{$quickNotes}\n\nاستخرج وصِغ كل بيانات الجلسة لملء الاستمارة بصيغة JSON.",
            ];
        }

        $schema = [
            'type'       => 'object',
            'properties' => [
                'transcript'              => ['type' => 'string'],
                'child_id'                => ['type' => 'integer'],
                'child_name_matched'      => ['type' => 'string'],
                'session_date'            => ['type' => 'string'],
                'session_time'            => ['type' => 'string'],
                'room_name'               => ['type' => 'string'],
                'session_type'            => ['type' => 'string'],
                'child_mood'              => ['type' => 'string', 'enum' => $allowedMoods],
                'goals'                   => [
                    'type'  => 'array',
                    'items' => [
                        'type'       => 'object',
                        'properties' => [
                            'text'       => ['type' => 'string'],
                            'percentage' => ['type' => 'integer'],
                        ],
                        'required'   => ['text', 'percentage'],
                    ],
                ],
                'clinical_notes'          => ['type' => 'string'],
                'home_exercise'           => ['type' => 'string'],
                'parent_whatsapp_summary' => ['type' => 'string'],
            ],
            'required'   => ['clinical_notes', 'child_mood', 'goals', 'home_exercise'],
        ];

        try {
            $res = $this->ai->generate($parts, $systemInstruction, $schema, null, 0.25);
            $parsed = json_decode($res['text'], true);
            if (!is_array($parsed)) {
                // Strip possible markdown code fences if fallback model wrapped JSON
                $clean = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($res['text']));
                $parsed = json_decode($clean, true);
            }
            if (!is_array($parsed)) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'لم يتمكن الذكاء الاصطناعي من تحليل الصوت بوضوح، يرجى المحاولة بصوت أوضح.',
                ], 422);
            }

            // Clamp goal percentages to valid UI steps (0, 25, 50, 75, 100)
            if (!empty($parsed['goals']) && is_array($parsed['goals'])) {
                foreach ($parsed['goals'] as &$g) {
                    $p = (int) ($g['percentage'] ?? 0);
                    $g['percentage'] = (int) (round(max(0, min(100, $p)) / 25) * 25);
                }
                unset($g);
            }

            return response()->json([
                'ok'            => true,
                'data'          => $parsed,
                'model_used'    => $res['model_used'],
                'switched_from' => $res['switched_from'],
                'tokens'        => $res['tokens'],
            ]);
        } catch (\Throwable $e) {
            return $this->handleAiException($e);
        }
    }

    /**
     * 4. محلل تقدم الطفل وتوليد تقرير شهري ذكي وأهداف IEP مقترحة (في بروفايل الطفل).
     */
    public function childProgressReport(Request $request, Child $child)
    {
        if ($rl = $this->checkRateLimit($request, 'child_progress', 10)) {
            return $rl;
        }
        if (!$this->ai->isFeatureEnabled('ai_feature_child_analyzer')) {
            return response()->json([
                'ok'      => false,
                'message' => 'ميزة تحليل تقدم الطفل بالذكاء الاصطناعي غير مفعّلة حالياً في الإعدادات.',
            ], 403);
        }

        $sessions = $child->therapySessions()->latest('session_date')->take(12)->get();
        $schedules = $child->sessionSchedules()->latest('session_date')->take(25)->get();
        $attended = $schedules->where('attendance_status', 'attended')->count();
        $absent = $schedules->where('attendance_status', 'absent')->where('status', '!=', 'cancelled')->count();
        $apologies = $schedules->where('status', 'cancelled')->count();

        $sessionsText = $sessions->map(function ($s) {
            $goalsStr = collect($s->goals_evaluated ?? [])->map(fn ($g) => is_array($g) ? (($g['text'] ?? '') . ' (' . ($g['percentage'] ?? 0) . '%)') : (string) $g)->implode(' | ');
            return "- التاريخ: " . ($s->session_date?->format('Y-m-d') ?? '') . " | الأخصائي: {$s->specialist_name} | النوع: {$s->session_type} | المزاج: {$s->child_mood}\n  الأهداف: {$goalsStr}\n  الملاحظات: {$s->clinical_notes}\n  الواجب: {$s->home_exercise}";
        })->implode("\n");

        if ($sessionsText === '') {
            $sessionsText = 'لا توجد تقارير جلسات مسجلة بعد لهذا الطفل — ابنِ خطة تقييم وأهداف مبدئية مناسبة لتشخيصه وعمره.';
        }

        $diagnoses = implode('، ', $child->diagnoses_list ?: [$child->diagnosis_category ?: 'غير محدد']);
        $prompt = <<<PROMPT
بيانات الطفل:
- الاسم: {$child->name}
- العمر الزمني: {$child->age_text} | العمر العقلي: {$child->mental_age}
- التشخيص: {$diagnoses}
- الأخصائي الرئيسي: {$child->main_specialist}
- الانتظام: حضور ({$attended}) | غياب ({$absent}) | اعتذارات ({$apologies})
- ملاحظات طبية/أدوية: {$child->current_medications}

سجل أحدث الجلسات:
{$sessionsText}

المطلوب: أعد تقريراً احترافياً منظماً بالعربية (Markdown) يتضمن 4 أقسام واضحة:
1. **ملخص مستوى التقدم الحالي** (نقاط القوة والإنجازات الملحوظة).
2. **المهارات والتحديات التي تحتاج تركيزاً**.
3. **أهداف الخطة العلاجية (IEP) المقترحة للشهر القادم** (4 إلى 6 أهداف قابلة للقياس).
4. **توصيات عملية للأهل في المنزل** (بلغة بسيطة مشجعة).
PROMPT;

        try {
            $res = $this->ai->generate(
                [['type' => 'text', 'text' => $prompt]],
                'أنت استشاري تخاطب وتأهيل أطفال خبير تكتب تقارير تقدم دقيقة ومنظمة ومهنية بالعربية بدون مبالغة أو تشخيص طبي جديد.',
                null,
                null,
                0.35
            );

            return response()->json([
                'ok'            => true,
                'report'        => $res['text'],
                'model_used'    => $res['model_used'],
                'switched_from' => $res['switched_from'],
                'tokens'        => $res['tokens'],
            ]);
        } catch (\Throwable $e) {
            return $this->handleAiException($e);
        }
    }

    /**
     * 5. قراءة وتلخيص التقارير الطبية والمقاييس (صور / PDF) في ملف الطفل.
     */
    public function analyzeMedicalFile(Request $request, Child $child)
    {
        if ($rl = $this->checkRateLimit($request, 'medical_file', 10)) {
            return $rl;
        }
        if (!$this->ai->isFeatureEnabled('ai_feature_medical_reader')) {
            return response()->json([
                'ok'      => false,
                'message' => 'ميزة قراءة وتلخيص التقارير الطبية غير مفعّلة في الإعدادات.',
            ], 403);
        }

        $request->validate([
            'source_type' => 'required|in:medications,test,upload',
            'test_id'     => 'nullable|integer',
            'file'        => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:15360',
        ]);

        $fileBytes = null;
        $mime = null;
        $label = 'ملف طبي';

        if ($request->source_type === 'medications') {
            if (!$child->medications_file || !Storage::disk('public')->exists($child->medications_file)) {
                return response()->json(['ok' => false, 'message' => 'لا يوجد ملف روشتة أو تقرير أدوية مرفوع لهذا الطفل.'], 404);
            }
            $fullPath = Storage::disk('public')->path($child->medications_file);
            $fileBytes = file_get_contents($fullPath);
            $mime = mime_content_type($fullPath) ?: 'image/jpeg';
            $label = 'روشتة / تقرير الأدوية';
        } elseif ($request->source_type === 'test') {
            $test = ChildTest::where('id', $request->test_id)->where('child_id', $child->id)->first();
            if (!$test || !$test->file_path || !Storage::disk('public')->exists($test->file_path)) {
                return response()->json(['ok' => false, 'message' => 'ملف المقياس أو الاختبار غير موجود.'], 404);
            }
            $fullPath = Storage::disk('public')->path($test->file_path);
            $fileBytes = file_get_contents($fullPath);
            $mime = mime_content_type($fullPath) ?: 'application/pdf';
            $label = 'اختبار / مقياس: ' . ($test->test_name ?? 'مقياس');
        } elseif ($request->hasFile('file')) {
            $uploaded = $request->file('file');
            $fileBytes = file_get_contents($uploaded->getRealPath());
            $mime = $uploaded->getMimeType() ?: 'image/jpeg';
            $label = $uploaded->getClientOriginalName();
        } else {
            return response()->json(['ok' => false, 'message' => 'يرجى اختيار صورة أو ملف PDF للتحليل.'], 422);
        }

        $isPdf = str_contains($mime, 'pdf');
        $contentPart = [
            'type'      => $isPdf ? 'document' : 'image',
            'data'      => base64_encode($fileBytes),
            'mime_type' => $mime,
        ];

        $prompt = "اقرأ هذا الملف الطبي ({$label}) للطفل ({$child->name} — العمر: {$child->age_text}) ولخّصه بالعربية بشكل منظم وواضح للأخصائي المعالج:\n1. **ملخص النتائج / التشخيص المذكور في التقرير**\n2. **الأدوية والجرعات (إن وجدت)**\n3. **أهم الدرجات أو الملاحظات الإكلينيكية**\n4. **توصيات عملية للأخصائي أثناء جلسات التأهيل**\nملاحظة: انقل ما في المستند بأمانة دون اختلاق، وإذا كان الخط غير واضح في جزء ما نبّه على ذلك.";

        try {
            $res = $this->ai->generate(
                [
                    $contentPart,
                    ['type' => 'text', 'text' => $prompt],
                ],
                'أنت مساعد طبي متخصص في قراءة وتلخيص تقارير المخ والأعصاب واختبارات الذكاء واللغة لأخصائيي التخاطب. تلتزم بالدقة والأمانة المهنية وتضيف تنبيهاً أن التلخيص للاستعانة ولا يغني عن الطبيب.',
                null,
                null,
                0.2
            );

            return response()->json([
                'ok'            => true,
                'summary'       => $res['text'],
                'model_used'    => $res['model_used'],
                'switched_from' => $res['switched_from'],
                'tokens'        => $res['tokens'],
            ]);
        } catch (\Throwable $e) {
            return $this->handleAiException($e);
        }
    }

    /**
     * 6. المستشار الإداري والمالي الذكي داخل شاشة التقارير.
     */
    public function reportsInsights(Request $request)
    {
        if ($rl = $this->checkRateLimit($request, 'reports_insights', 10)) {
            return $rl;
        }
        if (!$this->ai->isFeatureEnabled('ai_feature_reports_advisor')) {
            return response()->json([
                'ok'      => false,
                'message' => 'المستشار الإداري الذكي غير مفعّل في الإعدادات.',
            ], 403);
        }

        $period = $request->input('period', 'month');
        $now = now();
        $from = match ($period) {
            'quarter' => $now->copy()->startOfQuarter()->toDateString(),
            'year'    => $now->copy()->startOfYear()->toDateString(),
            'all'     => '2020-01-01',
            default   => $now->copy()->startOfMonth()->toDateString(),
        };
        $to = today()->toDateString();

        $fin = AiDataTools::executeAdminTool('get_financial_overview', ['date_from' => $from, 'date_to' => $to]);
        $sess = AiDataTools::executeAdminTool('get_sessions_and_apologies', ['date_from' => $from, 'date_to' => $to]);
        $specs = AiDataTools::executeAdminTool('get_specialists_workload', ['date_from' => $from, 'date_to' => $to]);
        $kids = AiDataTools::executeAdminTool('get_children_analytics', ['date_from' => $from, 'date_to' => $to]);

        $snapshot = json_encode([
            'period_label' => $period,
            'financial'    => $fin,
            'sessions'     => $sess['summary'] ?? [],
            'specialists'  => $specs['specialists'] ?? [],
            'children'     => [
                'active'     => $kids['active_children'] ?? 0,
                'new'        => $kids['new_children_in_period'] ?? 0,
                'low_bal'    => $kids['low_balance_children'] ?? [],
                'most_abs'   => $kids['most_absent_or_apologizing'] ?? [],
            ],
        ], JSON_UNESCAPED_UNICODE);

        $prompt = "هذه أرقام المركز الحقيقية للفترة المحددة:\n{$snapshot}\n\nاكتب تحليلاً تنفيذياً ذكياً ومختصراً لمدير المركز يتضمن:\n1. **الوضع المالي والصحة التشغيلية** (نقاط القوة ومؤشرات التحصيل/المصروفات/الاستردادات).\n2. **أهم نقاط الخطر أو التسرب** (الديون، الاعتذارات، الأطفال ذوي الرصيد المنخفض أو الغياب المرتفع).\n3. **4 توصيات عملية فورية** لرفع الالتزام والإيرادات وتوازن أحمال الأخصائيين.";

        try {
            $res = $this->ai->generate(
                [['type' => 'text', 'text' => $prompt]],
                'أنت مستشار إدارة مراكز طبية وتأهيل أطفال. تعطي قراءة تنفيذية دقيقة ومختصرة جداً بالأرقام الحقيقية فقط بالعربية.',
                null,
                null,
                0.35
            );

            return response()->json([
                'ok'            => true,
                'insights'      => $res['text'],
                'model_used'    => $res['model_used'],
                'switched_from' => $res['switched_from'],
                'tokens'        => $res['tokens'],
            ]);
        } catch (\Throwable $e) {
            return $this->handleAiException($e);
        }
    }

    /**
     * 7. مرشد ولي الأمر الذكي (مقيّد تماماً بملف طفله فقط + ضوابط أمان طبية صارمة).
     */
    public function parentChat(Request $request)
    {
        if ($rl = $this->checkRateLimit($request, 'parent_chat', 15)) {
            return $rl;
        }
        if (!$this->ai->isFeatureEnabled('ai_feature_parent_guide')) {
            return response()->json([
                'ok'      => false,
                'message' => 'المرشد الذكي لأولياء الأمور غير مفعّل حالياً من إدارة المركز.',
            ], 403);
        }

        $validated = $request->validate([
            'message'  => 'required|string|max:1200',
            'child_id' => 'nullable|integer|exists:children,id',
            'history'  => 'nullable|array',
        ]);

        $user = Auth::user();
        $child = null;

        if ($user->role === 'parent') {
            $cleanPhone = preg_replace('/\D+/', '', (string) ($user->phone ?? ''));
            $owned = Child::where(function ($q) use ($user, $cleanPhone) {
                $q->where('user_id', $user->id);
                if ($user->username) {
                    $q->orWhere('national_id', $user->username);
                }
                if ($cleanPhone !== '') {
                    $q->orWhere('phone', $user->phone)->orWhere('phone', $cleanPhone);
                }
            })->get();

            $child = !empty($validated['child_id'])
                ? $owned->firstWhere('id', (int) $validated['child_id'])
                : $owned->first();

            if (!$child) {
                return response()->json(['ok' => false, 'message' => 'غير مصرح بالوصول لبيانات هذا الطفل.'], 403);
            }
        } else {
            $child = !empty($validated['child_id']) ? Child::find($validated['child_id']) : Child::first();
        }

        if (!$child) {
            return response()->json(['ok' => false, 'message' => 'لا يوجد ملف طفل مرتبط بهذا الحساب.'], 404);
        }

        $lastSessions = TherapySession::where('child_id', $child->id)->latest('session_date')->take(3)->get();
        $upcoming = SessionSchedule::where('child_id', $child->id)
            ->where('status', 'scheduled')
            ->whereDate('session_date', '>=', today())
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->take(3)
            ->get();

        $activeInv = Invoice::where('child_id', $child->id)->where('payment_status', '!=', 'refunded')->get();
        $prepaidRemaining = max(0, (int) $activeInv->sum('sessions_count') - (int) $activeInv->sum('consumed_sessions'));

        $sessionsCtx = $lastSessions->map(fn ($s) => "- يوم " . ($s->session_date?->format('Y-m-d') ?? '') . " مع {$s->specialist_name}: المزاج ({$s->child_mood}) | الملاحظات: {$s->clinical_notes} | التمرين المنزلي: {$s->home_exercise}")->implode("\n");
        $upcomingCtx = $upcoming->map(fn ($u) => "- يوم " . ($u->session_date?->format('Y-m-d') ?? '') . " الساعة " . substr((string) $u->start_time, 0, 5) . " ({$u->session_title} مع {$u->specialist_name})")->implode("\n");

        $centerName = SettingController::getSettings()['center_name'] ?? 'مركز التخاطب';
        $today = today()->toDateString();

        $systemInstruction = <<<PROMPT
أنت "المرشد الذكي للأهل" في {$centerName}. تتحدث بلطف وتشجيع وبساطة باللهجة المصرية/العربية المبسطة مع ولي أمر الطفل ({$child->name}).
التاريخ اليوم: {$today}

بيانات طفله فقط (ممنوع تماماً ذكر أو تخمين أي بيانات أخرى):
- الاسم: {$child->name} | العمر: {$child->age_text} | الأخصائي المتابع: {$child->main_specialist}
- رصيد الجلسات المدفوعة المتبقي: {$prepaidRemaining} جلسة
- المواعيد القادمة:
{$upcomingCtx}
- أحدث الجلسات والتمارين المنزلية:
{$sessionsCtx}

ضوابط أمان إلزامية:
1. ساعد ولي الأمر في شرح خطوات التمرين المنزلي بألعاب وأمثلة بسيطة ومبهجة، وأجب عن مواعيده ورصيده وآخر ملاحظات جلساته.
2. يُمنع منعاً باتاً إعطاء تشخيص طبي جديد أو وصف/تعديل أدوية أو إبداء رأي طبي بديل — عند أي سؤال طبي حساس وجّهه للتواصل المباشر مع الأخصائي ({$child->main_specialist}) أو الطبيب المختص.
3. اجعل ردودك مختصرة ودافئة ومنظمة.
PROMPT;

        try {
            $res = $this->ai->chatWithTools(
                $validated['history'] ?? [],
                [['type' => 'text', 'text' => $validated['message']]],
                $systemInstruction,
                [],
                fn () => []
            );

            return response()->json([
                'ok'            => true,
                'reply'         => $res['text'],
                'model_used'    => $res['model_used'],
                'switched_from' => $res['switched_from'],
                'tokens'        => $res['tokens'],
            ]);
        } catch (\Throwable $e) {
            return $this->handleAiException($e);
        }
    }
}
