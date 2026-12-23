<script setup>
import { onMounted, reactive, ref } from 'vue';
const props = defineProps({ request: Function, products: Array, locations: Array });
const emit = defineEmits(['changed']);
const suppliers = ref([]);
const orders = ref([]);
const error = ref('');
const supplier = reactive({ name: '', email: '' });
const order = reactive({ supplier_id: '', product_id: '', quantity: 1, unit_cost: 0, expected_on: '' });
const receiving = ref(null);
const location = ref('');
async function load() {
    try { const result = await props.request('/api/purchasing'); suppliers.value = result.suppliers; orders.value = result.orders; error.value = ''; }
    catch (e) { error.value = e.message; }
}
async function send(path, method, body) {
    try { await props.request(path, { method, body: JSON.stringify(body) }); await load(); emit('changed'); return true; }
    catch (e) { error.value = e.message; return false; }
}
async function addSupplier() {
    if (await send('/api/suppliers', 'POST', supplier)) Object.assign(supplier, { name: '', email: '' });
}
async function addOrder() {
    if (await send('/api/purchase-orders', 'POST', order)) Object.assign(order, { supplier_id: '', product_id: '', quantity: 1, unit_cost: 0, expected_on: '' });
}
async function change(id, status) {
    if (status === 'received') { receiving.value = id; location.value = ''; return; }
    if (await send('/api/purchase-orders/' + id, 'PATCH', { status })) receiving.value = null;
}
async function receive() {
    if (await send('/api/purchase-orders/' + receiving.value, 'PATCH', { status: 'received', location_id: location.value })) receiving.value = null;
}
onMounted(load);
</script>
<template>
    <section class="surface full-surface">
        <p v-if="error" class="form-error" role="alert">{{ error }}</p>
        <h2>Suppliers</h2>
        <form class="modal-form" @submit.prevent="addSupplier">
            <div class="form-pair"><label>Supplier name<input v-model.trim="supplier.name" required maxlength="160"></label><label>Email<input v-model.trim="supplier.email" type="email"></label></div>
            <button class="button primary">Add supplier</button>
        </form>
        <p>{{ suppliers.map(s => s.name).join(' · ') || 'No suppliers yet.' }}</p>
        <h2>Purchase orders</h2>
        <form class="modal-form" @submit.prevent="addOrder">
            <div class="form-pair"><label>Supplier<select v-model="order.supplier_id" required><option value="">Select supplier</option><option v-for="s in suppliers" :key="s.id" :value="s.id">{{ s.name }}</option></select></label>
            <label>Product<select v-model="order.product_id" required><option value="">Select product</option><option v-for="p in products" :key="p.id" :value="p.id">{{ p.name }} · {{ p.sku }}</option></select></label></div>
            <div class="form-pair"><label>Quantity<input v-model="order.quantity" type="number" min="0.001" step="0.001" required></label><label>Unit cost<input v-model="order.unit_cost" type="number" min="0" step="0.01" required></label></div>
            <label>Expected date<input v-model="order.expected_on" type="date"></label>
            <button class="button primary">Create draft order</button>
        </form>
        <form v-if="receiving" class="modal-form" @submit.prevent="receive">
            <label>Receiving location<select v-model="location" required><option value="">Select location</option><option v-for="l in locations" :key="l.id" :value="l.id">{{ l.name }}</option></select></label>
            <button class="button primary">Receive into stock</button><button type="button" class="button" @click="receiving = null">Cancel</button>
        </form>
        <div v-for="o in orders" :key="o.id" class="location-card">
            <strong>PO-{{ o.id }} · {{ o.supplier_name }}</strong>
            <p>{{ o.product_name }} · {{ o.quantity }} units · {{ o.status }}</p>
            <button v-if="o.status === 'draft'" class="button" @click="change(o.id, 'ordered')">Mark ordered</button>
            <button v-if="o.status === 'ordered'" class="button" @click="change(o.id, 'received')">Receive</button>
            <button v-if="['draft','ordered'].includes(o.status)" class="button" @click="change(o.id, 'cancelled')">Cancel</button>
        </div>
        <p v-if="!orders.length">No purchase orders yet.</p>
    </section>
</template>
