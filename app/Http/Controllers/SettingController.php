<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use App\Models\Specialist;
use App\Services\GeminiAIService;

class SettingController extends Controller
{
    protected string $settingsPath;

    public function __construct()
    {
        $this->settingsPath = storage_path('app/settings.json');
    }

    /**
     * Get system settings with default fallbacks.
     */
    public static function getSettings(): array
    {
        $path = storage_path('app/settings.json');
        if (File::exists($path)) {
            $data = json_decode(File::get($path), true);
            if (is_array($data)) {
                return array_merge(self::defaultSettings(), $data);
            }
        }
        return self::defaultSettings();
    }

    /**
     * Default white-label settings.
     */
    public static function defaultSettings(): array
    {
        return [
            'center_name'         => 'مركز التخاطب',
            'center_slogan'       => 'للتخاطب وتنمية المهارات والتأهيل الشامل',
            'primary_color'       => '#6C43E0', // Signature Purple
            'secondary_color'     => '#2E1A73', // Deep Sidebar Purple
            'accent_color'        => '#FFD166', // Warm Sun Accent
            'theme_mode'          => 'light',   // light | dark
            'theme_updated_at'    => 0,
            'license_number'      => 'MED-LIC-2026',
            'phone'               => '01012345678',
            'whatsapp'            => '01012345678',
            'email'               => 'contact@al-amal.com',
            'address'             => 'القاهرة - مدينة نصر - شارع عباس العقاد',
            'currency'            => 'ج.م',
            'default_session_min' => '45',
            'logo_icon'           => 'fa-hands-holding-child',
            'hero_image'          => 'https://images.unsplash.com/photo-1576765608535-5f04d1e3f289?auto=format&fit=crop&w=1200&q=80',
            'gallery_images'      => [
                'https://images.unsplash.com/photo-1588072432836-e10032774350?auto=format&fit=crop&w=800&q=80',
                'https://images.unsplash.com/photo-1596495578065-6e0763fa1178?auto=format&fit=crop&w=800&q=80',
                'https://images.unsplash.com/photo-1503454537195-1dcabb73ffb9?auto=format&fit=crop&w=800&q=80'
            ],
            'whatsapp_auto_send'  => true,
            'whatsapp_template'   => "مرحباً {ولي_الأمر} \nنود تذكيركم بموعد جلسة البطل ({الطفل}) غداً في {اسم_المركز} \n الموعد: {الموعد}\n الأخصائي: {الأخصائي}\n الغرفة: {الغرفة}\nنتمنى لكم دوام الصحة والعافية!",
            // Gemini AI defaults
            'ai_enabled'                  => false,
            'ai_api_key'                  => '',
            'ai_backup_api_key'           => '',
            'ai_model'                    => 'gemini-4-hydrogen',
            'ai_fallback_model'           => 'gemini-3.5-flash-lite',
            'ai_auto_fallback'            => true,
            'ai_daily_token_limit'        => 0,
            'ai_feature_admin_chat'       => true,
            'ai_feature_specialist_voice' => true,
            'ai_feature_child_analyzer'   => true,
            'ai_feature_medical_reader'   => true,
            'ai_feature_reports_advisor'  => true,
            'ai_feature_parent_guide'     => true,
        ];
    }

    public static function getDropdownList($key): array
    {
        $settings = self::getSettings();
        if (isset($settings['dropdown_lists'][$key]) && !empty($settings['dropdown_lists'][$key])) {
            return $settings['dropdown_lists'][$key];
        }
        
        $defaults = [
            'rooms' => [
                'غرفة التخاطب 1',
                'غرفة التخاطب 2',
                'غرفة التكامل الحسي',
                'غرفة التدريبات الحركية',
                'غرفة اختبارات الذكاء والمقاييس',
            ],
            'session_types' => [
                'جلسة تخاطب نطق وكلام',
                'جلسة تكامل حسي',
                'جلسة تنمية مهارات',
                'جلسة تعديل سلوك',
                'جلسة مقاييس واختبارات ذكاء',
            ],
            'specializations' => [
                'أخصائي تخاطب ونطق',
                'أخصائي تنمية مهارات',
                'أخصائي تكامل حسي',
                'أخصائي صعوبات تعلم',
                'أخصائي نفسي',
                'أخصائي علاج طبيعي',
            ],
            'services' => [
                'تخاطب ونطق',
                'تنمية مهارات',
                'تكامل حسي',
                'تعديل سلوك',
                'اختبارات ومقاييس ذكاء',
            ],
            'expense_categories' => [
                'إيجار المركز',
                'فواتير (كهرباء / إنترنت / مياه)',
                'رواتب موظفين وعمال',
                'أدوات ومستلزمات جلسات',
                'نظافة وصيانة',
                'دعاية وتسويق',
                'أخرى',
            ],
            'diagnoses' => [
                'تأخر نمو لغوي ونطق (لدغات / تلعثم)',
                'طيف توحد (ASD) وتواصل اجتماعي',
                'فرط حركة وتشتت انتباه (ADHD)',
                'ضعف سمعي / زراعة قوقعة إلكترونية',
                'متلازمة داون وتأهيل شامل',
                'صعوبات تعلم وعسر قراءة (Dyslexia)',
                'تعديل سلوك وعناد واضطرابات انفعالية',
                'تشخيص أو تقييم أولي آخر',
            ],
        ];
        
        return $defaults[$key] ?? [];
    }


    /**
     * Show settings edit screen.
     */
    public function index()
    {
        $settings = self::getSettings();
        $specialists = Specialist::where('status', 'active')->orderBy('name')->get();
        $aiUsage = GeminiAIService::getUsageStats();
        $aiModels = GeminiAIService::AVAILABLE_MODELS;
        $aiKeyMasked = GeminiAIService::maskKey($settings['ai_api_key'] ?? '');
        $aiBackupKeyMasked = GeminiAIService::maskKey($settings['ai_backup_api_key'] ?? '');

        return view('settings.index', compact(
            'settings',
            'specialists',
            'aiUsage',
            'aiModels',
            'aiKeyMasked',
            'aiBackupKeyMasked'
        ));
    }

    /**
     * Update settings and persist to JSON storage.
     */
    public function update(Request $request)
    {
        $currentSettings = self::getSettings();

        $validated = $request->validate([
            'center_name'         => 'required|string|max:100',
            'center_slogan'       => 'nullable|string|max:150',
            'primary_color'       => 'required|string|regex:/^#[a-fA-F0-9]{6}$/',
            'secondary_color'     => 'required|string|regex:/^#[a-fA-F0-9]{6}$/',
            'accent_color'        => 'nullable|string|regex:/^#[a-fA-F0-9]{6}$/',
            'theme_mode'          => 'nullable|in:light,dark',
            'license_number'      => 'nullable|string|max:80',
            'phone'               => 'nullable|string|max:30',
            'whatsapp'            => 'nullable|string|max:30',
            'email'               => 'nullable|email|max:100',
            'address'             => 'nullable|string|max:255',
            'currency'            => 'required|string|max:15',
            'default_session_min' => 'required|numeric',
            'logo_icon'           => 'nullable|string',
            'hero_image_url'      => 'nullable|string|max:500',
            'hero_image'          => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
            'gallery_photos.*'    => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
            'whatsapp_auto_send'  => 'nullable|boolean',
            'whatsapp_template'   => 'nullable|string',
            'dropdown_rooms'           => 'nullable|string',
            'dropdown_session_types'   => 'nullable|string',
            'dropdown_specializations' => 'nullable|string',
            'dropdown_services'        => 'nullable|string',
            'dropdown_expense_categories'=> 'nullable|string',
            'dropdown_diagnoses'       => 'nullable|string',
        ]);

        $validated['accent_color'] = $validated['accent_color'] ?: ($currentSettings['accent_color'] ?? self::defaultSettings()['accent_color']);
        $validated['theme_mode'] = $validated['theme_mode'] ?? ($currentSettings['theme_mode'] ?? 'light');
        $validated['theme_updated_at'] = time();
        $validated['license_number'] = $validated['license_number'] ?? ($currentSettings['license_number'] ?? self::defaultSettings()['license_number']);
        $validated['whatsapp_auto_send'] = $request->has('whatsapp_auto_send');

        $dropdown_lists = $currentSettings['dropdown_lists'] ?? [];
        if ($request->has('dropdown_rooms')) {
            $dropdown_lists['rooms'] = array_filter(array_map('trim', explode("\n", $request->dropdown_rooms)));
        }
        if ($request->has('dropdown_session_types')) {
            $dropdown_lists['session_types'] = array_filter(array_map('trim', explode("\n", $request->dropdown_session_types)));
        }
        if ($request->has('dropdown_specializations')) {
            $dropdown_lists['specializations'] = array_filter(array_map('trim', explode("\n", $request->dropdown_specializations)));
        }
        if ($request->has('dropdown_services')) {
            $dropdown_lists['services'] = array_filter(array_map('trim', explode("\n", $request->dropdown_services)));
        }
        if ($request->has('dropdown_expense_categories')) {
            $dropdown_lists['expense_categories'] = array_filter(array_map('trim', explode("\n", $request->dropdown_expense_categories)));
        }
        if ($request->has('dropdown_diagnoses')) {
            $dropdown_lists['diagnoses'] = array_filter(array_map('trim', explode("\n", $request->dropdown_diagnoses)));
        }
        $validated['dropdown_lists'] = $dropdown_lists;
        unset($validated['dropdown_rooms'], $validated['dropdown_session_types'], $validated['dropdown_specializations'], $validated['dropdown_services'], $validated['dropdown_expense_categories'], $validated['dropdown_diagnoses']);


        // رفع صورة الواجهة الرئيسية للمركز (Hero Image) باستخدام Storage public disk
        if ($request->hasFile('hero_image')) {
            $path = $request->file('hero_image')->store('center_assets', 'public');
            $validated['hero_image'] = asset('storage/' . $path);
        } elseif ($request->filled('hero_image_url')) {
            $validated['hero_image'] = $request->hero_image_url;
        } else {
            $validated['hero_image'] = $currentSettings['hero_image'] ?? self::defaultSettings()['hero_image'];
        }

        // رفع صور معرض المركز الإضافية
        $gallery = $currentSettings['gallery_images'] ?? [];
        if ($request->hasFile('gallery_photos')) {
            foreach ($request->file('gallery_photos') as $photoFile) {
                $gPath = $photoFile->store('center_assets', 'public');
                $gallery[] = asset('storage/' . $gPath);
            }
        }
        $validated['gallery_images'] = $gallery;

        unset($validated['hero_image_url'], $validated['gallery_photos']);

        // Preserve AI settings when saving general branding form
        foreach ($currentSettings as $k => $v) {
            if (str_starts_with($k, 'ai_') && !array_key_exists($k, $validated)) {
                $validated[$k] = $v;
            }
        }

        File::put($this->settingsPath, json_encode($validated, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        Cache::forget('app_center_settings');

        return redirect()->route('settings.index')->with('success', 'تم حفظ وتطبيق إعدادات وصور المركز بنجاح وستظهر فوراً في الموقع الإلكتروني والسايد بار!');
    }

    /**
     * تحديث أسعار جلسات الأخصائيين دفعة واحدة.
     */
    public function updateSessionPrices(Request $request)
    {
        $request->validate([
            'prices'   => 'required|array',
            'prices.*' => 'required|numeric|min:0',
        ]);

        foreach ($request->prices as $specialistId => $price) {
            Specialist::where('id', $specialistId)->update(['session_rate' => $price]);
        }

        return redirect()->route('settings.index')->with('success', 'تم تحديث أسعار جلسات الأخصائيين بنجاح!');
    }

    /**
     * تحديث وضع الألوان (الوضع النهاري / الليلي) سريعاً عبر AJAX.
     */
    public function updateThemeMode(Request $request)
    {
        $data = $request->validate([
            'theme_mode' => 'required|in:light,dark',
        ]);

        $settings = self::getSettings();
        $settings['theme_mode'] = $data['theme_mode'];
        $settings['theme_updated_at'] = time();

        File::put($this->settingsPath, json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        Cache::forget('app_center_settings');

        return response()->json([
            'ok' => true,
            'theme_mode' => $settings['theme_mode'],
            'theme_updated_at' => $settings['theme_updated_at'],
        ]);
    }

    /**
     * حفظ إعدادات الذكاء الاصطناعي (Google Gemini AI) وتشفير مفاتيح API بأمان.
     */
    public function updateAiSettings(Request $request)
    {
        $allowedModels = array_keys(GeminiAIService::AVAILABLE_MODELS);

        $validated = $request->validate([
            'ai_api_key'           => 'nullable|string|max:255',
            'ai_backup_api_key'    => 'nullable|string|max:255',
            'ai_model'             => 'required|in:' . implode(',', $allowedModels),
            'ai_fallback_model'    => 'required|in:' . implode(',', $allowedModels),
            'ai_daily_token_limit' => 'nullable|integer|min:0|max:50000000',
        ]);

        $settings = self::getSettings();
        $settings['ai_enabled'] = $request->boolean('ai_enabled');
        $settings['ai_model'] = $validated['ai_model'];
        $settings['ai_fallback_model'] = $validated['ai_fallback_model'];
        $settings['ai_auto_fallback'] = $request->boolean('ai_auto_fallback');
        $settings['ai_daily_token_limit'] = (int) ($validated['ai_daily_token_limit'] ?? 0);

        $settings['ai_feature_admin_chat'] = $request->boolean('ai_feature_admin_chat');
        $settings['ai_feature_specialist_voice'] = $request->boolean('ai_feature_specialist_voice');
        $settings['ai_feature_child_analyzer'] = $request->boolean('ai_feature_child_analyzer');
        $settings['ai_feature_medical_reader'] = $request->boolean('ai_feature_medical_reader');
        $settings['ai_feature_reports_advisor'] = $request->boolean('ai_feature_reports_advisor');
        $settings['ai_feature_parent_guide'] = $request->boolean('ai_feature_parent_guide');

        if ($request->filled('ai_api_key')) {
            $settings['ai_api_key'] = GeminiAIService::encryptKey($request->input('ai_api_key'));
        }
        if ($request->boolean('clear_backup_key')) {
            $settings['ai_backup_api_key'] = '';
        } elseif ($request->filled('ai_backup_api_key')) {
            $settings['ai_backup_api_key'] = GeminiAIService::encryptKey($request->input('ai_backup_api_key'));
        }

        if ($request->boolean('reset_ai_usage')) {
            @File::delete(storage_path('app/ai_usage.json'));
        }

        File::put($this->settingsPath, json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        Cache::forget('app_center_settings');

        return redirect()->route('settings.index')
            ->with('success', 'تم حفظ إعدادات الذكاء الاصطناعي (Google Gemini) بنجاح!');
    }
}