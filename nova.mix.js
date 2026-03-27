const mix  = require('laravel-mix')
const path = require('path')

class NovaAiStudioExtension {
    name() {
        return 'nova-ai-studio'
    }

    register(packageName) {
        this.packageName = packageName
    }

    webpackConfig(webpackConfig) {
        webpackConfig.externals = {
            vue: 'Vue',
        }

        webpackConfig.resolve = webpackConfig.resolve || {}
        webpackConfig.resolve.alias = {
            ...(webpackConfig.resolve.alias || {}),
            'laravel-nova': path.join(
                __dirname,
                '../../../vendor/laravel/nova/resources/js/mixins/packages.js'
            ),
        }

        webpackConfig.output = {
            ...(webpackConfig.output || {}),
            uniqueName: this.packageName || 'concept24/nova-ai-studio',
        }
    }
}

mix.extend('nova', new NovaAiStudioExtension())
