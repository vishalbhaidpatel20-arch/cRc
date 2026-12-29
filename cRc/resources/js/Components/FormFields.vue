<script setup>
import PartialsTextField from '../Components/TextField.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <template v-for="(item1, index1) in model.dataRows" :key="index1">

            <template v-if="item1.showType">
                <label>{{ item1.label }}{{ item1.required }}</label>
                <select :name="item1.name" :required="item1.required2">
                    <template v-if="item1.showEmpty"><option value="">{{ item1.empty }}</option></template>
                    <template v-for="(item2, index2) in item1.optionsRows" :key="index2">
                        <option :value="item2.optValue" :selected="item2.selected">{{ item2.optLabel }}</option>
                    </template>
                </select>
                <template v-if="item1.errorErrorKey"><div class="error">{{ item1.message }}</div></template>

            </template><template v-else-if="item1.showType2">
                <label>{{ item1.label2 }}</label>
                <template v-if="item1.showValue">
                    <div style="display:flex;align-items:center;gap:.8rem;margin:.3rem 0">
                        <img :src="item1.value" alt="Current logo" style="width:48px;height:48px;object-fit:contain;border:1px solid #e8eaf0;border-radius:10px;background:#fff">
                        <label style="display:inline-flex;align-items:center;gap:.3rem;font-weight:400"><input type="checkbox" name="remove_logo" value="1" style="width:auto;margin:0"> Remove this logo</label>
                    </div>
                </template>
                <input type="file" :name="item1.name2" accept="image/png,image/jpeg,image/webp">
                <template v-if="item1.errorErrorKey2"><div class="error">{{ item1.message2 }}</div></template>

            </template><template v-else-if="item1.showType3">

                <label>{{ item1.label3 }}</label>
                <div style="margin:.3rem 0 .8rem">
                    <template v-if="item1.optionsRows2.length"><template v-for="(item2, index2) in item1.optionsRows2" :key="index2">
                        <label style="display:inline-flex;align-items:center;gap:.3rem;margin-right:1rem;font-weight:400">
                            <input type="checkbox" :name="(item2.name ?? '') + '[]'" :value="item2.optValue2" style="width:auto;margin:0" :checked="item2.checked"> {{ item2.optLabel2 }}
                        </label>
                    </template></template><template v-else>
                        <span class="muted">{{ item1.none }}</span>
                    </template>
                </div>
                <template v-if="item1.errorErrorKey3"><div class="error">{{ item1.message3 }}</div></template>

            </template><template v-else-if="item1.showType4">
                <label style="display:block;margin-bottom:1rem">
                    <input type="checkbox" :name="item1.name3" value="1" style="width:auto;margin:0 .4rem 0 0" :checked="item1.checked"> {{ item1.label4 }}
                </label>

            </template><template v-else>
                <PartialsTextField :model="item1.textField" />
        </template>

    </template>
</template>
