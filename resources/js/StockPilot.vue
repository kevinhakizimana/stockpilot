<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import Purchasing from './Purchasing.vue';
import Sales from './Sales.vue';
import Expenses from './Expenses.vue';

const appRoot = document.querySelector('#app');
const userName = appRoot?.dataset.user || 'Inventory manager';
const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
const state = reactive({ loading: true, busy: false, error: '', success: '', products: [], locations: [], movements: [], summary: { skuCount: 0, lowStockCount: 0, onHandUnits: 0, inventoryValue: 0 } });
const page = ref('Overview');
const search = ref('');
const category = ref('All categories');
const modal = ref('');
const formError = ref('');
const productForm = reactive({ sku: '', name: '', category: 'General', unit: 'unit', reorder_point: '5', unit_cost: '0', selling_price: '0', tax_basis_points: 0, barcode: '', description: '' });
const locationForm = reactive({ name: '', code: '', address: '' });
const stockForm = reactive({ product_id: '', location_id: '', type: 'receive', quantity: '1', reference: '', note: '' });
const transferForm = reactive({ product_id: '', source_location_id: '', destination_location_id: '', quantity: '1', reference: '', note: '' });

const categories = computed(() => ['All categories', ...new Set(state.products.map((product) => product.category))]);
const visibleProducts = computed(() => state.products.filter((product) => {
    const match = `${product.name} ${product.sku} ${product.category}`.toLowerCase().includes(search.value.trim().toLowerCase());
    return match && (category.value === 'All categories' || product.category === category.value);
}));
const lowProducts = computed(() => state.products.filter((product) => product.low_stock));
const money = (value) => new Intl.NumberFormat(undefined, { style: 'currency', currency: 'USD', maximumFractionDigits: 2 }).format(Number(value || 0));
const quantity = (value) => Number(value || 0).toLocaleString(undefined, { maximumFractionDigits: 3 });
const dateTime = (value) => new Date(value).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' });

async function request(path, options = {}) {
    const response = await fetch(path, {
        credentials: 'same-origin',
        ...options,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf,
            ...(options.headers || {}),
        },
    });
    const payload = response.status === 204 ? null : await response.json().catch(() => ({}));
    if (!response.ok) {
        if (response.status === 419) throw new Error('Your session expired. Reload and sign in again.');
        if (response.status === 422 && payload.errors) throw new Error(Object.values(payload.errors).flat().join(' '));
        throw new Error(payload.message || 'The request could not be completed.');
    }
    return payload;
}

async function load() {
    state.loading = true;
    state.error = '';
    try {
        const result = await request('/api/dashboard');
        Object.assign(state, result);
    } catch (error) {
        state.error = error.message;
    } finally {
        state.loading = false;
    }
}

function showModal(name) {
    formError.value = '';
    modal.value = name;
    if (name === 'stock') {
        stockForm.product_id = state.products[0]?.id || '';
        stockForm.location_id = state.locations[0]?.id || '';
    }
    if (name === 'transfer') {
        transferForm.product_id = state.products[0]?.id || '';
        transferForm.source_location_id = state.locations[0]?.id || '';
        transferForm.destination_location_id = state.locations.find((location) => location.id !== Number(transferForm.source_location_id))?.id || '';
    }
}

async function submitProduct() {
    await submit('/api/products', productForm, 'Product created.');
    Object.assign(productForm, { sku: '', name: '', category: 'General', unit: 'unit', reorder_point: '5', unit_cost: '0', selling_price: '0', tax_basis_points: 0, barcode: '', description: '' });
}

async function submitLocation() {
    await submit('/api/locations', locationForm, 'Location added.');
    Object.assign(locationForm, { name: '', code: '', address: '' });
}

async function submitStock() {
    if (!window.confirm(`${stockForm.type === 'receive' ? 'Receive' : 'Issue'} ${quantity(stockForm.quantity)} ${state.products.find((item) => item.id === Number(stockForm.product_id))?.unit || 'units'}?`)) return;
    await submit('/api/stock/adjust', stockForm, 'Stock movement recorded.');
}

async function submitTransfer() {
    if (transferForm.source_location_id === transferForm.destination_location_id) {
        formError.value = 'Choose two different stock locations.';
        return;
    }
    if (!window.confirm(`Transfer ${quantity(transferForm.quantity)} units between locations?`)) return;
    await submit('/api/stock/transfer', transferForm, 'Transfer completed.');
}

async function submit(path, data, successMessage) {
    state.busy = true;
    formError.value = '';
    state.success = '';
    try {
        await request(path, { method: 'POST', body: JSON.stringify(data) });
        modal.value = '';
        state.success = successMessage;
        await load();
    } catch (error) {
        formError.value = error.message;
    } finally {
        state.busy = false;
    }
}

onMounted(load);
</script>

<template>
    <div class="shell">
        <aside class="sidebar">
            <a class="brand" href="/" aria-label="StockPilot home"><span class="brand-mark">S</span><span>StockPilot</span></a>
            <div class="workspace-label">INVENTORY WORKSPACE</div>
            <nav class="nav-list" aria-label="Main navigation">
                <button v-for="item in ['Overview', 'Products', 'Stock movements', 'Locations', 'Purchasing', 'Sales & POS', 'Expenses']" :key="item" :class="['nav-item', { active: page === item }]" @click="page = item">
                    <span class="nav-glyph" aria-hidden="true">{{ { Overview: '◫', Products: '▦', 'Stock movements': '↔', Locations: '⌖' }[item] }}</span>{{ item }}
                </button>
            </nav>
            <div class="sidebar-bottom">
                <div class="profile-avatar">{{ userName.slice(0, 1).toUpperCase() }}</div>
                <div class="profile-copy"><strong>{{ userName }}</strong><span>Workspace owner</span></div>
                <form action="/logout" method="post"><input type="hidden" name="_token" :value="csrf"><button class="logout-button" title="Sign out" aria-label="Sign out">↗</button></form>
            </div>
        </aside>

        <main class="main-area">
            <header class="topbar">
                <div><p class="eyebrow">INVENTORY OPERATIONS / {{ page.toUpperCase() }}</p><h1>{{ page }}</h1></div>
                <div class="top-actions"><span class="account-chip"><span class="status-dot"></span> Private workspace</span><button class="button primary" @click="showModal('product')">＋ New product</button></div>
            </header>

            <div v-if="state.error" class="banner error-banner" role="alert"><span>{{ state.error }}</span><button @click="load">Retry</button></div>
            <div v-if="state.success" class="banner success-banner" role="status"><span>{{ state.success }}</span><button aria-label="Dismiss message" @click="state.success = ''">×</button></div>

            <section v-if="page === 'Overview'" class="overview-content">
                <section class="intro-band"><div><p class="eyebrow light">STOCKROOM CONTROL</p><h2>Know what you have.<br>Know where it is.</h2><p>Every movement, accounted for across your locations.</p></div><div class="band-art" aria-hidden="true"><div class="stack stack-one"></div><div class="stack stack-two"></div><div class="stack stack-three"></div><div class="art-marker">S</div></div></section>
                <div class="stat-grid">
                    <article class="stat-card"><span>ACTIVE SKUS</span><strong>{{ state.loading ? '—' : state.summary.skuCount.toLocaleString() }}</strong><small>Products in this workspace</small></article>
                    <article class="stat-card"><span>ON HAND</span><strong>{{ state.loading ? '—' : quantity(state.summary.onHandUnits) }}</strong><small>Units across active locations</small></article>
                    <article class="stat-card" :class="{ warning: state.summary.lowStockCount > 0 }"><span>REORDER WATCH</span><strong>{{ state.loading ? '—' : state.summary.lowStockCount.toLocaleString() }}</strong><small>At or below reorder point</small></article>
                    <article class="stat-card"><span>STOCK VALUE</span><strong>{{ state.loading ? '—' : money(state.summary.inventoryValue) }}</strong><small>Based on recorded unit cost</small></article>
                </div>
                <div class="content-grid">
                    <section class="surface table-surface"><div class="section-heading"><div><p class="eyebrow">CURRENT STOCK</p><h2>Product watchlist</h2></div><button class="subtle-button" @click="page = 'Products'">All products <span>→</span></button></div>
                        <div v-if="state.loading" class="loading-line">Loading inventory…</div>
                        <div v-else-if="!state.products.length" class="empty-state"><span class="empty-icon">▦</span><strong>Your inventory starts here</strong><p>Add a product, then record an opening stock receipt.</p><button class="button primary" @click="showModal('product')">Create first product</button></div>
                        <div v-else class="data-table"><div class="table-row table-head"><span>PRODUCT</span><span>LOCATION</span><span>ON HAND</span><span>REORDER POINT</span></div><div v-for="product in (lowProducts.length ? lowProducts : state.products).slice(0, 6)" :key="product.id" class="table-row"><span><b>{{ product.name }}</b><small>{{ product.sku }} · {{ product.category }}</small></span><span>{{ product.stock_by_location.length ? product.stock_by_location.map((row) => row.location).join(', ') : 'No balance yet' }}</span><strong :class="{ 'low-value': product.low_stock }">{{ quantity(product.on_hand) }} {{ product.unit }}</strong><span>{{ quantity(product.reorder_point) }} {{ product.unit }}</span></div></div>
                    </section>
                    <section class="surface movement-surface"><div class="section-heading"><div><p class="eyebrow">AUDIT TRAIL</p><h2>Recent movements</h2></div><button class="icon-button" aria-label="Open stock movement" @click="showModal('stock')">＋</button></div>
                        <div v-if="!state.movements.length" class="empty-state compact"><span class="empty-icon">↔</span><strong>No movements yet</strong><p>Receipts, issues, and transfers appear here.</p><button class="subtle-button" :disabled="!state.products.length || !state.locations.length" @click="showModal('stock')">Record first movement →</button></div>
                        <ol v-else class="movement-list"><li v-for="movement in state.movements.slice(0, 6)" :key="movement.id"><span :class="['movement-icon', movement.type]">{{ movement.type === 'receive' ? '+' : movement.type === 'issue' ? '−' : '↔' }}</span><div class="movement-copy"><strong>{{ movement.product?.name || 'Product' }}</strong><small>{{ movement.location?.name }}<template v-if="movement.destination"> → {{ movement.destination.name }}</template> · {{ dateTime(movement.created_at) }}</small></div><b>{{ movement.type === 'issue' ? '−' : '+' }}{{ quantity(movement.quantity) }}</b></li></ol>
                    </section>
                </div>
            </section>

            <section v-else-if="page === 'Products'" class="surface full-surface"><div class="section-heading"><div><p class="eyebrow">CATALOG</p><h2>Products and reorder levels</h2></div><button class="button primary" @click="showModal('product')">＋ Add product</button></div><div class="filters"><label class="search-box"><span>⌕</span><input v-model="search" placeholder="Search SKU, name, category" aria-label="Search products"></label><select v-model="category" aria-label="Filter by category"><option v-for="item in categories" :key="item">{{ item }}</option></select><button class="button secondary" :disabled="!state.products.length || !state.locations.length" @click="showModal('stock')">Record stock</button></div><div v-if="!visibleProducts.length" class="empty-state"><span class="empty-icon">▦</span><strong>{{ state.products.length ? 'No products match this filter' : 'No products yet' }}</strong><p>{{ state.products.length ? 'Adjust the search or category filter.' : 'Add your first SKU to start tracking stock.' }}</p><button v-if="!state.products.length" class="button primary" @click="showModal('product')">Create product</button></div><div v-else class="data-table product-table"><div class="table-row table-head"><span>PRODUCT</span><span>LOCATION BREAKDOWN</span><span>ON HAND</span><span>REORDER POINT</span><span>UNIT COST</span></div><div v-for="product in visibleProducts" :key="product.id" class="table-row"><span><b>{{ product.name }}</b><small>{{ product.sku }} · {{ product.category }}</small></span><span>{{ product.stock_by_location.map((row) => `${row.location}: ${quantity(row.quantity)}`).join(' · ') || 'No stock recorded' }}</span><strong :class="{ 'low-value': product.low_stock }">{{ quantity(product.on_hand) }} {{ product.unit }}</strong><span>{{ quantity(product.reorder_point) }} {{ product.unit }}</span><span>{{ money(product.unit_cost) }}</span></div></div></section>

            <section v-else-if="page === 'Stock movements'" class="surface full-surface"><div class="section-heading"><div><p class="eyebrow">TRANSACTION HISTORY</p><h2>Stock movements</h2></div><div class="button-row"><button class="button secondary" :disabled="!state.products.length || state.locations.length < 2" @click="showModal('transfer')">Transfer stock</button><button class="button primary" :disabled="!state.products.length || !state.locations.length" @click="showModal('stock')">＋ Record movement</button></div></div><div v-if="!state.movements.length" class="empty-state"><span class="empty-icon">↔</span><strong>No stock movements recorded</strong><p>Receive stock, issue it to operations, or transfer it between locations.</p></div><div v-else class="data-table movement-table"><div class="table-row table-head"><span>PRODUCT</span><span>TYPE / REFERENCE</span><span>ROUTE</span><span>QUANTITY</span><span>RECORDED</span></div><div v-for="movement in state.movements" :key="movement.id" class="table-row"><span><b>{{ movement.product?.name }}</b><small>{{ movement.product?.sku }}</small></span><span><b class="movement-type">{{ movement.type }}</b><small>{{ movement.reference || movement.note || 'No reference' }}</small></span><span>{{ movement.location?.name }}<template v-if="movement.destination"> → {{ movement.destination.name }}</template></span><strong :class="{ 'low-value': movement.type === 'issue' }">{{ movement.type === 'issue' ? '−' : '+' }}{{ quantity(movement.quantity) }}</strong><span>{{ dateTime(movement.created_at) }}</span></div></div></section>

            <section v-else-if="page === 'Locations'" class="surface full-surface"><div class="section-heading"><div><p class="eyebrow">STORAGE NETWORK</p><h2>Stock locations</h2></div><button class="button primary" @click="showModal('location')">＋ Add location</button></div><div v-if="!state.locations.length" class="empty-state"><span class="empty-icon">⌖</span><strong>Create your first stock location</strong><p>Locations can represent a warehouse, retail floor, or another stockroom.</p><button class="button primary" @click="showModal('location')">Add location</button></div><div v-else class="location-grid"><article v-for="location in state.locations" :key="location.id" class="location-card"><span class="location-glyph">⌖</span><p class="eyebrow">{{ location.code }}</p><h3>{{ location.name }}</h3><p>{{ location.address || 'Address not recorded' }}</p><small>{{ state.products.filter((product) => product.stock_by_location.some((balance) => balance.code === location.code && balance.quantity > 0)).length }} SKUs with stock</small></article></div></section>
            <Purchasing v-if="page === 'Purchasing'" :request="request" :products="state.products" :locations="state.locations" @changed="load" />
            <Sales v-if="page === 'Sales & POS'" :request="request" :products="state.products" :locations="state.locations" @changed="load" />
            <Expenses v-if="page === 'Expenses'" :request="request" />
        </main>

        <div v-if="modal" class="modal-backdrop" @click.self="modal = ''" @keydown.esc="modal = ''"><section class="modal-card" role="dialog" aria-modal="true" :aria-label="modal === 'product' ? 'Create product' : modal === 'location' ? 'Add location' : modal === 'transfer' ? 'Transfer stock' : 'Record stock movement'"><button class="modal-close" aria-label="Close dialog" @click="modal = ''">×</button><p class="eyebrow">{{ modal === 'product' ? 'NEW SKU' : modal === 'location' ? 'NEW STOCKROOM' : modal === 'transfer' ? 'MOVE BETWEEN LOCATIONS' : 'INVENTORY TRANSACTION' }}</p><h2>{{ modal === 'product' ? 'Add a product' : modal === 'location' ? 'Add a stock location' : modal === 'transfer' ? 'Transfer stock' : 'Record stock movement' }}</h2><p class="modal-intro">{{ modal === 'product' ? 'Set a SKU and a reorder point for clear stock planning.' : modal === 'location' ? 'Keep a distinct, traceable stock balance for each location.' : modal === 'transfer' ? 'Move on-hand stock between two active locations.' : 'Every receipt and issue is recorded in the audit trail.' }}</p><div v-if="formError" class="form-error" role="alert">{{ formError }}</div>
            <form v-if="modal === 'product'" class="modal-form" @submit.prevent="submitProduct"><label>Product name<input v-model.trim="productForm.name" required maxlength="180" autofocus></label><div class="form-pair"><label>SKU<input v-model.trim="productForm.sku" required maxlength="80"></label><label>Category<input v-model.trim="productForm.category" maxlength="100"></label></div><div class="form-pair"><label>Unit<select v-model="productForm.unit"><option>unit</option><option>box</option><option>case</option><option>kg</option><option>g</option><option>litre</option><option>metre</option></select></label><label>Reorder point<input v-model="productForm.reorder_point" type="number" min="0" step="0.001" required></label></div><label>Selling price<input v-model="productForm.selling_price" type="number" min="0" step="0.01" required></label><label>Tax basis points (100 = 1%)<input v-model.number="productForm.tax_basis_points" type="number" min="0" max="10000" step="1" required></label><label>Barcode<input v-model.trim="productForm.barcode" maxlength="80"></label><label>Unit cost<input v-model="productForm.unit_cost" type="number" min="0" step="0.01" required></label><label>Description<textarea v-model.trim="productForm.description" rows="3"></textarea></label><button class="button primary submit-button" :disabled="state.busy">{{ state.busy ? 'Saving…' : 'Create product' }}</button></form>
            <form v-else-if="modal === 'location'" class="modal-form" @submit.prevent="submitLocation"><label>Location name<input v-model.trim="locationForm.name" required maxlength="140" autofocus></label><label>Location code<input v-model.trim="locationForm.code" required maxlength="40" placeholder="e.g. WH-NORTH"></label><label>Address<input v-model.trim="locationForm.address" maxlength="255"></label><button class="button primary submit-button" :disabled="state.busy">{{ state.busy ? 'Saving…' : 'Add location' }}</button></form>
            <form v-else-if="modal === 'transfer'" class="modal-form" @submit.prevent="submitTransfer"><label>Product<select v-model="transferForm.product_id" required><option v-for="product in state.products" :key="product.id" :value="product.id">{{ product.name }} · {{ product.sku }} ({{ quantity(product.on_hand) }} {{ product.unit }})</option></select></label><div class="form-pair"><label>From<select v-model="transferForm.source_location_id" required><option v-for="location in state.locations" :key="location.id" :value="location.id">{{ location.name }}</option></select></label><label>To<select v-model="transferForm.destination_location_id" required><option v-for="location in state.locations.filter((item) => item.id !== Number(transferForm.source_location_id))" :key="location.id" :value="location.id">{{ location.name }}</option></select></label></div><label>Quantity<input v-model="transferForm.quantity" type="number" min="0.001" step="0.001" required></label><label>Reference<input v-model.trim="transferForm.reference" maxlength="120"></label><label>Note<textarea v-model.trim="transferForm.note" rows="2"></textarea></label><button class="button primary submit-button" :disabled="state.busy">{{ state.busy ? 'Transferring…' : 'Transfer stock' }}</button></form>
            <form v-else class="modal-form" @submit.prevent="submitStock"><label>Product<select v-model="stockForm.product_id" required><option v-for="product in state.products" :key="product.id" :value="product.id">{{ product.name }} · {{ product.sku }}</option></select></label><label>Stock location<select v-model="stockForm.location_id" required><option v-for="location in state.locations" :key="location.id" :value="location.id">{{ location.name }}</option></select></label><label>Movement type<select v-model="stockForm.type"><option value="receive">Receive stock</option><option value="issue">Issue stock</option></select></label><label>Quantity<input v-model="stockForm.quantity" type="number" min="0.001" step="0.001" required></label><label>Reference<input v-model.trim="stockForm.reference" maxlength="120" placeholder="Purchase order or work order"></label><label>Note<textarea v-model.trim="stockForm.note" rows="2"></textarea></label><button class="button primary submit-button" :disabled="state.busy">{{ state.busy ? 'Recording…' : 'Confirm movement' }}</button></form>
        </section></div>
    </div>
</template>
