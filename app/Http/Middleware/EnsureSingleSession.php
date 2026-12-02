<?php

namespace App\Http\Middleware;

use App\Helpers\Audit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * บังคับให้ login ได้ทีละเครื่อง (single session) — ถ้า user คนเดียวกัน
 * ไป login จากเครื่องอื่นอีกครั้ง เครื่องเก่าจะถูก auto logout ทันทีที่มี
 * request ครั้งถัดไป (ตรวจผ่าน users._token เทียบกับ token ที่เก็บไว้ใน
 * session ตอน login — ไม่ตรงกัน = ถูกแทนที่โดยการ login ใหม่จากที่อื่น)
 *
 * หมายเหตุ: วิธีนี้ไม่ป้องกันการขโมย session โดยตรง (ถ้า session ID ถูก
 * ขโมยไปใช้ ผู้ขโมยจะมี token เดียวกับเจ้าของอยู่ดี เพราะไม่ได้ login ใหม่)
 * แต่ป้องกันกรณี username/password เดียวกันถูกใช้ login พร้อมกันหลายเครื่อง
 */
class EnsureSingleSession
{
    /**
     * Cookie kept next to Laravel's "remember me" cookie. It holds the session token of the sign in that asked to be
     * remembered, so a remembered browser can start a new session only while it is still the latest sign in.
     */
    public const RESUME_COOKIE = 'egati_resume';

    /** "Remember me" lasts 30 days. */
    public const REMEMBER_MINUTES = 43200;

    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {

            $user = Auth::user();
            $sessionToken = $request->session()->get('session_token');

            // Signed in again by the "remember me" cookie after the session ended: allowed only if no later sign in replaced this one
            if ($sessionToken === null && Auth::viaRemember() && config('auth.remember_me')) {
                $resume = $request->cookie(self::RESUME_COOKIE);

                if (is_string($resume) && $resume !== '' && $user->_token !== null && hash_equals((string) $user->_token, $resume)) {
                    $request->session()->put('session_token', $user->_token);
                    $request->session()->put('last_activity', time());
                    $sessionToken = $user->_token;
                    Audit::auth('login', $user, 'remember');
                }
            }

            if ($sessionToken !== $user->_token) {

                Auth::logout();
                Cookie::queue(Cookie::forget(self::RESUME_COOKIE));

                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->with('idle_timeout_message', __('auth.session_replaced'));
            }
        }

        return $next($request);
    }
}
