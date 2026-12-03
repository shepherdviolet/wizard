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

                <div class="form-group">
                    <button type="submit" class="btn btn-success btn-raised">保存</button>
                </div>
            </form>
        </div>
    </div>
@endsection
