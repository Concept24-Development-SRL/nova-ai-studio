const mix = require('laravel-mix')

require('./nova.mix')

mix
    .setPublicPath('dist')
    .js('resources/js/tool.js', 'js/nova-ai-studio.js')
    .vue({ version: 3 })
    .css('resources/css/tool.css', 'css/nova-ai-studio.css')
    .copy('node_modules/element-plus/dist/index.css', 'dist/css/element-plus.css')
    .nova('concept24/nova-ai-studio')
