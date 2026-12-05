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

    /** 密码传输加密使用的 RSA 公钥（PEM 格式）设置项名称 */
    const KEY_PASSWORD_RSA_PUBLIC_KEY = 'password_rsa_public_key';

    /** 密码传输加密使用的 RSA 私钥（PEM 格式）设置项名称 */
    const KEY_PASSWORD_RSA_PRIVATE_KEY = 'password_rsa_private_key';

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

    /**
     * 获取密码传输加密使用的 RSA 公钥（PEM 格式）
     *
     * @return string 未配置时返回空字符串
     */
    public static function passwordRsaPublicKey(): string
    {
        return trim(self::get(self::KEY_PASSWORD_RSA_PUBLIC_KEY));
    }

    /**
     * 获取密码传输加密使用的 RSA 私钥（PEM 格式）
     *
     * @return string 未配置时返回空字符串
     */
    public static function passwordRsaPrivateKey(): string
    {
        return trim(self::get(self::KEY_PASSWORD_RSA_PRIVATE_KEY));
    }

    /**
     * 是否启用了密码传输加密（公钥和私钥都配置时才启用）
     *
     * @return bool
     */
    public static function passwordEncryptionEnabled(): bool
    {
        return self::passwordRsaPublicKey() !== '' && self::passwordRsaPrivateKey() !== '';
    }

    /**
     * 使用 RSA 私钥解密前端提交的密码（Base64 编码的密文）
     *
     * @param string $payload Base64 编码的密文
     *
     * @return string|null 解密失败时返回 null
     */
    public static function decryptPassword(string $payload): ?string
    {
        $privateKey = self::passwordRsaPrivateKey();
        if ($privateKey === '') {
            return null;
        }

        $cipher = base64_decode($payload, true);
        if ($cipher === false || $cipher === '') {
            return null;
        }

        $key = openssl_pkey_get_private($privateKey);
        if ($key === false) {
            \Log::error('invalid_password_rsa_private_key', ['error' => openssl_error_string()]);
            return null;
        }

        $decrypted = '';
        if (!openssl_private_decrypt($cipher, $decrypted, $key, OPENSSL_PKCS1_PADDING)) {
            \Log::warning('password_decrypt_failed', ['error' => openssl_error_string()]);
            return null;
        }

        return $decrypted;
    }

    /**
     * 校验 RSA 公私钥配置
     *
     * @param string $publicKey
     * @param string $privateKey
     *
     * @return string|null 校验通过返回 null，否则返回错误信息
     */
    public static function validateRsaKeyPair(string $publicKey, string $privateKey): ?string
    {
        $publicKey = trim($publicKey);
        $privateKey = trim($privateKey);

        // 公钥和私钥必须同时配置或同时留空（同时留空表示密码明文传输）
        if (($publicKey === '') !== ($privateKey === '')) {
            return '公钥和私钥必须同时配置，或者同时留空以使用明文传输';
        }
        if ($publicKey === '') {
            return null;
        }

        $publicRes = @openssl_pkey_get_public($publicKey);
        if ($publicRes === false) {
            return '公钥不是合法的 PEM 格式，请粘贴完整的 RSA 公钥';
        }

        $privateRes = @openssl_pkey_get_private($privateKey);
        if ($privateRes === false) {
            return '私钥不是合法的 PEM 格式，请粘贴完整的、未加密的 RSA 私钥';
        }

        $publicDetails = openssl_pkey_get_details($publicRes);
        $privateDetails = openssl_pkey_get_details($privateRes);
        if (($publicDetails['type'] ?? null) !== OPENSSL_KEYTYPE_RSA
            || ($privateDetails['type'] ?? null) !== OPENSSL_KEYTYPE_RSA) {
            return '仅支持 RSA 类型的公私钥';
        }

        if (($privateDetails['bits'] ?? 0) < 1024) {
            return 'RSA 密钥长度至少为 1024 位';
        }

        if (($publicDetails['rsa']['n'] ?? '') !== ($privateDetails['rsa']['n'] ?? '')) {
            return '公钥与私钥不匹配，请检查是否来自同一对密钥';
        }

        return null;
    }
}
