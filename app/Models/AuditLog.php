<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public const FINANCIAL_MODELS = [
        Invoice::class,
        Expense::class,
        Employee::class,
    ];

    public const FINANCIAL_ACTIONS = [
        'refund',
        'payment',
    ];

    public const AUTH_ACTIONS = [
        'login',
        'logout',
    ];

    protected static array $childNamesCache = [];
    protected static array $invoiceNumbersCache = [];
    protected static array $scheduleMetaCache = [];
    protected static bool $cachesPrimed = false;

    protected $fillable = [
        'user_id',
        'action',
        'model_type',
        'model_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public static function primeLookupCaches(): void
    {
        if (static::$cachesPrimed) {
            return;
        }
        static::$childNamesCache = Child::pluck('name', 'id')->all();
        static::$invoiceNumbersCache = Invoice::pluck('invoice_number', 'id')->all();
        static::$scheduleMetaCache = SessionSchedule::select('id', 'child_id', 'session_date', 'start_time')
            ->get()
            ->keyBy('id')
            ->map(fn ($s) => [
                'child_id'     => $s->child_id,
                'session_date' => $s->session_date ? $s->session_date->format('Y-m-d') : '',
                'start_time'   => $s->start_time ? substr((string) $s->start_time, 0, 5) : '',
            ])
            ->all();
        static::$cachesPrimed = true;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function model()
    {
        return $this->morphTo();
    }

    public function scopeFinancial($query)
    {
        return $query->where(function ($q) {
            $q->whereIn('model_type', self::FINANCIAL_MODELS)
              ->orWhereIn('action', self::FINANCIAL_ACTIONS);
        });
    }

    public function scopeOperations($query, bool $includeAuth = false)
    {
        $query->where(function ($q) {
            $q->whereNull('model_type')
              ->orWhereNotIn('model_type', self::FINANCIAL_MODELS);
        })->whereNotIn('action', self::FINANCIAL_ACTIONS);

        if (!$includeAuth) {
            $query->whereNotIn('action', self::AUTH_ACTIONS);
        }

        return $query;
    }

    public function isFinancial(): bool
    {
        return in_array($this->model_type, self::FINANCIAL_MODELS, true)
            || in_array($this->action, self::FINANCIAL_ACTIONS, true);
    }

    public function getModelNameArabic(): string
    {
        if (!$this->model_type) {
            return in_array($this->action, self::AUTH_ACTIONS, true) ? 'حساب دخول' : 'النظام';
        }

        return match (class_basename($this->model_type)) {
            'User'           => 'مستخدم',
            'Child'          => 'ملف طفل',
            'Specialist'     => 'أخصائي',
            'SessionSchedule'=> 'موعد جلسة',
            'TherapySession' => 'تقرير جلسة',
            'Waitlist'       => 'قائمة انتظار',
            'Expense'        => 'مصروف / مرتب',
            'Invoice'        => 'فاتورة',
            'Employee'       => 'موظف',
            default          => 'سجل',
        };
    }

    public function getActionBadgeMeta(): array
    {
        return match ($this->action) {
            'refund'  => ['label' => 'استرداد مالي', 'class' => 'bad', 'icon' => 'fa-rotate-left'],
            'payment' => ['label' => 'تسديد دين', 'class' => 'ok', 'icon' => 'fa-hand-holding-dollar'],
            'created' => [
                'label' => $this->model_type === Invoice::class ? 'إصدار فاتورة' : ($this->model_type === Expense::class ? 'تسجيل مصروف' : 'إضافة'),
                'class' => 'ok',
                'icon'  => 'fa-plus',
            ],
            'updated' => ['label' => 'تعديل', 'class' => 'warn', 'icon' => 'fa-pen'],
            'deleted' => ['label' => 'حذف', 'class' => 'bad', 'icon' => 'fa-trash-can'],
            'login'   => ['label' => 'دخول', 'class' => '', 'icon' => 'fa-right-to-bracket'],
            'logout'  => ['label' => 'خروج', 'class' => '', 'icon' => 'fa-right-from-bracket'],
            default   => ['label' => $this->action, 'class' => '', 'icon' => 'fa-circle-info'],
        };
    }

    private function pickData(string $key, $default = null)
    {
        if (is_array($this->new_values) && array_key_exists($key, $this->new_values) && $this->new_values[$key] !== null && $this->new_values[$key] !== '') {
            return $this->new_values[$key];
        }
        if (is_array($this->old_values) && array_key_exists($key, $this->old_values) && $this->old_values[$key] !== null && $this->old_values[$key] !== '') {
            return $this->old_values[$key];
        }
        return $default;
    }

    private function resolveEntityTitle(): string
    {
        static::primeLookupCaches();
        $base = $this->model_type ? class_basename($this->model_type) : '';

        if ($base === 'Invoice') {
            $invNo = $this->pickData('invoice_number')
                ?? (isset(static::$invoiceNumbersCache[$this->model_id]) ? static::$invoiceNumbersCache[$this->model_id] : ($this->model_id ? 'INV-' . $this->model_id : ''));
            $childName = $this->pickData('child_name');
            if (!$childName) {
                $cid = $this->pickData('child_id');
                $childName = $cid ? (static::$childNamesCache[$cid] ?? '') : '';
            }
            $parts = array_filter([
                $invNo ? "#{$invNo}" : null,
                $childName ? "للطفل ({$childName})" : null,
            ]);
            return implode(' ', $parts);
        }

        if ($base === 'Expense') {
            $stmt = $this->pickData('statement');
            return $stmt ? "«{$stmt}»" : '';
        }

        if ($base === 'SessionSchedule' || $base === 'TherapySession') {
            $meta = ($base === 'SessionSchedule' && $this->model_id && isset(static::$scheduleMetaCache[$this->model_id]))
                ? static::$scheduleMetaCache[$this->model_id]
                : [];
            $childId = $this->pickData('child_id') ?: ($meta['child_id'] ?? null);
            $childName = $this->pickData('child_name') ?: ($childId ? (static::$childNamesCache[$childId] ?? '') : '');
            $rawDate = $this->pickData('session_date') ?: ($meta['session_date'] ?? null);
            $dateStr = $rawDate ? $this->normalizeComparableValue('session_date', $rawDate) : '';
            $timeRaw = $this->pickData('start_time') ?: ($meta['start_time'] ?? null);
            $timeStr = is_string($timeRaw) && strlen($timeRaw) >= 5 ? substr($timeRaw, 0, 5) : '';

            $parts = [];
            if ($childName) {
                $parts[] = "للطفل ({$childName})";
            }
            if ($dateStr) {
                $parts[] = "يوم {$dateStr}" . ($timeStr ? " الساعة {$timeStr}" : '');
            }
            return implode(' — ', $parts);
        }

        $name = $this->pickData('name');
        return $name ? "({$name})" : '';
    }

    public function getHumanActionSummary(): string
    {
        $userName = $this->user ? $this->user->name : 'النظام';
        $base = $this->model_type ? class_basename($this->model_type) : '';
        $entity = $this->resolveEntityTitle();

        if ($this->action === 'login') {
            return "تسجيل دخول المستخدم {$userName}";
        }
        if ($this->action === 'logout') {
            return "تسجيل خروج المستخدم {$userName}";
        }

        if ($this->action === 'refund') {
            $amt = $this->pickData('refund_amount');
            $amtTxt = $amt !== null ? ' بقيمة ' . number_format((float) $amt, 2) . ' ج.م' : '';
            return trim("استرداد مالي من الفاتورة {$entity}{$amtTxt}");
        }

        if ($this->action === 'payment') {
            $amt = $this->pickData('paid_now');
            $amtTxt = $amt !== null ? ' بقيمة ' . number_format((float) $amt, 2) . ' ج.م' : '';
            return trim("تسديد دفعة دين على الفاتورة {$entity}{$amtTxt}");
        }

        if ($base === 'Invoice' && $this->action === 'created') {
            $paid = $this->pickData('paid_amount');
            $paidTxt = $paid !== null ? ' — مدفوع ' . number_format((float) $paid, 2) . ' ج.م' : '';
            return trim("إصدار فاتورة {$entity}{$paidTxt}");
        }

        if ($base === 'Expense' && $this->action === 'created') {
            $amt = $this->pickData('amount');
            $amtTxt = $amt !== null ? ' بقيمة ' . number_format((float) $amt, 2) . ' ج.م' : '';
            return trim("تسجيل مصروف {$entity}{$amtTxt}");
        }

        if ($base === 'SessionSchedule') {
            if ($this->action === 'created') {
                return trim("حجز موعد جلسة {$entity}");
            }
            if ($this->action === 'deleted') {
                return trim("حذف موعد جلسة {$entity}");
            }
            $newStatus = is_array($this->new_values) ? ($this->new_values['status'] ?? null) : null;
            $oldStatus = is_array($this->old_values) ? ($this->old_values['status'] ?? null) : null;
            if ($newStatus === 'rescheduled' && $oldStatus !== 'rescheduled') {
                return trim("تأجيل جلسة مع حفظ الرصيد {$entity}");
            }
            if ($newStatus === 'cancelled' && $oldStatus !== 'cancelled') {
                return trim("إلغاء / اعتذار عن جلسة {$entity}");
            }
            $newAtt = is_array($this->new_values) ? ($this->new_values['attendance_status'] ?? null) : null;
            $oldAtt = is_array($this->old_values) ? ($this->old_values['attendance_status'] ?? null) : null;
            if ($newAtt === 'attended' && $oldAtt !== 'attended') {
                return trim("تسجيل حضور جلسة {$entity}");
            }
            if ($newAtt === 'absent' && $oldAtt !== 'absent') {
                return trim("تسجيل غياب عن جلسة {$entity}");
            }
            return trim("تحديث بيانات جلسة {$entity}");
        }

        if ($base === 'TherapySession' && $this->action === 'created') {
            return trim("توثيق تقرير جلسة {$entity}");
        }

        $modelName = $this->getModelNameArabic();

        return match ($this->action) {
            'created' => trim("إضافة {$modelName} جديد {$entity}"),
            'updated' => trim("تعديل بيانات {$modelName} {$entity}"),
            'deleted' => trim("حذف {$modelName} {$entity}"),
            default   => trim("إجراء على {$modelName} {$entity}"),
        };
    }

    /**
     * Financial amount badge for the Financial Log tab (returns null for non-amount rows).
     */
    public function getFinancialAmountInfo(): ?array
    {
        if (!$this->isFinancial()) {
            return null;
        }

        if ($this->action === 'refund') {
            $amt = (float) ($this->pickData('refund_amount') ?? 0);
            return ['text' => '-' . number_format($amt, 2), 'tone' => 'bad', 'label' => 'مسترد'];
        }

        if ($this->action === 'payment') {
            $amt = (float) ($this->pickData('paid_now') ?? 0);
            return ['text' => '+' . number_format($amt, 2), 'tone' => 'ok', 'label' => 'تحصيل دين'];
        }

        $base = $this->model_type ? class_basename($this->model_type) : '';

        if ($base === 'Expense') {
            $amt = (float) ($this->pickData('amount') ?? 0);
            $sign = $this->action === 'deleted' ? '+' : '-';
            return ['text' => $sign . number_format($amt, 2), 'tone' => $this->action === 'deleted' ? 'warn' : 'bad', 'label' => 'مصروف'];
        }

        if ($base === 'Invoice') {
            if ($this->action === 'created') {
                $paid = (float) ($this->pickData('paid_amount') ?? 0);
                $net = (float) ($this->pickData('net_amount') ?? 0);
                return [
                    'text'  => '+' . number_format($paid, 2),
                    'tone'  => $paid > 0 ? 'ok' : 'warn',
                    'label' => $paid < $net ? 'مدفوع من ' . number_format($net, 0) : 'فاتورة',
                ];
            }
            if ($this->action === 'updated') {
                $oldPaid = is_array($this->old_values) ? ($this->old_values['paid_amount'] ?? null) : null;
                $newPaid = is_array($this->new_values) ? ($this->new_values['paid_amount'] ?? null) : null;
                if ($oldPaid !== null && $newPaid !== null && (float) $oldPaid !== (float) $newPaid) {
                    $diff = (float) $newPaid - (float) $oldPaid;
                    return [
                        'text'  => ($diff >= 0 ? '+' : '') . number_format($diff, 2),
                        'tone'  => $diff >= 0 ? 'ok' : 'bad',
                        'label' => 'تعديل دفع',
                    ];
                }
            }
        }

        if ($base === 'Employee') {
            $sal = (float) ($this->pickData('salary') ?? 0);
            if ($sal > 0) {
                return ['text' => number_format($sal, 2), 'tone' => 'warn', 'label' => 'راتب شهري'];
            }
        }

        return null;
    }

    public static function fieldDictionary(): array
    {
        return [
            'name'                => 'الاسم',
            'username'            => 'اسم المستخدم',
            'national_id'         => 'الرقم القومي / الهوية',
            'phone'               => 'رقم الهاتف',
            'email'               => 'البريد الإلكتروني',
            'role'                => 'الصلاحية',
            'code'                => 'الكود',
            'status'              => 'الحالة',
            'attendance_status'   => 'حالة الحضور',
            'session_date'        => 'تاريخ الجلسة',
            'session_time'        => 'وقت الجلسة',
            'start_time'          => 'وقت البدء',
            'end_time'            => 'وقت الانتهاء',
            'day_of_week'         => 'اليوم',
            'room_name'           => 'القاعة / الغرفة',
            'session_title'       => 'نوع الجلسة',
            'session_type'        => 'نوع الجلسة',
            'specialist_name'     => 'الأخصائي',
            'main_specialist'     => 'الأخصائي الرئيسي',
            'specialization'      => 'التخصص',
            'child_name'          => 'الطفل',
            'parent_name'         => 'ولي الأمر',
            'child_mood'          => 'استجابة الطفل',
            'clinical_notes'      => 'تقرير الأخصائي',
            'home_exercise'       => 'الواجب المنزلي',
            'notes'               => 'الملاحظات',
            'invoice_id'          => 'الفاتورة المربوطة',
            'invoice_number'      => 'رقم الفاتورة',
            'invoice_date'        => 'تاريخ الفاتورة',
            'session_price'       => 'سعر الجلسة',
            'sessions_count'      => 'عدد الجلسات',
            'consumed_sessions'   => 'الجلسات المستهلكة',
            'total_amount'        => 'الإجمالي',
            'discount_amount'     => 'قيمة الخصم',
            'discount_percentage' => 'نسبة الخصم',
            'net_amount'          => 'الصافي',
            'paid_amount'         => 'المبلغ المدفوع',
            'paid_now'            => 'الدفعة المسددة',
            'remaining_amount'    => 'المتبقي (دين)',
            'refund_amount'       => 'المبلغ المسترد',
            'refunded_amount'     => 'إجمالي المسترد',
            'refunded_total'      => 'إجمالي المسترد',
            'refund_reason'       => 'سبب الاسترداد',
            'refunded_by'         => 'المعتمد للاسترداد',
            'cancelled_sessions'  => 'الجلسات الملغاة',
            'payment_method'      => 'طريقة الدفع',
            'payment_status'      => 'حالة الدفع',
            'amount'              => 'المبلغ',
            'statement'           => 'البيان',
            'expense_date'        => 'تاريخ المصروف',
            'salary'              => 'الراتب الشهري',
            'monthly_salary'      => 'الراتب الشهري',
            'session_rate'        => 'سعر الجلسة',
            'payout_rate'         => 'نسبة / أجر الأخصائي',
            'salary_type'         => 'نظام الراتب',
            'job_title'           => 'المسمى الوظيفي',
            'work_days'           => 'أيام العمل',
            'birth_date'          => 'تاريخ الميلاد',
            'diagnosis_category'  => 'التشخيص الرئيسي',
        ];
    }

    public static function valueTranslations(): array
    {
        return [
            'pending'     => 'قيد الانتظار',
            'attended'    => 'تم الحضور',
            'absent'      => 'غائب',
            'scheduled'   => 'مجدولة',
            'completed'   => 'مكتملة',
            'cancelled'   => 'ملغاة / اعتذار',
            'rescheduled' => 'مؤجلة (رصيد محفوظ)',
            'admin'       => 'مدير النظام',
            'user'        => 'استقبال / موظف',
            'specialist'  => 'أخصائي',
            'parent'      => 'ولي أمر',
            'paid'        => 'مدفوعة بالكامل',
            'partial'     => 'مدفوعة جزئياً',
            'unpaid'      => 'غير مدفوعة',
            'refunded'    => 'مستردة بالكامل',
            'cash'        => 'كاش',
            'visa'        => 'فيزا',
            'transfer'    => 'تحويل بنكي',
            'active'      => 'نشط',
            'inactive'    => 'غير نشط',
            'per_session' => 'بالجلسة',
            'percentage'  => 'نسبة مئوية',
            'monthly'     => 'راتب شهري ثابت',
        ];
    }

    private function ignoredDisplayKeys(): array
    {
        return [
            'id',
            'created_at',
            'updated_at',
            'deleted_at',
            'password',
            'remember_token',
            'email_verified_at',
            'invoice_consumed',
            'child_id',
            'specialist_id',
            'user_id',
            'photo_path',
            'medications_file',
            'video_path',
            'homework_file_path',
            'goals_evaluated',
            'whatsapp_notified',
            'is_homework_completed',
            'is_recurring',
        ];
    }

    private function normalizeComparableValue(string $key, $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_array($value)) {
            return implode('، ', array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE), $value));
        }

        $str = trim((string) $value);

        // Normalize ISO UTC timestamps on date fields to local Y-m-d (eliminates fake diffs like 2026-12-12T22:00:00Z vs 2026-12-13!)
        if (str_ends_with($key, '_date') || $key === 'date') {
            if (preg_match('/^\d{4}-\d{2}-\d{2}T/', $str)) {
                try {
                    return Carbon::parse($str)->timezone(config('app.timezone', 'Africa/Cairo'))->format('Y-m-d');
                } catch (\Throwable $e) {
                    return substr($str, 0, 10);
                }
            }
            if (preg_match('/^\d{4}-\d{2}-\d{2}/', $str)) {
                return substr($str, 0, 10);
            }
        }

        // Normalize time strings like 10:00:00 -> 10:00
        if (in_array($key, ['start_time', 'end_time'], true) && preg_match('/^\d{2}:\d{2}:\d{2}$/', $str)) {
            return substr($str, 0, 5);
        }

        // Normalize numeric strings (150.00 vs 150)
        if (is_numeric($str) && in_array($key, ['amount', 'net_amount', 'paid_amount', 'remaining_amount', 'total_amount', 'discount_amount', 'session_price', 'refund_amount', 'refunded_amount', 'refunded_total', 'paid_now', 'salary'], true)) {
            return number_format((float) $str, 2, '.', '');
        }

        return $str;
    }

    private function formatHumanValue(string $key, $value): string
    {
        static::primeLookupCaches();
        $norm = $this->normalizeComparableValue($key, $value);
        if ($norm === '') {
            return '—';
        }

        $translations = self::valueTranslations();
        if (isset($translations[$norm])) {
            return $translations[$norm];
        }

        if ($key === 'invoice_id' && is_numeric($norm)) {
            $invNo = static::$invoiceNumbersCache[(int) $norm] ?? null;
            return $invNo ? "#{$invNo}" : "فاتورة #{$norm}";
        }

        if (is_numeric($norm) && in_array($key, ['amount', 'net_amount', 'paid_amount', 'remaining_amount', 'total_amount', 'discount_amount', 'session_price', 'refund_amount', 'refunded_amount', 'refunded_total', 'paid_now', 'salary', 'monthly_salary', 'session_rate'], true)) {
            return number_format((float) $norm, 2) . ' ج.م';
        }

        if (mb_strlen($norm) > 95) {
            return mb_substr($norm, 0, 92) . '...';
        }

        return $norm;
    }

    /**
     * Clean, concise inline change chips shown under the summary.
     */
    public function getHumanChanges(): array
    {
        $rows = $this->getStructuredDetails();
        $chips = [];

        if ($this->action === 'refund') {
            $reason = $this->pickData('refund_reason');
            if ($reason) {
                $chips[] = 'السبب: <b>' . e($reason) . '</b>';
            }
            $cancelled = (int) ($this->pickData('cancelled_sessions') ?? 0);
            if ($cancelled > 0) {
                $chips[] = "تم إلغاء <b>{$cancelled}</b> جلسة غير منفذة وإشعار الأخصائي";
            }
            return $chips;
        }

        if ($this->action === 'payment') {
            $rem = $this->pickData('remaining_amount');
            if ($rem !== null) {
                $chips[] = 'المتبقي بعد السداد: <b>' . number_format((float) $rem, 2) . ' ج.م</b>';
            }
            return $chips;
        }

        if ($this->action !== 'updated') {
            return [];
        }

        foreach ($rows as $row) {
            $label = e($row['label']);
            $old = e($row['old']);
            $new = e($row['new']);
            $chips[] = "<b>{$label}:</b> <span class='opacity-70 line-through'>{$old}</span> ← <span class='font-bold text-emerald-700'>{$new}</span>";
        }

        return array_slice($chips, 0, 4);
    }

    /**
     * Structured Arabic key-value rows for the clean Details modal (zero raw JSON!).
     */
    public function getStructuredDetails(): array
    {
        $dict = self::fieldDictionary();
        $ignored = $this->ignoredDisplayKeys();
        $rows = [];

        if (in_array($this->action, ['updated', 'refund', 'payment'], true) && is_array($this->new_values)) {
            $oldArr = is_array($this->old_values) ? $this->old_values : [];
            foreach ($this->new_values as $key => $newVal) {
                if (in_array($key, $ignored, true)) {
                    continue;
                }
                $oldVal = $oldArr[$key] ?? null;
                $normOld = $this->normalizeComparableValue($key, $oldVal);
                $normNew = $this->normalizeComparableValue($key, $newVal);

                // For regular updates, show ONLY actually changed fields
                if ($this->action === 'updated' && $normOld === $normNew) {
                    continue;
                }
                if ($normOld === '' && $normNew === '') {
                    continue;
                }

                $rows[] = [
                    'label' => $dict[$key] ?? $key,
                    'old'   => $this->formatHumanValue($key, $oldVal),
                    'new'   => $this->formatHumanValue($key, $newVal),
                ];
            }
            return $rows;
        }

        $source = $this->action === 'deleted' ? $this->old_values : $this->new_values;
        if (is_array($source)) {
            foreach ($source as $key => $val) {
                if (in_array($key, $ignored, true)) {
                    continue;
                }
                $formatted = $this->formatHumanValue($key, $val);
                if ($formatted === '—') {
                    continue;
                }
                $rows[] = [
                    'label' => $dict[$key] ?? $key,
                    'old'   => $this->action === 'deleted' ? $formatted : '—',
                    'new'   => $this->action === 'deleted' ? '—' : $formatted,
                ];
            }
        }

        return $rows;
    }
}
