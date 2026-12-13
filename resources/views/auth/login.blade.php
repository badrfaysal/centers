<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - {{ $centerSettings['center_name'] ?? 'مركز التخاطب' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+Bhaijaan+2:wght@400;500;600;700;800&family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    @php
        $brandPrimary  = $centerSettings['primary_color'] ?? '#6C43E0';
        $brandDeep     = $centerSettings['secondary_color'] ?? '#2E1A73';
        $brandAccent   = $centerSettings['accent_color'] ?? '#FFD166';
        $serverTheme   = ($centerSettings['theme_mode'] ?? 'light') === 'dark' ? 'dark' : 'light';
        $serverThemeTs = (int) ($centerSettings['theme_updated_at'] ?? 0);
    @endphp
    <script>
        (function(){
            try {
                var srvMode = @json($serverTheme);
                var srvTs = Number(@json($serverThemeTs)) || 0;
                var storedMode = localStorage.getItem('tk_theme_mode');
                var storedTs = Number(localStorage.getItem('tk_theme_ts') || '0');
                var mode = srvTs > storedTs ? srvMode : ((storedMode === 'dark' || storedMode === 'light') ? storedMode : srvMode);
                document.documentElement.setAttribute('data-theme', mode);
            } catch (e) {}
        })();
    </script>
    <style>
        :root {
            --tk-primary: {{ $brandPrimary }};
            --tk-deep: {{ $brandDeep }};
            --tk-accent: {{ $brandAccent }};
        }
        body { font-family: 'Baloo Bhaijaan 2', 'Cairo', sans-serif; background: #FFF6EA; color: #221A45; transition: background-color .35s, color .35s; }
        .bg-\[\#6C43E0\] { background-color: var(--tk-primary) !important; }
        .text-\[\#6C43E0\] { color: var(--tk-primary) !important; }
        .bg-\[\#2E1A73\] { background-color: var(--tk-deep) !important; }
        .text-\[\#FFD166\] { color: var(--tk-accent) !important; }
        html[data-theme="dark"] body { background: #110E22 !important; color: #F4F1FF !important; }
        html[data-theme="dark"] .bg-white { background: #1B1633 !important; border-color: #322A5B !important; }
        html[data-theme="dark"] label, html[data-theme="dark"] .text-\[\#221A45\] { color: #F4F1FF !important; }
        html[data-theme="dark"] .text-\[\#55507A\] { color: #B8AFD6 !important; }
        html[data-theme="dark"] input { background: #231D42 !important; border-color: #382F63 !important; color: #F4F1FF !important; }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen p-4">

    <div class="bg-white rounded-[32px] shadow-xl border-2 border-[#E4D9FF] w-full max-w-md overflow-hidden flex flex-col">

        <!-- Header -->
        <div class="bg-[#2E1A73] p-8 text-center text-white relative overflow-hidden">
            <div class="w-16 h-16 rounded-[20px_20px_4px_20px] flex items-center justify-center mx-auto mb-4 shadow-md text-2xl" style="background: var(--tk-accent); color: var(--tk-deep);">
                <i class="fa-solid {{ $centerSettings['logo_icon'] ?? 'fa-hands-holding-child' }}"></i>
            </div>
            <h1 class="text-2xl font-extrabold">تسجيل الدخول</h1>
            <p class="text-[#FFD166] text-sm mt-1 font-semibold">{{ $centerSettings['center_name'] ?? 'مركز التخاطب' }}</p>
        </div>

        <!-- Form -->
        <div class="p-8">
            @if ($errors->any())
                <div class="bg-[#FFE0DC] text-[#8F1F14] p-4 rounded-2xl text-sm font-bold mb-6 flex gap-3 items-start">
                    <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
                    <div>
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST" class="space-y-5">
                @csrf
                <div>
                    <label class="block text-sm font-bold text-[#221A45] mb-2">اسم المستخدم / الرقم القومي</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none text-[#55507A]">
                            <i class="fa-solid fa-id-card"></i>
                        </div>
                        <input type="text" name="username" value="{{ old('username') }}" required class="w-full pr-11 pl-4 py-3 bg-[#FFF6EA]/60 border-2 border-[#E4D9FF] rounded-2xl focus:bg-white focus:border-[#6C43E0] text-[#221A45] font-bold transition-all outline-none" placeholder="أدخل الرقم القومي الخاص بك" dir="ltr">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-[#221A45] mb-2">كلمة المرور</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none text-[#55507A]">
                            <i class="fa-solid fa-lock"></i>
                        </div>
                        <input type="password" name="password" required class="w-full pr-11 pl-4 py-3 bg-[#FFF6EA]/60 border-2 border-[#E4D9FF] rounded-2xl focus:bg-white focus:border-[#6C43E0] text-[#221A45] font-bold transition-all outline-none" placeholder="••••••••" dir="ltr">
                    </div>
                    <p class="text-[12px] text-[#55507A] mt-2 font-medium"><i class="fa-solid fa-circle-info ml-1 text-[#6C43E0]"></i> الكلمة الافتراضية هي نفس الرقم القومي</p>
                </div>

                <div class="pt-1">
                    <button type="submit" class="w-full h-12 rounded-full bg-[#6C43E0] text-white font-extrabold text-[15px] hover:opacity-95 transition flex items-center justify-center gap-2 cursor-pointer">
                        <span>تسجيل الدخول</span>
                        <i class="fa-solid fa-arrow-left-long"></i>
                    </button>
                </div>

                <div class="flex items-center justify-between text-xs font-bold px-2 pt-3 border-t border-[#F0EBFA]">
                    <a href="{{ route('forgot.password') }}" class="text-[#8F1F14] hover:underline">نسيت كلمة المرور؟</a>
                    <a href="{{ route('portal.register') }}" class="text-[#5B34C9] hover:underline">إنشاء حساب بوابة</a>
                </div>
            </form>
        </div>

    </div>

</body>
</html>
