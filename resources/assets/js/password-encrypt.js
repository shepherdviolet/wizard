/**
 * Wizard
 *
 * @link      https://aicode.cc/
 * @copyright 管宜尧 <mylxsw@aicode.cc>
 */

/**
 * 密码传输加密
 *
 * 带有 data-password-encrypt="<公钥接口地址>" 属性的表单，在提交前从服务端
 * 获取 RSA 公钥，并将表单中的密码字段使用 RSA（PKCS#1 v1.5）加密后提交。
 * 服务端未配置公私钥（接口返回的 public_key 为空）时，保持明文提交。
 */
import JSEncrypt from 'jsencrypt';

(function () {
    'use strict';

    var keyCache = {};
    var DEFAULT_ERROR = '密码加密失败，请刷新页面后重试';

    /**
     * 获取公钥（同一接口地址只请求一次）
     *
     * @param {string}   url
     * @param {Function} callback function (error, publicKey)
     */
    function requestPublicKey(url, callback) {
        var cached = keyCache[url];
        if (cached) {
            if (cached.done) {
                callback(cached.error, cached.key);
            } else {
                cached.callbacks.push(callback);
            }
            return;
        }

        cached = keyCache[url] = { done: false, callbacks: [callback] };

        window.jQuery.ajax({
            url: url,
            type: 'GET',
            dataType: 'json',
            cache: false,
            headers: { 'Accept': 'application/json' }
        }).done(function (data) {
            cached.done = true;
            cached.key = data && typeof data.public_key === 'string' ? data.public_key : '';
            dispatch(cached);
        }).fail(function () {
            cached.done = true;
            cached.error = '无法获取密码加密公钥，请刷新页面后重试';
            dispatch(cached);
        });
    }

    function dispatch(cached) {
        var callbacks = cached.callbacks;
        cached.callbacks = [];
        for (var i = 0; i < callbacks.length; i++) {
            callbacks[i](cached.error, cached.key);
        }
    }

    function showError(form, message) {
        var box = form.querySelector('[data-password-encrypt-error]');
        if (!box) {
            box = document.createElement('div');
            box.className = 'alert alert-danger';
            box.setAttribute('data-password-encrypt-error', '1');
            form.insertBefore(box, form.firstChild);
        }
        box.textContent = message;
    }

    function clearError(form) {
        var box = form.querySelector('[data-password-encrypt-error]');
        if (box) {
            box.parentNode.removeChild(box);
        }
    }

    function passwordFields(form) {
        var inputs = form.querySelectorAll('input[type="password"]');
        var fields = [];
        for (var i = 0; i < inputs.length; i++) {
            if (inputs[i].name) {
                fields.push(inputs[i]);
            }
        }
        return fields;
    }

    function submitForm(form) {
        // 直接提交，避免再次触发 submit 事件导致重复加密
        HTMLFormElement.prototype.submit.call(form);
    }

    function onSubmit(event) {
        var form = event.currentTarget;
        var url = form.getAttribute('data-password-encrypt');
        var fields = passwordFields(form);
        if (!url || fields.length === 0) {
            return;
        }

        // 已经在加密/提交过程中，忽略重复提交
        if (form.getAttribute('data-password-encrypt-busy') === '1') {
            event.preventDefault();
            return;
        }

        event.preventDefault();
        clearError(form);
        form.setAttribute('data-password-encrypt-busy', '1');

        requestPublicKey(url, function (error, publicKey) {
            if (error) {
                form.removeAttribute('data-password-encrypt-busy');
                showError(form, error);
                return;
            }

            // 未配置公私钥，服务端按明文处理
            if (!publicKey) {
                submitForm(form);
                return;
            }

            var encryptor = new JSEncrypt();
            var originals = [];
            try {
                encryptor.setPublicKey(publicKey);

                for (var i = 0; i < fields.length; i++) {
                    var input = fields[i];
                    originals.push({ input: input, value: input.value });

                    if (!input.value) {
                        continue;
                    }

                    var encrypted = encryptor.encrypt(input.value);
                    if (!encrypted) {
                        throw new Error('密码过长，超过当前 RSA 密钥单次可加密的最大长度，请缩短密码后重试');
                    }
                    input.value = encrypted;
                }
            } catch (e) {
                for (var j = 0; j < originals.length; j++) {
                    originals[j].input.value = originals[j].value;
                }
                form.removeAttribute('data-password-encrypt-busy');
                showError(form, e && e.message ? e.message : DEFAULT_ERROR);
                return;
            }

            submitForm(form);
        });
    }

    function init() {
        if (!window.jQuery) {
            return;
        }

        var forms = document.querySelectorAll('form[data-password-encrypt]');
        for (var i = 0; i < forms.length; i++) {
            var form = forms[i];
            if (!form.getAttribute('data-password-encrypt')) {
                continue;
            }
            // 提前预取公钥，减少首次提交的等待
            requestPublicKey(form.getAttribute('data-password-encrypt'), function () {});
            form.addEventListener('submit', onSubmit);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());
