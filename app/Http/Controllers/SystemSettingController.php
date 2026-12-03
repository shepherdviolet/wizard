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
            'op'                     => 'settings',
            'password_strength_rule' => SystemSetting::get(SystemSetting::KEY_PASSWORD_STRENGTH_RULE),
        ]);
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

        if ($rule !== '' && SystemSetting::compilePattern($rule) === null) {
            $this->alertError('密码强度规则不是合法的正则表达式，请检查后重新提交');
            return redirect(wzRoute('admin:settings'))->withInput();
        }

        try {
            SystemSetting::set(SystemSetting::KEY_PASSWORD_STRENGTH_RULE, $rule);
        } catch (QueryException $e) {
            \Log::error('save_system_setting_failed', ['error' => $e->getMessage()]);
            $this->alertError('系统设置保存失败：数据库表尚未创建，请先执行数据库迁移（php artisan migrate）');
            return redirect(wzRoute('admin:settings'))->withInput();
        }

        $this->alertSuccess($rule === '' ? '系统设置已保存，密码强度校验已关闭' : '系统设置已保存，密码强度校验已启用');

        return redirect(wzRoute('admin:settings'));
    }
}
