<template>
    <el-select
        :model-value="modelValue"
        filterable
        :teleported="false"
        :placeholder="placeholder"
        :loading="loading"
        class="model-selector"
        popper-class="model-selector-dropdown"
        @update:model-value="$emit('update:modelValue', $event)"
    >
        <!-- Grouped models (array of {label, options}) -->
        <template v-if="isGrouped">
            <el-option-group
                v-for="group in models"
                :key="group.label"
                :label="group.label"
            >
                <el-option
                    v-for="opt in group.options"
                    :key="opt.id"
                    :label="opt.name"
                    :value="opt.id"
                />
            </el-option-group>
        </template>

        <!-- Flat models (array of {id, name}) -->
        <template v-else>
            <el-option
                v-for="opt in models"
                :key="opt.id"
                :label="opt.name"
                :value="opt.id"
            />
        </template>
    </el-select>
</template>

<script>
import { ElSelect, ElOption, ElOptionGroup } from 'element-plus'

export default {
    components: { ElSelect, ElOption, ElOptionGroup },

    props: {
        modelValue: { type: String, default: '' },
        models: { type: Array, default: () => [] },
        loading: { type: Boolean, default: false },
        placeholder: { type: String, default: 'Selectează model...' },
    },

    emits: ['update:modelValue'],

    computed: {
        isGrouped() {
            // Grouped if first item has a 'label' and 'options' keys
            return this.models.length > 0 && 'options' in (this.models[0] || {})
        },
    },
}
</script>

<style scoped>
.model-selector {
    width: 100%;
}
</style>
