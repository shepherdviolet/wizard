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
    <div class="card card-white">
        <div class="card-header">系统设置</div>
        <div class="card-body">
            <form method="post" action="{{ wzRoute('admin:settings:save') }}" style="max-width: 720px;">
                {{ csrf_field() }}
                <div class="form-group">
                    <label for="password-strength-rule" class="bmd-label-floating">密码强度规则（正则表达式）</label>
                    <input id="password-strength-rule" type="text" name="password_strength_rule" class="form-control"
                           value="{{ old('password_strength_rule', $password_strength_rule) }}"
                           placeholder="^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9\W]).{8,}$">
                    <small class="form-text text-muted">
                        留空表示不校验密码强度，应用于：注册、修改密码、管理员创建用户、管理员重置密码。<br>
                        可填完整正则（如 <code>/…/i</code>），也可只填规则内容（保存时自动用 <code>~</code> 包裹）。<br>
                        示例 · 8位以上，含大写字母、小写字母，以及数字或特殊字符：<br>
                        <code>^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9\W]).{8,}$</code>
                    </small>
                    @if($password_strength_rule === '')
                        <div class="mt-2"><span class="badge badge-secondary">当前状态：未启用密码强度校验</span></div>
                    @else
                        <div class="mt-2"><span class="badge badge-success">当前状态：已启用密码强度校验</span></div>
                    @endif
                </div>

                @if($errors->has('password_strength_rule'))
                    <div class="invalid-feedback d-block">{{ $errors->first('password_strength_rule') }}</div>
                @endif

                <hr>

                <div class="form-group">
                    <label for="password-rsa-public-key" class="bmd-label-floating">密码传输加密公钥（PEM 格式）</label>
                    <textarea id="password-rsa-public-key" name="password_rsa_public_key" class="form-control"
                              rows="8" style="font-family: monospace; font-size: 12px;"
                              placeholder="-----BEGIN PUBLIC KEY-----">{{ old('password_rsa_public_key', $password_rsa_public_key) }}</textarea>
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
                              placeholder="-----BEGIN RSA PRIVATE KEY-----">{{ old('password_rsa_private_key', $password_rsa_private_key) }}</textarea>
                    <small class="form-text text-muted">
                        私钥仅保存在服务端，用于解密前端提交的密码，请勿泄露。<br>
                        支持 PKCS#1（<code>BEGIN RSA PRIVATE KEY</code>）和 PKCS#8（<code>BEGIN PRIVATE KEY</code>）格式，密钥长度至少 1024 位。<br>
                        系统默认密钥硬编码在数据库迁移文件中，正式环境建议重新生成并替换。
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
                </div>
            </form>
        </div>
    </div>
@endsection
