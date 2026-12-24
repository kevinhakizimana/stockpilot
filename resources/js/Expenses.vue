<script setup>
import { onMounted, reactive, ref } from 'vue';
const props = defineProps({ request: Function });
const rows = ref([]), categories = ref([]), total = ref(0), error = ref(''), editing = ref(null);
const page = ref(1), lastPage = ref(1);
const filters = reactive({ from: '', to: '' });
const today = () => {
    const d = new Date();
    return [d.getFullYear(), String(d.getMonth()+1).padStart(2,'0'), String(d.getDate()).padStart(2,'0')].join('-');
};
const form = reactive({ description: '', category: '', amount: '', spent_on: today(), reference: '' });
const money = cents => new Intl.NumberFormat(undefined, { style:'currency', currency:'USD' }).format(Number(cents || 0)/100);
function reset() {
    editing.value = null;
    Object.assign(form, { description:'', category:'', amount:'', spent_on:today(), reference:'' });
}
async function load(number = 1) {
    try {
        const query = new URLSearchParams({ page: String(number) });
        if (filters.from) query.set('from', filters.from);
        if (filters.to) query.set('to', filters.to);
        const data = await props.request('/api/expenses?' + query);
        rows.value = data.expenses.data; page.value = data.expenses.current_page;
        lastPage.value = data.expenses.last_page; categories.value = data.categories; total.value = data.total_cents;
        error.value = '';
    } catch (e) { error.value = e.message; }
}
function edit(row) {
    editing.value = row.id;
    Object.assign(form, { description:row.description, category:row.category, amount:(Number(row.amount_cents)/100).toFixed(2), spent_on:row.spent_on, reference:row.reference || '' });
}
async function save() {
    try {
        const { amount, ...fields } = form;
        await props.request('/api/expenses' + (editing.value ? '/' + editing.value : ''), {
            method:editing.value ? 'PATCH' : 'POST',
            body:JSON.stringify({ ...fields, amount_cents:Math.round(Number(amount)*100) }),
        });
        reset(); await load();
    } catch (e) { error.value = e.message; }
}
async function remove(row) {
    if (!window.confirm('Delete this expense?')) return;
    try {
        await props.request('/api/expenses/' + row.id, { method:'DELETE' });
        if (editing.value === row.id) reset();
        await load(page.value);
    } catch (e) { error.value = e.message; }
}
onMounted(() => load());
</script>
<template>
    <section class="surface full-surface">
        <p class="eyebrow">OPERATING COSTS</p><h2>Expenses</h2>
        <p v-if="error" class="form-error" role="alert">{{ error }}</p>
        <form class="modal-form" @submit.prevent="save">
            <h3>{{ editing ? 'Edit expense' : 'Record expense' }}</h3>
            <div class="form-pair">
                <label>Description<input v-model="form.description" maxlength="160" required></label>
                <label>Category<input v-model="form.category" maxlength="80" required placeholder="Rent, utilities, transport"></label>
            </div>
            <div class="form-pair">
                <label>Amount USD<input v-model="form.amount" type="number" min="0.01" step="0.01" required></label>
                <label>Date<input v-model="form.spent_on" type="date" required></label>
            </div>
            <label>Reference<input v-model="form.reference" maxlength="120"></label>
            <div class="button-row"><button class="button primary">Save expense</button><button v-if="editing" type="button" class="button" @click="reset">Cancel</button></div>
        </form>
        <h3>Expense history</h3>
        <form class="form-pair" @submit.prevent="load()">
            <label>From<input v-model="filters.from" type="date"></label>
            <label>To<input v-model="filters.to" type="date"></label>
            <button class="button">Apply dates</button>
        </form>
        <p><strong>Total {{ money(total) }}</strong></p>
        <p v-for="category in categories" :key="category.category">{{ category.category }} · {{ money(category.amount_cents) }}</p>
        <p v-if="!rows.length">No expenses in this period.</p>
        <div v-for="row in rows" :key="row.id" class="row">
            <span><strong>{{ row.description }}</strong><small>{{ row.category }} · {{ row.spent_on }}</small></span>
            <span>{{ money(row.amount_cents) }}</span>
            <div class="button-row"><button class="button" @click="edit(row)">Edit</button><button class="button" @click="remove(row)">Delete</button></div>
        </div>
        <div class="button-row">
            <button class="button" :disabled="page <= 1" @click="load(page-1)">Previous</button>
            <span>Page {{ page }} of {{ lastPage }}</span>
            <button class="button" :disabled="page >= lastPage" @click="load(page+1)">Next</button>
        </div>
    </section>
</template>
