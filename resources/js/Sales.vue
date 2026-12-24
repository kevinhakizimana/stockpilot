<script setup>
import { computed, nextTick, onMounted, reactive, ref } from 'vue';
const props = defineProps({ request: Function, products: Array, locations: Array });
const emit = defineEmits(['changed']);
const sales = ref([]), customers = ref([]), cart = ref([]), selected = ref(null), error = ref(''), search = ref(''), report = ref(null);
const location = ref(''), customer = ref(''), method = ref('cash'), payment = ref(0), customerForm = reactive({ name:'', email:'', address:'' });
const showCustomer = ref(false);
const money = cents => new Intl.NumberFormat(undefined,{style:'currency',currency:'USD'}).format(Number(cents || 0)/100);
const productsFound = computed(() => props.products.filter(p => p.active && (p.name + ' ' + p.sku + ' ' + (p.barcode || '')).toLowerCase().includes(search.value.toLowerCase())).slice(0,30));
function lineTotal(l) {
    const net = Math.round(Number(l.product.selling_price)*100*Number(l.quantity)) - Math.round(Number(l.discount)*100);
    return { net, tax: Math.round(net*Number(l.product.tax_basis_points)/10000) };
}
const totals = computed(() => cart.value.reduce((a,l) => { const v=lineTotal(l); return {net:a.net+v.net,tax:a.tax+v.tax}; },{net:0,tax:0}));
async function load() {
    try { const [s,r] = await Promise.all([props.request('/api/sales'),props.request('/api/sales-report')]); sales.value=s.sales; customers.value=s.customers; report.value=r; error.value=''; }
    catch(e) { error.value=e.message; }
}
async function post(path, body) {
    try { const result=await props.request(path,{method:'POST',body:JSON.stringify(body)}); await load(); emit('changed'); return result; }
    catch(e) { error.value=e.message; return null; }
}
function add(p) {
    const existing=cart.value.find(l=>l.product.id===p.id);
    if (existing) existing.quantity=Number(existing.quantity)+1;
    else cart.value.push({product:p,quantity:1,discount:0});
}
async function checkout() {
    const result=await post('/api/sales',{location_id:Number(location.value),customer_id:customer.value ? Number(customer.value) : null,
        lines:cart.value.map(l=>({product_id:l.product.id,quantity:Number(l.quantity),discount_cents:Math.round(Number(l.discount)*100)})),
        payment_method:method.value,payment_cents:Math.round(Number(payment.value)*100)});
    if (result) { selected.value=result; cart.value=[]; payment.value=0; }
}
async function addCustomer() {
    if (await post('/api/customers',customerForm)) { Object.assign(customerForm,{name:'',email:'',address:''}); showCustomer.value=false; }
}
async function record(kind) {
    const amount=Number(window.prompt('Amount in USD'));
    if (!Number.isFinite(amount) || amount<=0) return;
    const result=await post('/api/sales/'+selected.value.id+'/'+kind,{method:method.value,amount_cents:Math.round(amount*100)});
    if (result) selected.value=result;
}
async function returnLine(l) {
    const quantity=Number(window.prompt('Quantity to return'));
    if (!Number.isFinite(quantity) || quantity<=0 || !window.confirm('Return stock for this line?')) return;
    const result=await post('/api/sales/'+selected.value.id+'/returns',{line_id:l.id,quantity});
    if (result) selected.value=result;
}
async function printReceipt() { await nextTick(); window.print(); }
onMounted(load);
</script>
<template>
    <section class="surface full-surface sales-workspace">
        <p v-if="error" class="form-error" role="alert">{{ error }}</p>
        <p class="eyebrow">CHECKOUT</p><h2>Point of sale</h2>
        <label>Stock location<select v-model="location"><option value="">Select location</option><option v-for="l in locations" :key="l.id" :value="l.id">{{ l.name }}</option></select></label>
        <label>Customer<select v-model="customer"><option value="">Walk-in customer</option><option v-for="c in customers" :key="c.id" :value="c.id">{{ c.name }}</option></select></label>
        <button class="button" @click="showCustomer=!showCustomer">Add customer</button>
        <form v-if="showCustomer" class="modal-form" @submit.prevent="addCustomer">
            <label>Name<input v-model="customerForm.name" required></label><label>Email<input v-model="customerForm.email" type="email"></label>
            <label>Address<input v-model="customerForm.address"></label><button class="button primary">Save customer</button>
        </form>
        <label>Search product, SKU or barcode<input v-model="search" placeholder="Scan or type"></label>
        <div class="location-grid"><button v-for="p in productsFound" :key="p.id" class="button" @click="add(p)">{{ p.name }} · {{ money(Number(p.selling_price)*100) }}</button></div>
        <h2>Cart</h2>
        <form class="modal-form" @submit.prevent="checkout">
            <div v-for="(l,i) in cart" :key="l.product.id" class="location-card">
                <strong>{{ l.product.name }}</strong><div class="form-pair">
                <label>Quantity<input v-model.number="l.quantity" type="number" min="0.001" step="0.001" required></label>
                <label>Line discount USD<input v-model.number="l.discount" type="number" min="0" step="0.01" required></label></div>
                <button type="button" class="button" @click="cart.splice(i,1)">Remove</button>
            </div>
            <p>Subtotal {{ money(totals.net) }} · Tax {{ money(totals.tax) }} · Total {{ money(totals.net+totals.tax) }}</p>
            <div class="form-pair"><label>Payment method<select v-model="method"><option>cash</option><option>card</option><option>bank</option><option>other</option></select></label>
            <label>Initial payment USD<input v-model.number="payment" type="number" min="0" step="0.01" required></label></div>
            <button class="button primary" :disabled="!cart.length || !location">Complete sale</button>
        </form>
        <h2>Financial summary</h2><p v-if="report">Net revenue {{ money(report.net_revenue_cents) }} · Cost of goods {{ money(report.cost_of_goods_cents) }} · Gross profit {{ money(report.gross_profit_cents) }}</p>
        <h2>Sales history</h2>
        <div v-for="s in sales" :key="s.id" class="row"><strong>{{ s.invoice_number }}</strong><span>{{ money(s.total_cents) }}</span><button class="button" @click="selected=s">Details</button></div>
        <div v-if="selected" class="location-card">
            <section class="print-receipt"><h2>StockPilot receipt</h2><p>{{ selected.invoice_number }} · {{ selected.created_at }}</p>
                <p v-for="l in selected.lines" :key="l.id">{{ l.name }} · {{ l.quantity }} × {{ money(l.unit_price_cents) }} · tax {{ money(l.tax_cents) }}</p>
                <strong>Total {{ money(selected.total_cents) }}</strong><p>Balance {{ money(selected.balance_cents) }}</p></section>
            <div v-for="l in selected.lines" :key="l.id"><button v-if="Number(l.returned_quantity)<Number(l.quantity)" class="button" @click="returnLine(l)">Return {{ l.name }}</button></div>
            <button v-if="selected.balance_cents>0" class="button" @click="record('payments')">Record payment</button>
            <button v-if="selected.balance_cents<0" class="button" @click="record('refunds')">Record refund</button>
            <button class="button" @click="printReceipt">Print receipt</button><button class="button" @click="selected=null">Close</button>
        </div>
    </section>
</template>
<style>
@media print { body * { visibility:hidden } .print-receipt, .print-receipt * { visibility:visible } .print-receipt { position:absolute;left:0;top:0;width:100% } }
</style>
