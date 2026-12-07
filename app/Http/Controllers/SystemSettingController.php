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

        $privateKey = SystemSetting::passwordRsaPrivateKey();

        return view('admin.settings', [
            'op'                                   => 'settings',
            'password_strength_rule'               => SystemSetting::get(SystemSetting::KEY_PASSWORD_STRENGTH_RULE),
            'password_rsa_public_key'              => SystemSetting::passwordRsaPublicKey(),
            // 私钥不允许以明文返回前端，页面中只展示脱敏后的值
            'password_rsa_private_key_masked'      => SystemSetting::maskRsaPrivateKey($privateKey),
            'password_rsa_private_key_configured'  => $privateKey !== '',
            'password_encryption_enabled'          => SystemSetting::passwordEncryptionEnabled(),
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
        ])
                       ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
                       ->header('Pragma', 'no-cache')
                       ->header('Expires', '0');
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
        $privateKeyInput = SystemSetting::normalizeRsaKey((string)$request->input('password_rsa_private_key', ''));
        $storedPrivateKey = SystemSetting::passwordRsaPrivateKey();

        // 前端显示的是脱敏私钥，未修改时提交的仍是脱敏值：
        // 此时沿用数据库中的原私钥，绝不能把脱敏值写进数据库
        $keepStoredPrivateKey = false;
        if (SystemSetting::isMaskedRsaPrivateKey($privateKeyInput)) {
            if (SystemSetting::maskRsaPrivateKey($storedPrivateKey) !== $privateKeyInput) {
                $this->alertError('私钥输入框中仍是脱敏显示值（包含 ******），不能直接保存；请先全选（Ctrl+A）再粘贴完整私钥，或点击“随机生成公私钥”');
                return redirect(wzRoute('admin:settings'))->withInput($request->except('password_rsa_private_key'));
            }
            $keepStoredPrivateKey = true;
        }

        $privateKey = $keepStoredPrivateKey ? $storedPrivateKey : $privateKeyInput;

        if ($rule !== '' && SystemSetting::compilePattern($rule) === null) {
            $this->alertError('密码强度规则不是合法的正则表达式，请检查后重新提交');
            return redirect(wzRoute('admin:settings'))->withInput($request->except('password_rsa_private_key'));
        }

        try {
            // 校验公私钥是否匹配并原子写入（避免只更新其中一个导致密码无法解密）
            $keyError = SystemSetting::saveRsaKeyPair($publicKey, $privateKey);
            if ($keyError !== null) {
                $this->alertError('密码传输加密配置有误：' . $keyError);
                return redirect(wzRoute('admin:settings'))->withInput($request->except('password_rsa_private_key'));
            }

            SystemSetting::set(SystemSetting::KEY_PASSWORD_STRENGTH_RULE, $rule);
        } catch (QueryException $e) {
            \Log::error('save_system_setting_failed', ['error' => $e->getMessage()]);
            $this->alertError('系统设置保存失败：数据库表尚未创建，请先执行数据库迁移（php artisan migrate）');
            return redirect(wzRoute('admin:settings'))->withInput($request->except('password_rsa_private_key'));
        }

        $messages = [
            $rule === '' ? '密码强度校验已关闭' : '密码强度校验已启用',
            $publicKey === '' ? '密码使用明文传输' : '密码传输加密已启用',
        ];
        if ($keepStoredPrivateKey) {
            $messages[] = '私钥未修改，已保留原私钥';
        }

        $this->alertSuccess('系统设置已保存，' . implode('，', $messages));

        return redirect(wzRoute('admin:settings'));
    }

    /**
     * 随机生成一对 RSA1024 公私钥并直接保存
     *
     * 生成结果直接写入系统设置，页面刷新后公钥为新的明文值、私钥仍为脱敏值。
     *
     * @param Request $request
     *
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Routing\Redirector
     */
    public function generatePasswordRsaKeyPair(Request $request)
    {
        if (!SystemSetting::available()) {
            $this->alertError('系统设置数据表尚未创建，请先执行数据库迁移（php artisan migrate）');
            return redirect(wzRoute('admin:settings'));
        }

        $keyPair = SystemSetting::generateRsaKeyPair(1024);
        if ($keyPair === null) {
            $this->alertError('公私钥生成失败，请确认服务器已启用 PHP openssl 扩展后重试');
            return redirect(wzRoute('admin:settings'));
        }

        try {
            // 保存前校验这是一对可协同工作的公私钥，并原子写入
            $keyError = SystemSetting::saveRsaKeyPair($keyPair['public_key'], $keyPair['private_key']);
            if ($keyError !== null) {
                $this->alertError('新生成的公私钥校验失败：' . $keyError);
                return redirect(wzRoute('admin:settings'));
            }
        } catch (QueryException $e) {
            \Log::error('save_generated_rsa_key_pair_failed', ['error' => $e->getMessage()]);
            $this->alertError('公私钥保存失败：数据库表尚未创建，请先执行数据库迁移（php artisan migrate）');
            return redirect(wzRoute('admin:settings'));
        }

        $this->alertSuccess('已随机生成并保存新的 RSA1024 公私钥，页面中的私钥仍以脱敏形式显示');

        return redirect(wzRoute('admin:settings'));
    }
}
