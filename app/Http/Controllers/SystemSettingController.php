<?php
/**
 * Wizard
 *
 * @link      https://aicode.cc/
 * @copyright 管宜尧 <mylxsw@aicode.cc>
 */

namespace App\Http\Controllers;

use App\Repositories\SystemSetting;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class SystemSettingController extends Controller
{
    /**
     * 系统设置页面
     *
     * @param Request $request
     *
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function settings(Request $request)
    {
        if (!SystemSetting::available()) {
            $this->alertError('系统设置数据表尚未创建，请先执行数据库迁移（php artisan migrate）');
        }

        return view('admin.settings', [
            'op'                          => 'settings',
            'password_strength_rule'      => SystemSetting::get(SystemSetting::KEY_PASSWORD_STRENGTH_RULE),
            'password_rsa_public_key'     => SystemSetting::passwordRsaPublicKey(),
            'password_rsa_private_key'    => SystemSetting::passwordRsaPrivateKey(),
            'password_encryption_enabled' => SystemSetting::passwordEncryptionEnabled(),
        ]);
    }

    /**
     * 获取密码传输加密使用的 RSA 公钥
     *
     * 公钥为空表示服务端未启用密码传输加密，前端使用明文提交。
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function passwordPublicKey()
    {
        $enabled = SystemSetting::passwordEncryptionEnabled();
        $publicKey = $enabled ? SystemSetting::passwordRsaPublicKey() : '';

        return response()->json([
            'enabled'    => $enabled,
            'public_key' => $publicKey,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /**
     * 保存系统设置
     *
     * @param Request $request
     *
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Routing\Redirector
     */
    public function save(Request $request)
    {
        $rule = trim((string)$request->input('password_strength_rule', ''));
        $publicKey = trim((string)$request->input('password_rsa_public_key', ''));
        $privateKey = trim((string)$request->input('password_rsa_private_key', ''));

        if ($rule !== '' && SystemSetting::compilePattern($rule) === null) {
            $this->alertError('密码强度规则不是合法的正则表达式，请检查后重新提交');
            return redirect(wzRoute('admin:settings'))->withInput();
        }

        $keyError = SystemSetting::validateRsaKeyPair($publicKey, $privateKey);
        if ($keyError !== null) {
            $this->alertError('密码传输加密配置有误：' . $keyError);
            return redirect(wzRoute('admin:settings'))->withInput();
        }

        try {
            SystemSetting::set(SystemSetting::KEY_PASSWORD_STRENGTH_RULE, $rule);
            SystemSetting::set(SystemSetting::KEY_PASSWORD_RSA_PUBLIC_KEY, $publicKey);
            SystemSetting::set(SystemSetting::KEY_PASSWORD_RSA_PRIVATE_KEY, $privateKey);
        } catch (QueryException $e) {
            \Log::error('save_system_setting_failed', ['error' => $e->getMessage()]);
            $this->alertError('系统设置保存失败：数据库表尚未创建，请先执行数据库迁移（php artisan migrate）');
            return redirect(wzRoute('admin:settings'))->withInput();
        }

        $messages = [
            $rule === '' ? '密码强度校验已关闭' : '密码强度校验已启用',
            $publicKey === '' ? '密码使用明文传输' : '密码传输加密已启用',
        ];

        $this->alertSuccess('系统设置已保存，' . implode('，', $messages));

        return redirect(wzRoute('admin:settings'));
    }
}
