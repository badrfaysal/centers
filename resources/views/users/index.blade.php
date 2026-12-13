@extends('layouts.app')

@section('title', 'إدارة مستخدمي النظام')

@section('content')
<div class="space-y-5">
    <div class="tk-head">
        <div>
            <h1>إدارة مستخدمي النظام</h1>
            <p>إضافة وحذف المستخدمين وتحديد صلاحياتهم في النظام</p>
        </div>
        <button type="button" onclick="document.getElementById('addUserModal').classList.remove('hidden')" class="tk-btn sun">
            + إضافة مستخدم جديد
        </button>
    </div>

    <div class="tk-card">
        <div class="overflow-x-auto">
            <table class="tk-table min-w-[660px]">
                <thead>
                    <tr>
                        <th>الاسم</th>
                        <th>اسم المستخدم</th>
                        <th>رقم الجوال</th>
                        <th>الصلاحية</th>
                        <th class="text-center">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <span class="tk-ava">{{ mb_substr($user->name, 0, 1) }}</span>
                                    <strong class="text-[#221A45]">{{ $user->name }}</strong>
                                </div>
                            </td>
                            <td class="font-mono text-[#55507A]">{{ $user->username }}</td>
                            <td class="font-mono text-[#55507A]">{{ $user->phone ?? '—' }}</td>
                            <td>
                                @if($user->role === 'admin')
                                    <span class="tk-tag">مدير عام</span>
                                @elseif($user->role === 'user')
                                    <span class="tk-tag ok">مستخدم عادي</span>
                                @elseif($user->role === 'viewer')
                                    <span class="tk-tag warn">مشاهد فقط</span>
                                @else
                                    <span class="tk-tag">{{ $user->role }}</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <button type="button" onclick="openEditModal({{ $user->toJson() }})" class="tk-btn soft sm px-3" title="تعديل">
                                        <i class="fa-solid fa-pen text-xs"></i>
                                    </button>
                                    @if($user->id !== auth()->id())
                                    <form action="{{ route('users.destroy', $user->id) }}" method="POST" class="inline-block" onsubmit="return confirm('هل أنت متأكد من حذف هذا المستخدم؟');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="tk-btn red sm px-3" title="حذف">
                                            <i class="fa-solid fa-trash text-xs"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-[#55507A] font-bold">لا يوجد مستخدمين مسجلين بعد</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div id="addUserModal" class="fixed inset-0 bg-[#221A45]/55 backdrop-blur-sm hidden items-center justify-center z-50 flex p-4">
    <div class="bg-white w-full max-w-lg rounded-[28px] overflow-hidden shadow-2xl">
        <div class="tk-modal-head">
            <h2 class="text-lg font-extrabold text-white m-0">إضافة مستخدم جديد</h2>
            <button type="button" onclick="document.getElementById('addUserModal').classList.add('hidden')" class="tk-btn white sm">إغلاق</button>
        </div>

        <form action="{{ route('users.store') }}" method="POST" class="p-6 space-y-4 text-sm font-medium">
            @csrf
            <div>
                <label class="block font-bold text-[#221A45] mb-1.5">الاسم الكامل <span class="text-[#8F1F14]">*</span></label>
                <input type="text" name="name" required class="tk-field w-full">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-[#221A45] mb-1.5">اسم المستخدم (للدخول) <span class="text-[#8F1F14]">*</span></label>
                    <input type="text" name="username" required dir="ltr" class="tk-field w-full">
                </div>
                <div>
                    <label class="block font-bold text-[#221A45] mb-1.5">كلمة المرور <span class="text-[#8F1F14]">*</span></label>
                    <input type="password" name="password" required dir="ltr" class="tk-field w-full">
                </div>
            </div>

            <div>
                <label class="block font-bold text-[#221A45] mb-1.5">رقم الجوال</label>
                <input type="text" name="phone" dir="ltr" class="tk-field w-full">
            </div>

            <div>
                <label class="block font-bold text-[#221A45] mb-1.5">الصلاحية <span class="text-[#8F1F14]">*</span></label>
                <select name="role" required class="tk-field w-full">
                    <option value="admin">مدير عام (وصول كامل)</option>
                    <option value="user" selected>مستخدم عادي (لا يرى التقارير أو السجل)</option>
                    <option value="viewer">مشاهد فقط (يرى التقارير فقط)</option>
                </select>
            </div>

            <button type="submit" class="tk-btn w-full">حفظ المستخدم</button>
        </form>
    </div>
</div>

<!-- Edit User Modal -->
<div id="editUserModal" class="fixed inset-0 bg-[#221A45]/55 backdrop-blur-sm hidden items-center justify-center z-50 flex p-4">
    <div class="bg-white w-full max-w-lg rounded-[28px] overflow-hidden shadow-2xl">
        <div class="tk-modal-head">
            <h2 class="text-lg font-extrabold text-white m-0">تعديل مستخدم</h2>
            <button type="button" onclick="document.getElementById('editUserModal').classList.add('hidden')" class="tk-btn white sm">إغلاق</button>
        </div>

        <form id="editUserForm" method="POST" class="p-6 space-y-4 text-sm font-medium">
            @csrf
            @method('PUT')

            <div>
                <label class="block font-bold text-[#221A45] mb-1.5">الاسم الكامل <span class="text-[#8F1F14]">*</span></label>
                <input type="text" name="name" id="edit_name" required class="tk-field w-full">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-[#221A45] mb-1.5">اسم المستخدم <span class="text-[#8F1F14]">*</span></label>
                    <input type="text" name="username" id="edit_username" required dir="ltr" class="tk-field w-full">
                </div>
                <div>
                    <label class="block font-bold text-[#221A45] mb-1.5">تغيير كلمة المرور</label>
                    <input type="password" name="password" dir="ltr" placeholder="أتركه فارغاً إذا لم ترد التغيير" class="tk-field w-full">
                </div>
            </div>

            <div>
                <label class="block font-bold text-[#221A45] mb-1.5">رقم الجوال</label>
                <input type="text" name="phone" id="edit_phone" dir="ltr" class="tk-field w-full">
            </div>

            <div>
                <label class="block font-bold text-[#221A45] mb-1.5">الصلاحية <span class="text-[#8F1F14]">*</span></label>
                <select name="role" id="edit_role" required class="tk-field w-full">
                    <option value="admin">مدير عام (وصول كامل)</option>
                    <option value="user">مستخدم عادي (لا يرى التقارير أو السجل)</option>
                    <option value="viewer">مشاهد فقط (يرى التقارير فقط)</option>
                </select>
            </div>

            <button type="submit" class="tk-btn w-full">حفظ التعديلات</button>
        </form>
    </div>
</div>

<script>
    function openEditModal(user) {
        document.getElementById('editUserForm').action = `/users/${user.id}`;
        document.getElementById('edit_name').value = user.name;
        document.getElementById('edit_username').value = user.username;
        document.getElementById('edit_phone').value = user.phone || '';
        document.getElementById('edit_role').value = user.role;
        document.getElementById('editUserModal').classList.remove('hidden');
    }
</script>
@endsection
