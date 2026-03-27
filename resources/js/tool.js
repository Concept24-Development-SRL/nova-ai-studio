import ElementPlus from 'element-plus'
import 'element-plus/dist/index.css'
import AiStudio from './pages/AiStudio.vue'

Nova.booting((app) => {
    app.use(ElementPlus)
    Nova.inertia('NovaAiStudio', AiStudio)
})
