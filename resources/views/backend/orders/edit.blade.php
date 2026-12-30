@extends('layouts.app')

@section('content')
<style>
.oe { --oe-ink:#1d2430; --oe-muted:#5f6772; --oe-line:#e3e7ec; --oe-bg:#f5f7f9; --oe-accent:#b5761a; --oe-done:#1c7d45; --oe-bad:#c0392b; --oe-blue:#2563c9;
      font-family: "Segoe UI", Roboto, Arial, sans-serif; color: var(--oe-ink); font-size: 14px; }
.oe * { box-sizing: border-box; }
.oe-card { background: #fff; border: 1px solid var(--oe-line); border-radius: 12px; padding: 20px 24px; margin-bottom: 16px; }
.oe-head { display: flex; flex-wrap: wrap; gap: 14px; justify-content: space-between; align-items: center; }
.oe-head h1 { font-size: 24px; font-weight: 600; margin: 4px 0; color: var(--oe-ink); }
.oe-head p { margin: 0; color: var(--oe-muted); }
.oe a { color: var(--oe-blue); }
.oe-btn { display: inline-block; border: 0; border-radius: 8px; padding: 9px 16px; font: inherit; font-weight: 600; cursor: pointer; text-decoration: none; background: var(--oe-ink); color: #fff !important; }
.oe-btn.good { background: var(--oe-done); }
.oe-btn.plain { background: #fff; color: var(--oe-ink) !important; border: 1px solid #cfd5dc; }
.oe-btn:disabled { opacity: .5; cursor: default; }
.oe-btn:focus-visible, .oe a:focus-visible, .oe-remove:focus-visible { outline: 2px solid var(--oe-accent); outline-offset: 2px; }
.oe-top { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 12px; }
.oe-top h2, .oe-dialog h2 { font-size: 17px; font-weight: 600; margin: 0; color: var(--oe-ink); }
.oe-table { width: 100%; border-collapse: collapse; }
.oe-table th { font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: var(--oe-muted); text-align: left; padding: 8px; border-bottom: 1px solid var(--oe-line); }
.oe-table td { padding: 12px 8px; border-bottom: 1px solid var(--oe-line); vertical-align: top; }
.oe-table .n { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
.oe-prod { display: flex; gap: 12px; min-width: 200px; }
.oe-img { flex: none; width: 52px; height: 52px; border: 1px solid var(--oe-line); border-radius: 8px; background: var(--oe-bg); object-fit: contain; }
.oe b { color: var(--oe-ink); font-weight: 600; }
.oe-prod b { display: block; }
.oe small { color: var(--oe-muted); font-size: 12px; }
.oe-new { display: inline-block; margin-left: 6px; padding: 1px 7px; border-radius: 999px; background: #e3f4ea; color: var(--oe-done); font-size: 11px; font-weight: 600; }
.oe input, .oe select { border: 1px solid #cfd5dc; border-radius: 8px; padding: 8px 10px; font: inherit; background: #fff; color: var(--oe-ink); }
.oe input:focus, .oe select:focus { outline: none; border-color: var(--oe-accent); box-shadow: 0 0 0 3px #fbf1e1; }
.oe-table input { width: 110px; }
.oe-table select { margin-top: 6px; padding: 5px 8px; }
.oe-hint { display: block; max-width: 150px; margin-top: 4px; font-size: 12px; color: #8a5a10; }
.oe-hint button { padding: 0; border: 0; background: none; color: var(--oe-blue); text-decoration: underline; cursor: pointer; font: inherit; }
.oe-remove { border: 0; background: none; color: var(--oe-bad); font: inherit; font-weight: 600; cursor: pointer; padding: 8px 4px; }
.oe-foot { display: flex; flex-wrap: wrap; gap: 20px; justify-content: space-between; align-items: flex-end; }
.oe-totals { width: 320px; max-width: 100%; margin-left: auto; }
.oe-totals div { display: flex; justify-content: space-between; padding: 5px 0; font-variant-numeric: tabular-nums; }
.oe-totals .oe-disc { align-items: center; }
.oe-disc label { display: flex; align-items: center; gap: 8px; margin: 0; font: inherit; color: inherit; }
.oe-disc input { width: 84px; padding: 6px 8px; text-align: right; }
.oe-totals .oe-hint { max-width: none; }
.oe-hint[hidden] { display: none; }
.oe-totals .grand { border-top: 1px solid var(--oe-line); margin-top: 6px; padding-top: 10px; font-size: 18px; font-weight: 600; }
.oe-alert { border-radius: 10px; padding: 12px 14px; margin-bottom: 14px; }
.oe-alert.err { background: #fbe7e4; color: var(--oe-bad); }
.oe-alert.ok { background: #e3f4ea; color: var(--oe-done); }
.oe-alert.info { background: #fbf1e1; color: #7a4d0f; }
.oe-actions { display: flex; gap: 10px; justify-content: flex-end; margin-top: 16px; }
.oe-dialog { width: min(720px, calc(100vw - 32px)); max-height: calc(100vh - 48px); padding: 0; border: 0; border-radius: 14px; box-shadow: 0 20px 60px rgba(20, 28, 40, .3); color: var(--oe-ink); }
.oe-dialog::backdrop { background: rgba(15, 20, 30, .55); }
.oe-dialog-top { display: flex; justify-content: space-between; align-items: center; padding: 16px 20px; border-bottom: 1px solid var(--oe-line); }
.oe-close { width: 34px; height: 34px; padding: 0; border: 1px solid var(--oe-line); border-radius: 8px; background: #fff; font-size: 20px; line-height: 1; cursor: pointer; }
.oe-dialog-body { padding: 16px 20px 20px; }
.oe-dialog-body input { width: 100%; }
.oe-results { margin-top: 10px; height: 380px; max-height: 55vh; overflow-y: auto; }
.oe-result { display: flex; align-items: center; gap: 12px; padding: 10px 4px; border-bottom: 1px solid var(--oe-line); }
.oe-result > div { flex: 1; min-width: 0; }
/* Customer and delivery details: same box as on the cart */
.oe-details { display: grid; grid-template-columns: 1.3fr 1.15fr .8fr; gap: 4px 32px; align-items: start; }
.oe-field { display: flex; align-items: center; gap: 8px; min-height: 38px; margin: 0; font: inherit; color: inherit; }
.oe-field > span { flex: none; font-weight: 600; }
.oe-field > em { font-style: normal; color: var(--oe-bad); }
.oe .oe-field input, .oe .oe-field select { flex: 1 1 auto; width: 100%; min-width: 0; padding: 5px 4px; border: 0; border-bottom: 1px dashed #b9c0c8; border-radius: 0; background: transparent; }
.oe .oe-field input:focus, .oe .oe-field select:focus { border-bottom: 1px solid var(--oe-accent); box-shadow: 0 1px 0 var(--oe-accent); }
.oe .oe-field.bad input, .oe .oe-field.bad select { border-bottom: 1px solid var(--oe-bad); }
.oe-field.bad > span { color: var(--oe-bad); }
.oe-field-error { display: block; margin: 0 0 6px; color: var(--oe-bad) !important; }
@media (max-width: 1100px) { .oe-details { grid-template-columns: 1fr 1fr; } }
@media (max-width: 860px) {
  .oe-details { grid-template-columns: minmax(0, 1fr); }
  .oe-card { padding: 16px; }
  .oe-table thead { display: none; }
  .oe-table tr { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; padding: 14px 0; border-bottom: 1px solid var(--oe-line); }
  .oe-table td { display: block; padding: 0; border: 0; }
  .oe-table td:first-child { grid-column: 1 / -1; }
  .oe-table td[data-label]::before { content: attr(data-label); display: block; font-size: 12px; color: var(--oe-muted); margin-bottom: 4px; }
  .oe-table .n { text-align: left; }
  .oe-table input { width: 100%; }
}
</style>

<div class="content-page"><div class="content"><div class="container-fluid oe">
    <div class="oe-card oe-head">
        <div>
            <a href="{{ route('orders.index') }}">← Store Enquiries</a>
            <h1>Edit Order #{{ $order->orderid }}</h1>
            <p>{{ $order->customer_name ?: 'Customer' }}@if($order->customer_company) · {{ $order->customer_company }}@endif · Current total: {{ $order->totalLabel() }}</p>
        </div>
        <a class="oe-btn plain" href="{{ route('orders.show', $order->id) }}">Order Tracking</a>
    </div>

    @if(session('success') || $locked)
    <div>
        @if(session('success'))<div class="oe-alert ok" role="status">{{ session('success') }}</div>@endif
        @if($locked)<div class="oe-alert info">{{ $locked }}</div>@endif
    </div>
    @endif
    <div class="oe-alert err" id="oeError" role="alert" hidden></div>

    <div class="oe-card" id="oeDetails">
        <div class="oe-top">
            <h2>Customer details</h2>
            @unless($locked)<small><span style="color:var(--oe-bad)">*</span> Required</small>@endunless
        </div>
        <div class="oe-details">
            @foreach([
                [['company', 'text', 191, true], ['address', 'text', 255, true], ['country_city', 'text', 191, true], ['delivery_emirate', 'select', null, true], ['vat_no', 'text', 100, false]],
                [['event_name', 'text', 191, false], ['event_date', 'date', null, false], ['delivery_date', 'date', null, false]],
                [['attn', 'text', 191, false]],
            ] as $column)
            <div>
                @if($loop->last)
                <div class="oe-field"><span>Ref No:</span> {{ $order->orderid }}</div>
                <div class="oe-field"><span>Date:</span> {{ optional($order->created_at)->format('d/m/Y') }}</div>
                @endif
                @foreach($column as [$field, $type, $max, $required])
                <label class="oe-field"><span>{{ \App\Services\OrderEditor::DETAILS[$field] }} :</span>@if($required)<em aria-hidden="true">*</em>@endif
                    @if($type === 'select')
                    <select data-detail="{{ $field }}" required @disabled($locked)>
                        <option value="" data-charge="0">Choose emirate</option>
                        @foreach($deliveryCharges as $name => $charge)
                        <option value="{{ $name }}" data-charge="{{ $charge }}" @selected($details[$field] === $name)>{{ $name }} ({{ $charge > 0 ? 'AED ' . number_format($charge) : 'Free' }})</option>
                        @endforeach
                    </select>
                    @else
                    <input type="{{ $type }}" data-detail="{{ $field }}" value="{{ $details[$field] }}" @if($max) maxlength="{{ $max }}" @endif @required($required) @disabled($locked)>
                    @endif
                </label>
                @endforeach
            </div>
            @endforeach
        </div>
    </div>

    <div class="oe-card">

        <div class="oe-top">
            <h2>Products</h2>
            @unless($locked)<button type="button" class="oe-btn" id="oeAdd">+ Add product</button>@endunless
        </div>
        <table class="oe-table">
            <thead><tr><th>Product</th><th>Quantity</th><th class="n">Total (AED)</th><th></th></tr></thead>
            <tbody id="oeRows"></tbody>
        </table>

        <div class="oe-foot" style="margin-top:16px">
            <div class="oe-totals" aria-live="polite">
                <div><span>Products</span><span id="oeSub"></span></div>
                <div class="oe-disc" id="oeDiscRow" style="color:var(--oe-done)"><label>Discount <input type="number" id="oePercent" min="0" max="100" step="0.01" aria-label="Discount % on the whole order" @disabled($locked)> %</label><span id="oeDisc"></span></div>
                <small class="oe-hint" id="oeDiscHint" hidden>The products have different discounts. A % typed here applies to all of them.</small>
                <div id="oeShipRow"><span>Delivery</span><span id="oeShip"></span></div>
                <div><span>VAT {{ (float) config('app.cart_tax_rate', 0.05) * 100 }}%</span><span id="oeVat"></span></div>
                <div class="grand"><span>Order total</span><span id="oeTotal"></span></div>
            </div>
        </div>
        @unless($locked)
        <div class="oe-actions">
            <a class="oe-btn plain" href="{{ route('orders.index') }}">Cancel</a>
            <button type="button" class="oe-btn good" id="oeSave" disabled>Save changes</button>
        </div>
        @endunless
    </div>

    <dialog class="oe-dialog" id="oeDialog" aria-labelledby="oeDialogTitle">
        <div class="oe-dialog-top"><h2 id="oeDialogTitle">Add product</h2><button type="button" class="oe-close" aria-label="Close">&times;</button></div>
        <div class="oe-dialog-body">
            <input type="search" id="oeSearch" placeholder="Search by product name or SKU" aria-label="Search products" autocomplete="off">
            <div class="oe-results" id="oeResults"></div>
        </div>
    </dialog>
</div></div></div>
@endsection

@push('custom-scripts')
<script>
(function () {
    var lines = @json($lines), shipping = @json((float) $shipping), vat = @json((float) config('app.cart_tax_rate', 0.05));
    var locked = @json((bool) $locked), version = @json($version), removed = [], dirty = false, saving = false;
    var orderPercent = null; // the % typed for the whole order; until then each product keeps its own
    var $ = function (id) { return document.getElementById(id); };
    var fields = Array.from(document.querySelectorAll('[data-detail]')), emirate = document.querySelector('[data-detail="delivery_emirate"]');
    var savedShipping = shipping, savedEmirate = emirate.value;
    var body = $('oeRows'), save = $('oeSave'), percent = $('oePercent');
    var cents = function (v) { return Math.round((v + Number.EPSILON) * 100) / 100; };
    var money = function (v) { return v.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };

    function el(tag, props, children) {
        var n = document.createElement(tag);
        Object.keys(props || {}).forEach(function (k) { if (k.indexOf('-') > 0) { n.setAttribute(k, props[k]); } else { n[k] = props[k]; } });
        (children || []).forEach(function (c) { if (c) n.append(c); });
        return n;
    }
    function picture(src) {
        return src ? el('img', { className: 'oe-img', src: src, alt: '', loading: 'lazy' }) : el('span', { className: 'oe-img' });
    }

    // The catalogue price for a quantity: same rule as the website (the tier that contains it, else the normal price)
    function catalogue(line, qty) {
        var tier = (line.tiers || []).find(function (t) { return t.min <= qty && (t.max === null || t.max >= qty); });
        return tier ? tier.price : line.base;
    }
    function lineTotal(l) { return cents((parseFloat(l.price) || 0) * (parseInt(l.quantity, 10) || 0)); }
    function lineDiscount(l) { return cents(lineTotal(l) * Math.min(100, Math.max(0, parseFloat(l.discount) || 0)) / 100); }

    function totals() {
        var sub = cents(lines.reduce(function (s, l) { return s + lineTotal(l); }, 0));
        var disc = cents(lines.reduce(function (s, l) { return s + lineDiscount(l); }, 0));
        var tax = cents((sub - disc + shipping) * vat);
        $('oeSub').textContent = money(sub);
        $('oeDisc').textContent = '- ' + money(disc);
        $('oeDiscRow').style.display = !locked || disc > 0 ? '' : 'none';
        if (orderPercent === null) percent.value = sub > 0 ? cents(disc / sub * 100) : 0;
        $('oeDiscHint').hidden = locked || !lines.some(function (l) { return (parseFloat(l.discount) || 0) !== (parseFloat(lines[0].discount) || 0); });
        $('oeShip').textContent = money(shipping);
        $('oeShipRow').style.display = emirate.value || shipping > 0 ? '' : 'none';
        $('oeVat').textContent = money(tax);
        $('oeTotal').textContent = 'AED ' + money(cents(sub - disc + shipping + tax));
        if (save) save.disabled = !dirty || saving || !lines.length;
    }

    function row(line) {
        var qty = el('input', { type: 'number', min: 1, step: 1, value: line.quantity, disabled: locked, 'aria-label': 'Quantity of ' + line.name });
        // Only a product with no price yet gets a price box; the others follow the quantity's tier
        var price = line.price !== null ? null : el('input', { type: 'number', min: 0, step: '0.01', value: '', disabled: locked, 'aria-label': 'Unit price of ' + line.name });
        var qtyHint = el('span', { className: 'oe-hint' });
        var total = el('td', { className: 'n', 'data-label': 'Total (AED)' });

        function refresh() {
            var n = parseInt(line.quantity, 10) || 0, cat = catalogue(line, n);
            qtyHint.textContent = !locked && n > 0 && n < line.moq ? 'Below the minimum of ' + line.moq : '';
            total.replaceChildren(el('b', { textContent: money(lineTotal(line)) }));
        }
        function changed() { dirty = true; refresh(); totals(); }

        qty.oninput = function () {
            // The price follows the quantity's tier, unless staff agreed another price
            var before = line.goodQty || parseInt(line.quantity, 10), now = parseInt(qty.value, 10);
            var follows = Math.abs((catalogue(line, before) || 0) - (parseFloat(line.price) || 0)) < 0.005;
            line.quantity = qty.value;
            if (now > 0) {
                if (follows && catalogue(line, now)) { line.price = catalogue(line, now); if (price) price.value = line.price; }
                line.goodQty = now;
            }
            changed();
        };
        if (price) price.oninput = function () { line.price = price.value; changed(); };

        var name = el('div', {}, [el('b', { textContent: line.name }), el('small', { textContent: 'SKU ' + (line.modelno || '-') + (line.id && line.color ? ' · ' + line.color : '') })]);
        if (!line.id) {
            name.append(el('span', { className: 'oe-new', textContent: 'New' }));
            if (line.colors.length) {
                var color = el('select', { 'aria-label': 'Colour of ' + line.name }, [el('option', { value: '', textContent: 'Choose colour' })].concat(line.colors.map(function (c) { return el('option', { value: c, textContent: c }); })));
                color.value = line.color || '';
                color.onchange = function () { line.color = color.value; };
                name.append(el('br'), color);
            }
        }
        if (price) name.append(el('br'), el('small', { textContent: 'No price yet. Unit price (AED) ' }), price);
        var tr = el('tr', {}, [
            el('td', {}, [el('div', { className: 'oe-prod' }, [picture(line.image), name])]),
            el('td', { 'data-label': 'Quantity' }, [qty, qtyHint]),
            total,
            el('td', {}, [locked ? null : el('button', { type: 'button', className: 'oe-remove', textContent: 'Remove', 'aria-label': 'Remove ' + line.name, onclick: function () {
                if (lines.length === 1) { return error('An order needs at least one product. Add another one before removing this.'); }
                lines.splice(lines.indexOf(line), 1);
                if (line.id) removed.push(line.id);
                tr.remove(); dirty = true; totals();
            } })])
        ]);
        refresh();
        return tr;
    }

    function error(text) {
        $('oeError').textContent = text || '';
        $('oeError').hidden = !text;
        if (text) $('oeError').scrollIntoView({ block: 'center' });
    }

    percent.oninput = function () {
        orderPercent = percent.value;
        lines.forEach(function (l) { l.discount = orderPercent; });
        dirty = true; totals();
    };

    lines.forEach(function (l) { body.append(row(l)); });
    totals();
    if (locked) return;

    // Customer details. Another emirate brings its own delivery charge; going back to the saved one brings back the saved charge.
    function mark(field, bad) {
        var label = field.closest('.oe-field'), note = label.nextElementSibling;
        label.classList.toggle('bad', bad);
        field.setAttribute('aria-invalid', bad ? 'true' : 'false');
        if (note && note.className === 'oe-field-error') note.remove();
        if (bad) label.after(el('small', { className: 'oe-field-error', textContent: field === emirate ? 'Choose the delivery emirate.' : 'This field is required.' }));
    }
    fields.forEach(function (field) {
        field.addEventListener('input', function () {
            dirty = true;
            if (field.required && field.value.trim()) mark(field, false);
            if (field === emirate) shipping = emirate.value === savedEmirate ? savedShipping : parseFloat(emirate.selectedOptions[0].dataset.charge) || 0;
            totals();
        });
    });

    // Add product
    var dialog = $('oeDialog'), search = $('oeSearch'), results = $('oeResults'), timer, request = 0;
    function find() {
        var mine = ++request;
        fetch(@json(route('orders.edit.products')) + '?q=' + encodeURIComponent(search.value), { headers: { Accept: 'application/json' } })
            .then(function (r) { if (!r.ok) throw 0; return r.json(); })
            .then(function (d) {
                if (mine !== request) return;
                results.replaceChildren();
                if (!d.products.length) results.textContent = 'No products found.';
                d.products.forEach(function (p) {
                    results.append(el('div', { className: 'oe-result' }, [picture(p.image),
                        el('div', {}, [el('b', { textContent: p.name }), el('br'), el('small', { textContent: 'SKU ' + (p.modelno || '-') + ' · AED ' + money(catalogue(p, p.moq) || 0) + ' · Minimum ' + p.moq })]),
                        el('button', { type: 'button', className: 'oe-btn', textContent: 'Add', 'aria-label': 'Add ' + p.name, onclick: function () { add(p); } })]));
                });
            }).catch(function () { if (mine === request) results.textContent = 'Products could not be loaded. Please try again.'; });
    }
    function add(p) {
        var line = Object.assign({}, p, { quantity: p.moq, price: catalogue(p, p.moq), color: '', discount: orderPercent === null ? p.discount : orderPercent });
        lines.push(line);
        var tr = row(line);
        body.append(tr);
        dirty = true; error(''); totals(); dialog.close();
        tr.querySelector('input').focus();
    }
    $('oeAdd').onclick = function () { search.value = ''; results.textContent = 'Loading…'; dialog.showModal(); search.focus(); find(); };
    search.oninput = function () { clearTimeout(timer); timer = setTimeout(find, 250); };
    dialog.onclick = function (e) { if (e.target === dialog || e.target.closest('.oe-close')) dialog.close(); };

    save.onclick = function () {
        var missing = fields.filter(function (f) { return f.required && !f.value.trim(); });
        fields.forEach(function (f) { if (f.required) mark(f, missing.indexOf(f) >= 0); });
        if (missing.length) { missing[0].focus(); missing[0].scrollIntoView({ block: 'center' }); return; }
        var details = {};
        fields.forEach(function (f) { details[f.dataset.detail] = f.value.trim() || null; });
        saving = true; save.textContent = 'Saving…'; error(''); totals();
        fetch(@json(route('orders.update', $order->id)), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
            body: JSON.stringify({ version: version, details: details, removed: removed, lines: lines.map(function (l) {
                return { id: l.id || null, product_id: l.product_id || null, color: l.color || null, quantity: l.quantity, price: l.price, discount: l.discount === '' ? 0 : l.discount };
            }) })
        }).then(function (r) {
            return r.json().catch(function () { return {}; }).then(function (d) {
                if (r.ok && d.redirect) { dirty = false; window.location.href = d.redirect; return; }
                var all = [].concat.apply([], Object.values(d.errors || {}));
                throw all.filter(function (m, i) { return all.indexOf(m) === i; }).join(' ') || 'The order could not be saved. Reload the page and try again.';
            });
        }).catch(function (m) {
            saving = false; save.textContent = 'Save changes'; totals();
            error(typeof m === 'string' ? m : 'The order could not be saved. Check your connection and try again.');
        });
    };
    window.addEventListener('beforeunload', function (e) { if (dirty) e.preventDefault(); });
})();
</script>
@endpush
