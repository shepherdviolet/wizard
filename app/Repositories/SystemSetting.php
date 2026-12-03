<?php
/**
 * Wizard
 *
 * @link      https://aicode.cc/
 * @copyright 管宜尧 <mylxsw@aicode.cc>
 */

namespace App\Repositories;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;

class SystemSetting extends Repository
{
    /** 密码强度规则（正则表达式）设置项名称 */
    const KEY_PASSWORD_STRENGTH_RULE = 'password_strength_rule';

    protected $table = 'wz_system_settings';

    protected $fillable = ['name', 'value'];

    /**
     * 读取系统设置项，设置项不存在或数据表尚未创建时返回默认值
     *
     * @param string $name
     * @param string $default
     *
     * @return string
     */
    public static function get(string $name, string $default = ''): string
    {
        try {
            $row = self::where('name', $name)->first();
        } catch (QueryException $e) {
            // 数据库迁移尚未执行（如升级后未运行 php artisan migrate）时，
            // 返回默认值以保证密码修改、注册等基础功能不受影响
            \Log::debug('system_setting_table_missing', ['error' => $e->getMessage()]);
            return $default;
        }

        return $row === null ? $default : (string)$row->value;
    }

    /**
     * 保存系统设置项（不存在时创建）
     *
     * @param string $name
     * @param string $value
     *
     * @return void
     */
    public static function set(string $name, string $value)
    {
        $row = self::where('name', $name)->first();
        if ($row === null) {
            self::create(['name' => $name, 'value' => $value]);
            return;
        }

        $row->value = $value;
        $row->save();
    }

    /**
     * 系统设置数据表是否已创建
     *
     * @return bool
     */
    public static function available(): bool
    {
        try {
            return Schema::hasTable((new self())->getTable());
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * 编译密码强度规则为可执行的正则表达式
     *
     * 支持两种输入形式：
     *  1. 包含分隔符的完整正则，如 /^(?=.*[a-z]).{8,}$/
     *  2. 不包含分隔符的规则内容，如 ^(?=.*[a-z]).{8,}$（自动使用 ~ 包裹）
     *
     * @param string $pattern
     *
     * @return string|null 编译失败（非法正则）时返回 null
     */
    public static function compilePattern(string $pattern): ?string
    {
        $pattern = trim($pattern);
        if ($pattern === '') {
            return null;
        }

        // 已包含分隔符的完整正则
        if (@preg_match($pattern, '') !== false) {
            return $pattern;
        }

        // 未包含分隔符时，自动使用 ~ 包裹
        $wrapped = '~' . str_replace('~', '\~', $pattern) . '~u';
        if (@preg_match($wrapped, '') !== false) {
            return $wrapped;
        }

        return null;
    }

    /**
     * 校验密码是否满足系统设置的强度规则
     *
     * 未配置规则（空值）或规则非法时不做限制。
     *
     * @param mixed $password
     *
     * @return bool
     */
    public static function checkPasswordStrength($password): bool
    {
        $rule = self::get(self::KEY_PASSWORD_STRENGTH_RULE);
        if ($rule === '') {
            return true;
        }

        $pattern = self::compilePattern($rule);
        if ($pattern === null) {
            // 规则配置有误时放行，避免将所有用户拦截在外
            \Log::warning('invalid_password_strength_rule', ['rule' => $rule]);
            return true;
        }

        return preg_match($pattern, (string)$password) === 1;
    }
}
