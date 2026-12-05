let mix = require('laravel-mix');

/*
 |--------------------------------------------------------------------------
 | Mix Asset Management
 |--------------------------------------------------------------------------
 |
 | Mix provides a clean, fluent API for defining some Webpack build steps
 | for your Laravel application. By default, we are compiling the Sass
 | file for the application as well as bundling up all the JS files.
 |
 */

mix.js('resources/assets/js/app.js', 'public/js').vue()
   // 密码传输加密（RSA 公钥加密），独立打包，供登录、注册、密码修改等页面使用
   .js('resources/assets/js/password-encrypt.js', 'public/assets/js')
   .sass('resources/assets/sass/app.scss', 'public/css');
