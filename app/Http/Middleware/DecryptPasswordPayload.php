<?php
/**
 * Wizard
 *
 * @link      https://aicode.cc/
 * @copyright 管宜尧 <mylxsw@aicode.cc>
 */

namespace App\Http\Middleware;

use App\Repositories\SystemSetting;
use Closure;
use Illuminate\Http\Request;

/**
 * 解密前端使用 RSA 公钥加密后提交的密码字段
 *
 * 当系统设置中配置了 RSA 公私钥时，登录、注册、修改密码、重置密码等
 * 表单提交的密码字段都是 Base64 编码的 RSA 密文，这里统一解密后再交给
 * 各控制器做校验和业务处理；未配置密钥时保持明文传输的旧行为。
 */
class DecryptPasswordPayload
{
    /**
     * 需要解密的密码字段
     *
     * @var array
     */
    protected $passwordFields = [
        'password',
        'password_confirmation',
        'original_password',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request $request
     * @param  \Closure                 $next
     *
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if (!$request->isMethod('post')) {
            return $next($request);
        }

        $hasPassword = false;
        foreach ($this->passwordFields as $field) {
            $value = $request->request->get($field);
            if (is_string($value) && $value !== '') {
                $hasPassword = true;
                break;
            }
        }

        // 当前请求不涉及密码字段，或系统未配置密钥（明文传输），直接放行
        if (!$hasPassword || !SystemSetting::passwordEncryptionEnabled()) {
            return $next($request);
        }

        $decrypted = [];
        foreach ($this->passwordFields as $field) {
            $value = $request->request->get($field);
            if (!is_string($value) || $value === '') {
                continue;
            }

            $plain = SystemSetting::decryptPassword($value);
            if ($plain === null) {
                return $this->decryptFailed($request);
            }
            $decrypted[$field] = $plain;
        }

        // 用解密后的明文覆盖请求参数，保证 $request->input() / $this->validate() 都能取到明文
        $request->merge($decrypted);

        return $next($request);
    }

    /**
     * 密码解密失败时的响应
     *
     * @param Request $request
     *
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    protected function decryptFailed(Request $request)
    {
        $message = '密码解密失败，请刷新页面后重试';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'errors'  => ['password' => [$message]],
            ], 422);
        }

        // 不回填密码密文，避免密文再次被提交
        return redirect()->back()
                         ->withInput($request->except($this->passwordFields))
                         ->withErrors(['password' => $message]);
    }
}
