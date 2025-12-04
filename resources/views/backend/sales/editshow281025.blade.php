@extends('backend.layouts.app')

@section('content')
<div class="card">
    <div class="card-header">
        <h1 class="h2 fs-16 mb-0">{{ translate('Order Details') }}</h1>
    </div>

    <div class="card-body">
        @if(session('success'))
            <div class="alert alert-success mb-3">{{ session('success') }}</div>
        @endif

        <form action="{{ route('orders.update', $order->id) }}" id="order-edit-form" method="POST">
            @csrf
            @method('PUT')

            {{-- Hidden: browser-computed grand (for debugging/visibility only; server recomputes anyway) --}}
            <input type="hidden" id="computedGrand" name="computed_grand" value="0">

            <div class="row">
                <div class="col-lg-12 table-responsive">
                    <table class="table-bordered aiz-table invoice-summary table">
                        <thead>
                            <tr class="bg-trans-dark">
                                <th class="min-col">#</th>
                                <th class="text-uppercase">{{ translate('Order Code') }}</th>
                                <th class="text-uppercase">{{ translate('Product Details') }}</th>
                                <th class="min-col text-uppercase text-center">{{ translate('Qty') }}</th>
                                <th class="min-col text-uppercase text-center">{{ translate('Price') }}</th>
                                <th class="min-col text-uppercase text-right">{{ translate('Total') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($order->orderDetails as $key => $detail)
                            @php
                                // DB stores UNIT price in $detail->price
                                $qty  = max(1, (int) $detail->quantity);
                                $unit = (float) $detail->price;   // UNIT price
                            @endphp
                            <tr data-row="{{ $detail->id }}">
                                <td>{{ $key + 1 }}</td>
                                <td>{{ $order->code }}</td>

                                {{-- Product cell: current + dropdown to change --}}
                                {{-- <td>
                                    @if ($detail->product)
                                        <div class="mb-1">
                                            <a href="{{ route('product', $detail->product->slug) }}" target="_blank" class="text-muted">
                                                {{ $detail->product->getTranslation('name') }}
                                            </a>
                                        </div>
                                    @else
                                        <div class="mb-1 text-muted">{{ translate('No product selected') }}</div>
                                    @endif

                                    <select name="items[{{ $detail->id }}][product_id]" class="form-control form-control-sm" required>
                                        @foreach ($products as $p)
                                            <option value="{{ $p->id }}" {{ (int)$detail->product_id === (int)$p->id ? 'selected' : '' }}>
                                                {{ $p->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td> --}}
                                <td>
                                    @if ($detail->product)
                                        <div class="mb-1">
                                            <a href="{{ route('product', $detail->product->slug) }}" target="_blank" class="text-muted">
                                                {{ $detail->product->getTranslation('name') }}
                                            </a>
                                        </div>
                                    @else
                                        <div class="mb-1 text-muted">{{ translate('No product selected') }}</div>
                                    @endif

                                    {{-- keep current product_id for the update() controller --}}
                                    <input type="hidden" name="items[{{ $detail->id }}][product_id]" value="{{ $detail->product_id }}">
                                </td>

                                {{-- Qty with + / − --}}
                                <td class="text-center" style="width:160px;">
                                    <div class="input-group input-group-sm qty-group mx-auto" style="max-width:150px;">
                                        <div class="input-group-prepend">
                                            <button class="btn btn-light js-qty-minus" type="button" tabindex="-1">−</button>
                                        </div>
                                        <input
                                            type="number"
                                            inputmode="numeric"
                                            pattern="\d*"
                                            min="1"
                                            step="1"
                                            class="form-control text-center js-qty"
                                            name="items[{{ $detail->id }}][qty]"
                                            value="{{ $qty }}"
                                            required
                                        >
                                        <div class="input-group-append">
                                            <button class="btn btn-light js-qty-plus" type="button" tabindex="-1">+</button>
                                        </div>
                                    </div>
                                </td>

                                {{-- Unit price (>= 0). step="any" for smooth typing; we'll format on blur --}}
                                <td class="text-center" style="width:160px;">
                                    <input
                                        type="number"
                                        inputmode="decimal"
                                        min="0"
                                        step="any"
                                        class="form-control form-control-sm text-right js-unit"
                                        name="items[{{ $detail->id }}][unit]"
                                        value="{{ number_format($unit, 2, '.', '') }}"
                                        required
                                    >
                                </td>

                                {{-- Row total = qty * unit (price is unit) --}}
                                <td class="text-right">
                                    <span class="js-row-total js-money">{{ single_price($qty * $unit) }}</span>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @php
                // Initial render totals (unit * qty)
                $sumPrice    = $order->orderDetails->sum(function($d){ return (float)$d->price * (int)max(1,$d->quantity); });
                $sumTax      = $order->orderDetails->sum('tax');
                $sumShipping = $order->orderDetails->sum('shipping_cost');
                $coupon      = (float) $order->coupon_discount;
                $grand       = $sumPrice + $sumTax + $sumShipping - $coupon;
            @endphp

            <div class="clearfix float-right mt-3" id="summary">
                <table class="table mb-2">
                    <tbody>
                        <tr>
                            <td><strong class="text-muted">{{ translate('Sub Total') }} :</strong></td>
                            <td><span id="js-subtotal" class="js-money" data-value="{{ $sumPrice }}">{{ single_price($sumPrice) }}</span></td>
                        </tr>
                        <tr>
                            <td><strong class="text-muted">{{ translate('Tax') }} :</strong></td>
                            <td><span id="js-tax" class="js-money" data-value="{{ $sumTax }}">{{ single_price($sumTax) }}</span></td>
                        </tr>
                        <tr>
                            <td><strong class="text-muted">{{ translate('Shipping') }} :</strong></td>
                            <td><span id="js-shipping" class="js-money" data-value="{{ $sumShipping }}">{{ single_price($sumShipping) }}</span></td>
                        </tr>
                        <tr>
                            <td><strong class="text-muted">{{ translate('Coupon') }} :</strong></td>
                            <td><span id="js-coupon" class="js-money" data-value="{{ $coupon }}">{{ single_price($coupon) }}</span></td>
                        </tr>
                        <tr>
                            <td><strong class="text-muted">{{ translate('TOTAL') }} :</strong></td>
                            <td class="text-muted h5">
                                <span id="js-grand" class="js-money" data-value="{{ $grand }}">{{ single_price($grand) }}</span>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div class="text-right">
                    <button type="submit" class="btn btn-primary">{{ translate('Save Changes') }}</button>
                    <a href="{{ route('orders.show', encrypt($order->id)) }}" class="btn btn-light">{{ translate('Cancel') }}</a>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@section('script')
<script>
(function () {
    // Detect currency symbol & position from a sample node
    const probe = document.querySelector('.js-money');
    const raw = probe ? probe.textContent.trim() : '';
    const numeric = raw.replace(/[^\d.,-]/g, '');
    const symbol  = raw.replace(new RegExp(numeric.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')), '').trim();
    const isPrefix = symbol && raw.startsWith(symbol);
    const fmt = n => {
        const num = Number(n || 0).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2});
        return symbol ? (isPrefix ? (symbol + num) : (num + ' ' + symbol)) : num;
    };

    // qty helper
    function cleanQty(el){
        let v = parseInt(el.value, 10);
        if (isNaN(v) || v < 1) v = 1;
        el.value = v;
        return v;
    }

    // robust price parser (accepts 4000, 4,000, 4 000, 4000.5, 4000,5)
    function readPrice(el){
        let s = String(el.value || '').trim();
        s = s.replace(/\s+/g, '');            // remove spaces as thousands
        const hasComma = s.includes(',');
        const hasDot   = s.includes('.');

        if (hasComma && hasDot) {
            // comma thousands, dot decimal
            s = s.replace(/,/g, '');
        } else if (hasComma && !hasDot) {
            // comma decimal
            s = s.replace(/,/g, '.');
        } else {
            // Only dot or digits; strip dot if it's like 4.000 (thousands)
            if (/^\d+\.\d{3}$/.test(s)) s = s.replace(/\./g, '');
        }
        const v = parseFloat(s);
        return isNaN(v) || v < 0 ? 0 : v;
    }
    // format to 2 decimals on blur only
    function normalizePrice(el){
        el.value = readPrice(el).toFixed(2);
    }

    function recalcRow(tr){
        const qty  = cleanQty(tr.querySelector('.js-qty'));
        const unit = readPrice(tr.querySelector('.js-unit')); // unit, do not format while typing
        const total = Math.max(0, qty * unit);
        const tgt = tr.querySelector('.js-row-total');
        if (tgt){
            tgt.dataset.value = total;
            tgt.textContent = fmt(total);
        }
        return total;
    }

    function getDataValue(id){
        const el = document.getElementById(id);
        return el ? parseFloat(el.dataset.value) || 0 : 0;
    }

    function recalcAll(){
        let sub = 0;
        document.querySelectorAll('tr[data-row]').forEach(tr => sub += recalcRow(tr));
        const tax      = getDataValue('js-tax');
        const shipping = getDataValue('js-shipping');
        const coupon   = getDataValue('js-coupon');
        const grand    = sub + tax + shipping - coupon;

        const subEl = document.getElementById('js-subtotal');
        if (subEl){ subEl.dataset.value = sub; subEl.textContent = fmt(sub); }

        const grandEl = document.getElementById('js-grand');
        if (grandEl){ grandEl.dataset.value = grand; grandEl.textContent = fmt(grand); }

        // update hidden field so the server can see what the browser showed (for debugging/visibility)
        const hidden = document.getElementById('computedGrand');
        if (hidden){ hidden.value = Number(grand || 0).toFixed(2); }
    }

    // +/- buttons
    document.addEventListener('click', function(e){
        if (e.target.classList.contains('js-qty-plus') || e.target.closest('.js-qty-plus')) {
            const tr = e.target.closest('tr[data-row]');
            const input = tr.querySelector('.js-qty');
            input.value = (cleanQty(input) + 1);
            recalcAll();
        }
        if (e.target.classList.contains('js-qty-minus') || e.target.closest('.js-qty-minus')) {
            const tr = e.target.closest('tr[data-row]');
            const input = tr.querySelector('.js-qty');
            input.value = Math.max(1, cleanQty(input) - 1);
            recalcAll();
        }
    });

    // prevent odd chars in qty; allow comma in unit (converted later)
    document.addEventListener('keydown', function(e){
        if (e.target.classList.contains('js-qty')) {
            if (['-', '+', 'e', 'E', '.'].includes(e.key)) e.preventDefault();
        }
        if (e.target.classList.contains('js-unit') && e.key === ',') {
            e.preventDefault();
            const el = e.target;
            const start = el.selectionStart, end = el.selectionEnd;
            el.value = el.value.slice(0,start) + '.' + el.value.slice(end);
            el.setSelectionRange(start+1, start+1);
            recalcAll();
        }
    });

    // live recalc on input
    document.addEventListener('input', function(e){
        if (e.target.classList.contains('js-qty') || e.target.classList.contains('js-unit')) {
            recalcAll();
        }
    });

    // format price on blur only
    document.addEventListener('blur', function(e){
        if (e.target.classList.contains('js-unit')) {
            normalizePrice(e.target);
            recalcAll();
        }
    }, true);

    // avoid wheel changes unless focused
    document.querySelectorAll('.js-qty, .js-unit').forEach(el=>{
        el.addEventListener('wheel', e => {
            if (document.activeElement === el) e.preventDefault();
        }, {passive:false});
    });

    // initial
    recalcAll();
})();
</script>
@endsection
