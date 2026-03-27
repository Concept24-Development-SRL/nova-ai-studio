<template>
    <div class="ai-markdown" v-html="rendered" />
</template>

<script>
import { marked } from 'marked'
import hljs from 'highlight.js'

marked.setOptions({
    breaks: true,
    gfm: true,
})

const renderer = new marked.Renderer()

renderer.code = function (code, language) {
    const validLang = language && hljs.getLanguage(language) ? language : null
    const highlighted = validLang
        ? hljs.highlight(code, { language: validLang }).value
        : hljs.highlightAuto(code).value

    const langLabel = validLang ? `<span class="ai-code-lang">${validLang}</span>` : ''

    return `<pre><code class="hljs${validLang ? ' language-' + validLang : ''}">${highlighted}</code>${langLabel}</pre>`
}

marked.use({ renderer })

export default {
    props: {
        content: { type: String, default: '' },
    },

    computed: {
        rendered() {
            if (!this.content) { return '' }
            return marked.parse(this.content)
        },
    },
}
</script>

<style scoped>
/* Code block language badge */
:deep(.ai-code-lang) {
    position: absolute;
    top: 0.4rem;
    right: 0.75rem;
    font-size: 0.68rem;
    color: #64748b;
    font-family: 'JetBrains Mono', monospace;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}
</style>
