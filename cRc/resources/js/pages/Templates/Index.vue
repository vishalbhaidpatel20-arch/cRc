<script setup>
import PartialsFlash from '../../Components/Flash.vue';
import DataGrid from '../../Components/DataGrid.vue';
import PartialsPinButton from '../../Components/PinButton.vue';
import ComponentsModal from '../../Components/Modal.vue';
import TemplatesFields from '../../Components/Templates/Fields.vue';
import PartialsPager from '../../Components/Pager.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div hidden data-no-footer></div>
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center">
            <h2 style="margin:0">Message templates</h2>
            <template v-if="model.showIsAdmin"><a class="btn" id="new-template-link" data-modal="template-modal" :href="model.templatesCreateUrl">+ New template</a></template>
        </div>
        <PartialsFlash :model="model.flash" />
        <template v-if="model.showIsAdmin2"><p class="muted" style="margin:0">Placeholders: <template v-for="(item1, index1) in model.placeholders" :key="index1"><code :title="item1.desc">{{ item1.key }}</code> </template></p></template>

        <form method="GET" class="filters">
            <select name="channel">
                <option value="">Any channel</option>
                <template v-for="(item1, index1) in model.channels" :key="index1"><option :value="item1.ch" :selected="item1.selected">{{ item1.ch2 }}</option></template>
            </select>
            <select name="category">
                <option value="">Any category</option>
                <template v-for="(item1, index1) in model.categories" :key="index1"><option :value="item1.c" :selected="item1.selected2">{{ item1.c2 }}</option></template>
            </select>
            <template v-if="model.showIsAdmin3">
                <select name="status">
                    <option value="active" :selected="model.selected">Active</option>
                    <option value="inactive" :selected="model.selected2">Inactive</option>
                    <option value="all" :selected="model.selected3">All</option>
                </select>
            </template>

        </form>

        <div data-region="results">
        <DataGrid>
            <tr><th>Name</th><th>Category</th><th>Channel</th><th>Message</th><template v-if="model.showIsAdmin4"><th>Status</th><th></th></template></tr>
            <template v-if="model.templatesRows.length"><template v-for="(item1, index1) in model.templatesRows" :key="index1">
                <tr :class="item1.classes" :id="'template-' + (item1.template_id ?? '')">
                    <td>{{ item1.name }}<template v-if="item1.showHighlight"> <span class="pill green">New</span></template> <PartialsPinButton :model="item1.pinButton" /></td>
                    <td>{{ item1.category }}</td>
                    <td>{{ item1.channel }}</td>
                    <td><template v-if="item1.showSubject"><strong>{{ item1.subject }}</strong><br></template><span style="white-space:pre-wrap">{{ item1.body }}</span></td>
                    <template v-if="item1.showIsAdmin">
                        <td><span :class="'tag ' + (item1.is_active ?? '')">{{ item1.is_active2 }}</span></td>
                        <td style="white-space:nowrap">
                            <a :href="item1.templatesEditUrl" :data-modal="'template-edit-' + (item1.template_id2 ?? '')">Edit</a>
                            <form method="POST" :action="item1.templatesActiveUrl" style="display:inline">
                                <input type="hidden" name="_token" :value="item1.csrf_token"> <input type="hidden" name="_method" value="PATCH">
                                <button class="btn light" type="submit">{{ item1.is_active3 }}</button>
                            </form>
                        </td>
                    </template>
                </tr>
            </template></template><template v-else>
                <tr><td :colspan="model.isAdmin" class="muted">No templates found.</td></tr>
            </template>
        </DataGrid>

        <template v-if="model.showIsAdmin5">
            <template v-for="(item1, index1) in model.templatesRows2" :key="index1">
                <ComponentsModal :model="item1.modal">
                    <TemplatesFields :model="item1.fields" />
                </ComponentsModal>
            </template>
        </template>
        <PartialsPager :model="model.pager" />
        </div>
    </div>

    <template v-if="model.showIsAdmin6">
        <ComponentsModal :model="model.modal">
            <TemplatesFields :model="model.fields" />
        </ComponentsModal>
    </template>
</template>
