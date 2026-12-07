@extends('layouts.admin')

@section('title', '系统设置')
@section('breadcrumb')
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ wzRoute('user:home') }}">@lang('common.home')</a></li>
        <li class="breadcrumb-item">系统管理</li>
        <li class="breadcrumb-item active">系统设置</li>
    </ol>
@endsection
@section('admin-content')
    @php
        // 输入框展示 old 值（上次提交失败时保留），但“当前状态”只反映数据库中已生效的配置
        $displayedStrengthRule = old('password_strength_rule', $password_strength_rule);
        $strengthRulePending = $displayedStrengthRule !== $password_strength_rule;
    @endphp
    <div class="card card-white">
        <div class="card-header">系统设置</div>
        <div class="card-body">
            <form method="post" action="{{ wzRoute('admin:settings:save') }}" style="max-width: 720px;">
                {{ csrf_field() }}
                <div class="form-group">
                    <label for="password-strength-rule" class="bmd-label-floating">密码强度规则（正则表达式）</label>
                    <input id="password-strength-rule" type="text" name="password_strength_rule" class="form-control"
                           value="{{ $displayedStrengthRule }}">
                    <small class="form-text text-muted">
                        留空表示不校验密码强度，应用于：注册、修改密码、管理员创建用户、管理员重置密码。<br>
                        可填完整正则（如 <code>/…/i</code>），也可只填规则内容（保存时自动用 <code>~</code> 包裹）。<br>
                        示例（需要时请复制填写，留空即不启用）· 8位以上，含大写字母、小写字母，以及数字或特殊字符：<br>
                        <code>^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9\W]).{8,}$</code>
                    </small>
                    @if($password_strength_rule === '')
                        <div class="mt-2"><span class="badge badge-secondary">当前状态：未启用密码强度校验</span></div>
                    @else
                        <div class="mt-2"><span class="badge badge-success">当前状态：已启用密码强度校验</span></div>
                    @endif
                    @if($strengthRulePending)
                        <div class="mt-2"><span class="badge badge-warning">输入框中的规则尚未保存，保存成功后才生效</span></div>
                    @endif
                </div>

                @if($errors->has('password_strength_rule'))
                    <div class="invalid-feedback d-block">{{ $errors->first('password_strength_rule') }}</div>
                @endif

                <hr>

                <div class="form-group">
                    <label for="password-rsa-public-key" class="bmd-label-floating">密码传输加密公钥（PEM 格式）</label>
                    <textarea id="password-rsa-public-key" name="password_rsa_public_key" class="form-control"
                              rows="8" style="font-family: monospace; font-size: 12px;">{{ old('password_rsa_public_key', $password_rsa_public_key) }}</textarea>
                    <small class="form-text text-muted">
                        登录、注册、修改密码、重置密码时，前端会使用该公钥加密密码后再提交（RSA1024，PKCS#1 v1.5）。<br>
                        公钥和私钥必须同时配置；两者都留空时密码将明文传输。<br>
                        使用默认 RSA1024 密钥时，单次最多加密 117 字节（约 39 个汉字）；密钥更长时上限相应增大。
                    </small>
                </div>

                <div class="form-group">
                    <label for="password-rsa-private-key" class="bmd-label-floating">密码传输加密私钥（PEM 格式）</label>
                    <textarea id="password-rsa-private-key" name="password_rsa_private_key" class="form-control"
                              rows="12" style="font-family: monospace; font-size: 12px;"
                              autocomplete="off" spellcheck="false"
                              @if($password_rsa_private_key_configured) data-private-key-masked="1" @endif>{{ $password_rsa_private_key_masked }}</textarea>
                    <small class="form-text text-muted">
                        出于安全考虑，后端不会把私钥明文返回到页面，输入框中只显示中间的 <code>******</code> 脱敏值。<br>
                        不需要修改私钥时直接点击保存即可，系统会保留数据库中的原私钥，不会把脱敏值存入数据库。<br>
                        手工替换私钥时请先全选输入框内容（Ctrl+A）再粘贴完整私钥，输入框此时即恢复为明文输入状态。<br>
                        支持 PKCS#1（<code>BEGIN RSA PRIVATE KEY</code>）和 PKCS#8（<code>BEGIN PRIVATE KEY</code>）格式，密钥长度至少 1024 位。<br>
                        也可以点击“随机生成公私钥”，由服务端生成一对新的 RSA1024 密钥并直接保存。
                    </small>
                    @if($password_encryption_enabled)
                        <div class="mt-2"><span class="badge badge-success">当前状态：已启用密码传输加密</span></div>
                    @else
                        <div class="mt-2"><span class="badge badge-secondary">当前状态：未启用密码传输加密（明文传输）</span></div>
                    @endif
                </div>

                @if($errors->has('password_rsa_public_key'))
                    <div class="invalid-feedback d-block">{{ $errors->first('password_rsa_public_key') }}</div>
                @endif
                @if($errors->has('password_rsa_private_key'))
                    <div class="invalid-feedback d-block">{{ $errors->first('password_rsa_private_key') }}</div>
                @endif

                <div class="form-group">
                    <button type="submit" class="btn btn-success btn-raised">保存</button>
                    <button type="button" class="btn btn-primary btn-raised ml-2"
                            wz-form-submit data-form="#form-generate-rsa-key-pair"
                            data-confirm="将随机生成一对新的 RSA1024 公私钥并直接保存，替换当前配置的公私钥；更换后新的密码提交会立即使用新密钥，页面中尚未保存的其他修改也会丢失。确定继续吗？">
                        <i class="fa fa-key"></i> 随机生成公私钥
                    </button>
                </div>
            </form>
            <form method="post" action="{{ wzRoute('admin:settings:generate-rsa-key-pair') }}" id="form-generate-rsa-key-pair">
                {{ csrf_field() }}
            </form>
        </div>
    </div>
@endsection

@push('script')
    <script>
        $(function () {
            var privateKeyField = document.getElementById('password-rsa-private-key');
            if (!privateKeyField) {
                return;
            }

            // 脱敏状态下聚焦时全选，方便直接粘贴或输入新私钥
            privateKeyField.addEventListener('focus', function () {
                if (privateKeyField.getAttribute('data-private-key-masked') === '1') {
                    window.setTimeout(function () {
                        privateKeyField.select();
                    }, 0);
                }
            });

            // 首次手工输入时清除脱敏占位内容，之后输入框中的内容即为明文
            privateKeyField.addEventListener('input', function () {
                if (privateKeyField.getAttribute('data-private-key-masked') !== '1') {
                    return;
                }

                if (privateKeyField.value.indexOf('******') !== -1) {
                    privateKeyField.value = '';
                }
                privateKeyField.removeAttribute('data-private-key-masked');
            });
        });
    </script>
@endpush
