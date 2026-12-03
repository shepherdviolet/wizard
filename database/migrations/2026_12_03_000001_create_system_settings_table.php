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

        // 默认设置项：密码强度规则（正则表达式），空值表示不校验密码强度
        DB::table('wz_system_settings')->insert([
            'name'       => 'password_strength_rule',
            'value'      => '',
            'created_at' => now(),
            'updated_at' => now(),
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
