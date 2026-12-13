<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>استعادة كلمة المرور</title>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+Bhaijaan+2:wght@400;500;600;700;800&family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { font-family: 'Baloo Bhaijaan 2', 'Cairo', sans-serif; background: #FFF6EA; color: #221A45; }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen p-4">

    <div class="bg-white rounded-[32px] shadow-xl border-2 border-[#E4D9FF] w-full max-w-md overflow-hidden flex flex-col">

        <!-- Header -->
        <div class="bg-[#2E1A73] p-8 text-center text-white">
            <div class="w-16 h-16 bg-[#FF8F82] text-[#3D0A05] rounded-[20px_20px_4px_20px] flex items-center justify-center text-2xl mx-auto mb-4 shadow-md">
                <i class="fa-solid fa-unlock-keyhole"></i>
            </div>
            <h1 class="text-2xl font-extrabold">نسيت كلمة المرور</h1>
            <p class="text-[#FFD166] text-sm mt-1 font-semibold">إعادة تعيين كلمة المرور برقم الجوال</p>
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

            <form action="{{ route('forgot.password.post') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-bold text-[#221A45] mb-1.5">رقم الجوال المسجل بالمركز</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" required class="w-full px-4 py-3 bg-[#FFF6EA]/60 border-2 border-[#E4D9FF] rounded-2xl focus:bg-white focus:border-[#6C43E0] text-[#221A45] font-bold transition-all outline-none" placeholder="01XXXXXXXXX" dir="ltr">
                </div>

                <div>
                    <label class="block text-sm font-bold text-[#221A45] mb-1.5">اسم المستخدم</label>
                    <input type="text" name="username" value="{{ old('username') }}" required class="w-full px-4 py-3 bg-[#FFF6EA]/60 border-2 border-[#E4D9FF] rounded-2xl focus:bg-white focus:border-[#6C43E0] text-[#221A45] font-bold transition-all outline-none" placeholder="اسم الدخول" dir="ltr">
                </div>

                <div class="p-3.5 rounded-2xl bg-[#FFF0C9] text-[#4A3000] text-xs font-bold leading-relaxed">
                    <i class="fa-solid fa-shield-halved ml-1"></i>
                    حرصاً على أمان حسابك، يتم إرسال طلبك فوراً لإدارة المركز للتحقق من هويتك وإعادة تعيين كلمة المرور.
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full h-12 bg-[#6C43E0] rounded-full text-white font-extrabold text-[15px] hover:opacity-95 transition flex items-center justify-center gap-2 cursor-pointer">
                        <span>إرسال طلب الاستعادة للإدارة</span>
                        <i class="fa-solid fa-paper-plane"></i>
                    </button>
                </div>

                <div class="text-center pt-3 border-t border-[#F0EBFA]">
                    <a href="{{ route('login') }}" class="text-xs font-bold text-[#5B34C9] hover:underline">العودة لتسجيل الدخول</a>
                </div>
            </form>
        </div>

    </div>

</body>
</html>
