<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateSystemSettingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('wz_system_settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 100)->comment('设置项名称')->unique();
            $table->text('value')->nullable()->comment('设置项值');
            $table->timestamps();
        });

        // 默认密码传输加密使用的 RSA1024 密钥对（PEM 格式）。
        // 为空时前端明文提交密码，便于兼容未配置密钥的旧数据；管理员可在“系统设置”中替换。
        $rsaPublicKey = <<<'PEM'
-----BEGIN PUBLIC KEY-----
MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQC1xgyxcO/GHnrb0NcCJLVrwXMj
PeEpIMSDIRlnCqzErV1XAiaNRn0t/3rilzNjlMDR937vNxOIYLX+Dw0C0INyDFVp
Kd+ydUm1Q8kLbNstHfzVK5a3FwksblxYv8eQkb+3+2aVdfUdg1A5UEt9SkY/LciX
usrgx3KfNHNFwAB0SQIDAQAB
-----END PUBLIC KEY-----
PEM;

        $rsaPrivateKey = <<<'PEM'
-----BEGIN RSA PRIVATE KEY-----
MIICXgIBAAKBgQC1xgyxcO/GHnrb0NcCJLVrwXMjPeEpIMSDIRlnCqzErV1XAiaN
Rn0t/3rilzNjlMDR937vNxOIYLX+Dw0C0INyDFVpKd+ydUm1Q8kLbNstHfzVK5a3
FwksblxYv8eQkb+3+2aVdfUdg1A5UEt9SkY/LciXusrgx3KfNHNFwAB0SQIDAQAB
AoGBAJnS88LlM8OQ359NZ+YkcnKxzmGwZ+6KEEJ3rCuK2RHHNAoBg+ZiFGTsom1G
TvKiW1pT+1MsZJcwYFKTIguTsOdRcaQm5p/CmDdUP9rZuwR6VbJyT2S4VCjX934H
4+f9zNrATXlufcxJKGYguEhSHTwQ+yWb8oDVXGs68kkuQ6yRAkEA2eFCgeTSjBy+
EZ/fhcXtJTcUeQsRYZRO8LUDg4S5OO5feBtpLH1RjvZ36qdr4uQpfLDb6Avoqw9k
31a5W6zS0wJBANWTmxrGWfgYL1xMg+l+Pjrc2OdE/bCdbLavx7aquAZH5iScRros
njAKcD5gNXiQ0yzSbV/5iFmzMREMD0dokvMCQQCYqMNvvcNkVrM6KBl2YpLhc3FN
ylp4U3DoKPx4RyN8Z1DPF+2eNYRSthCZgosOI62J52V9dfKlAJk9/0bKnBHvAkBg
ZpCS5EbFubzez1aXNLlH/lkVAknzxwrD5tGhPKt1gkx55+PwsqTwEDYboXdhJRV8
XLqroEkQG9ag2C2pUKVLAkEAkE6Eua6YxpSCJVcNJVbMMw/fm2el6cDAObZ4ucZl
fwiOcPqZnC2TnmkMvfzyyLMPQZYdlUp7Va0p6bviGLtTNg==
-----END RSA PRIVATE KEY-----
PEM;

        DB::table('wz_system_settings')->insert([
            // 密码强度规则（正则表达式），空值表示不校验密码强度
            [
                'name'       => 'password_strength_rule',
                'value'      => '',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 密码传输加密使用的 RSA 公钥 / 私钥（PEM 格式），均为空时密码明文传输
            [
                'name'       => 'password_rsa_public_key',
                'value'      => $rsaPublicKey,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name'       => 'password_rsa_private_key',
                'value'      => $rsaPrivateKey,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('wz_system_settings');
    }
}
