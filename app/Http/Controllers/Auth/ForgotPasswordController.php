<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Child;
use App\Models\ParentMessage;
use Illuminate\Support\Facades\Cache;

class ForgotPasswordController extends Controller
{
    public function showForgotForm()
    {
        return view('auth.forgot_password');
    }

    /**
     * Securely log a password reset request for center administration instead of
     * allowing unauthenticated direct password overwrite.
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'phone'    => 'required|string|max:30',
            'username' => 'required|string|max:100',
        ], [
            'phone.required'    => 'رقم الجوال مطلوب.',
            'username.required' => 'اسم المستخدم مطلوب.',
        ]);

        $cleanPhone = preg_replace('/\D+/', '', $request->phone);

        $user = User::where('username', trim($request->username))
            ->where(function ($q) use ($request, $cleanPhone) {
                $q->where('phone', $request->phone)
                  ->orWhere('phone', $cleanPhone);
            })
            ->first();

        // Never expose whether a specific account exists; notify admin only if matched
        if ($user && $user->role !== 'admin') {
            $alerts = Cache::get('admin_security_alerts', []);
            $alerts[] = [
                'id'         => 'pwreset_' . $user->id . '_' . time(),
                'type'       => 'message',
                'title'      => 'طلب إعادة تعيين كلمة مرور',
                'sender'     => $user->name . ' (' . $user->username . ')',
                'body'       => "طلب المستخدم ({$user->name}) إعادة تعيين كلمة المرور لحسابه عبر الهاتف {$user->phone}. يرجى التحقق منه وتحديث كلمة المرور من شاشة مستخدمي النظام.",
                'timestamp'  => time(),
            ];
            Cache::put('admin_security_alerts', array_slice($alerts, -20), 3600);

            $child = Child::where('user_id', $user->id)->first();
            if ($child) {
                ParentMessage::create([
                    'child_id'       => $child->id,
                    'parent_name'    => $user->name,
                    'recipient_type' => 'center',
                    'sender_role'    => 'system',
                    'subject'        => 'طلب إعادة تعيين كلمة مرور',
                    'message'        => "طلب ولي الأمر ({$user->name} - {$user->username}) إعادة تعيين كلمة المرور عبر رقم {$user->phone}. يرجى التحقق وتحديثها من مستخدمي النظام.",
                    'is_urgent'      => true,
                    'status'         => 'new',
                ]);
            }
        }

        return redirect()->route('login')->with(
            'success',
            'تم استلام طلبك بنجاح! حرصاً على أمان حسابك، تم إرسال الطلب لإدارة المركز للتواصل معك وإعادة تعيين كلمة المرور فوراً.'
        );
    }
}
