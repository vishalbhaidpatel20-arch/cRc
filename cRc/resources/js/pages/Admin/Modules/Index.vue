<script setup>
import PartialsFlash from '../../../Components/Flash.vue';
import DataGrid from '../../../Components/DataGrid.vue';
import PartialsPinButton from '../../../Components/PinButton.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div hidden data-no-footer></div>
    <div class="card">
        <h2 style="margin:0">Product modules</h2>
        <PartialsFlash :model="model.flash" />

    <div data-region="results">
        <form method="POST" :action="model.adminModulesStoreUrl" class="filters">
            <input type="hidden" name="_token" :value="model.csrf_token">
            <input name="name" :value="model.inputName" placeholder="New module name" required maxlength="100" style="flex:1;min-width:180px">
            <input name="description" :value="model.inputDescription" placeholder="Description (optional)" maxlength="255" style="flex:2;min-width:200px">
            <button class="btn" type="submit">Add module</button>
        </form>
        <template v-if="model.errorName"><div class="error">{{ model.message }}</div></template>

        <DataGrid>
            <tr><th data-flex="2">Name</th><th data-flex="3">Description</th><th>Contacts</th><th data-nosort></th></tr>
            <template v-if="model.modulesRows.length"><template v-for="(item1, index1) in model.modulesRows" :key="index1">

                <tr :id="'module-row-' + (item1.module_id ?? '')">
                    <td><input :form="'module-form-' + (item1.module_id2 ?? '')" name="name" :value="item1.name" required maxlength="100" style="padding:.4rem;border:1px solid #cbd2d9;border-radius:6px;width:100%"> <PartialsPinButton :model="item1.pinButton" /></td>
                    <td><input :form="'module-form-' + (item1.module_id3 ?? '')" name="description" :value="item1.description" maxlength="255" style="padding:.4rem;border:1px solid #cbd2d9;border-radius:6px;width:100%"></td>
                    <td>{{ item1.contacts_count }}</td>
                    <td><button :form="'module-form-' + (item1.module_id4 ?? '')" class="btn outline" type="submit">Save</button></td>
                </tr>
            </template></template><template v-else>
                <tr><td colspan="4" class="muted">No modules yet. Add the first one above.</td></tr>
            </template>
        </DataGrid>
        <template v-for="(item1, index1) in model.modulesRows2" :key="index1">
            <form :id="'module-form-' + (item1.module_id5 ?? '')" method="POST" :action="item1.adminModulesUpdateUrl"><input type="hidden" name="_token" :value="item1.csrf_token"> <input type="hidden" name="_method" value="PUT"></form>
        </template>
    </div>
    </div>
</template>
