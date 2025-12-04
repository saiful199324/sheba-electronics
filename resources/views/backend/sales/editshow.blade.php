{{-- resources/views/backend/sales/editshow.blade.php --}}
@extends('backend.layouts.app')

@php
    $rowspan = $order->orderDetails->count();

    // Show only the "address" field if shipping_address is JSON; else show the raw string
    $shippingText = (function($raw){
        $a = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($a) && isset($a['address'])) {
            return (string) $a['address'];
        }
        return (string) $raw;
    })($order->shipping_address);
@endphp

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

            {{-- Debug/visibility only; server recomputes anyway --}}
            <input type="hidden" id="computedGrand" name="computed_grand" value="0">

            <div class="row">
                <div class="col-lg-12 table-responsive">
                    <table class="table-bordered aiz-table invoice-summary table">
                        <thead>
                        <tr class="bg-trans-dark">
                            <th class="min-col">#</th>
                            <th class="text-uppercase">{{ translate('Order Code') }}</th>
                            <th class="text-uppercase">{{ translate('Product Details') }}</th>
                            <th class="text-uppercase">{{ translate('Shipping Address') }}</th>
                            <th class="min-col text-uppercase text-center">{{ translate('Qty') }}</th>
                            <th class="min-col text-uppercase text-center">{{ translate('Price') }}</th>
                            <th class="min-col text-uppercase text-right">{{ translate('Total') }}</th>
                        </tr>
                        </thead>

                        <tbody>
                        @foreach ($order->orderDetails as $key => $detail)
                            @php
                                $qty  = max(1, (int) $detail->quantity);
                                $unit = (float) $detail->price; // UNIT price stored in DB
                            @endphp

                            <tr data-row="{{ $detail->id }}">
                                {{-- Index --}}
                                <td class="align-middle">{{ $key + 1 }}</td>

                                {{-- Order Code: render ONCE, span all rows --}}
                                @if ($loop->first)
                                    <td class="align-middle" rowspan="{{ $rowspan }}">{{ $order->code }}</td>
                                @endif

                                {{-- Product (per row) --}}
                                <td class="align-middle" style="min-width:280px;">
                                    @if ($detail->product)
                                        <div class="text-muted mb-1 small">
                                            <a href="{{ route('product', $detail->product->slug) }}" target="_blank">
                                                {{ $detail->product->getTranslation('name') }}
                                            </a>
                                        </div>
                                    @endif

                                    <select name="items[{{ $detail->id }}][product_id]"
                                            class="form-control form-control-sm js-product-select"
                                            data-placeholder="{{ translate('Search product…') }}"
                                            required>
                                        @if ($detail->product)
                                            <option value="{{ $detail->product_id }}" selected>
                                                {{ $detail->product->getTranslation('name') }}
                                            </option>
                                        @endif
                                        @foreach ($products as $p)
                                            @continue((int)$detail->product_id === (int)$p->id)
                                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                                        @endforeach
                                    </select>
                                </td>

                                {{-- Shipping Address: render ONCE, span all rows --}}
                                @if ($loop->first)
                                    <td class="align-middle" rowspan="{{ $rowspan }}" style="min-width:260px;">
                                        <label class="small text-muted d-block mb-1">{{ translate('Edit Shipping Address') }}</label>
                                        <input type="text"
                                            name="shipping_address"
                                            class="form-control"
                                            value="{{ old('shipping_address', $shippingText) }}"
                                            placeholder="{{ translate('e.g., Mirpur') }}">
                                        <small class="text-muted d-block mt-1">
                                            {{ translate('Only the address line is shown here (e.g., Mirpur).') }}
                                        </small>
                                    </td>
                                @endif

                                {{-- Qty --}}
                                <td class="text-center align-middle" style="width:160px;">
                                    <div class="input-group input-group-sm qty-group mx-auto" style="max-width:150px;">
                                        <div class="input-group-prepend">
                                            <button class="btn btn-light js-qty-minus" type="button" tabindex="-1">−</button>
                                        </div>
                                        <input type="number" inputmode="numeric" pattern="\d*" min="1" step="1"
                                               class="form-control text-center js-qty"
                                               name="items[{{ $detail->id }}][qty]"
                                               value="{{ $qty }}" required>
                                        <div class="input-group-append">
                                            <button class="btn btn-light js-qty-plus" type="button" tabindex="-1">+</button>
                                        </div>
                                    </div>
                                </td>

                                {{-- Unit price --}}
                                <td class="text-center align-middle" style="width:160px;">
                                    <input type="number" inputmode="decimal" min="0" step="any"
                                           class="form-control form-control-sm text-right js-unit"
                                           name="items[{{ $detail->id }}][unit]"
                                           value="{{ number_format($unit, 2, '.', '') }}" required>
                                </td>

                                {{-- Row Total --}}
                                <td class="text-right align-middle">
                                    <span class="js-row-total js-money">{{ single_price($qty * $unit) }}</span>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @php
                $sumPrice    = $order->orderDetails->sum(fn($d) => (float)$d->price * (int)max(1,$d->quantity));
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

{{-- Select2 styles (compact) --}}
@push('head')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<style>
.select2-container--default .select2-selection--single{
  height:34px;border:1px solid #e2e5ec;border-radius:.25rem;
}
.select2-container--default .select2-selection--single .select2-selection__rendered{
  line-height:32px;padding:0 28px 0 8px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;
}
.select2-container--default .select2-selection--single .select2-selection__arrow{height:32px;right:6px;}
.select2-dropdown{border-color:#e2e5ec;}
.select2-results__option{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
</style>
@endpush

@section('script')
<script>
(function () {
  /* money symbol autodetect */
  const probe   = document.querySelector('.js-money');
  const raw     = probe ? probe.textContent.trim() : '';
  const numeric = raw.replace(/[^\d.,-]/g, '');
  const symbol  = raw.replace(new RegExp(numeric.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')), '').trim();
  const isPrefix = symbol && raw.startsWith(symbol);
  const fmt = n => {
    const num = Number(n || 0).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2});
    return symbol ? (isPrefix ? (symbol + num) : (num + ' ' + symbol)) : num;
  };

  function cleanQty(el){
    let v = parseInt(el.value, 10);
    if (isNaN(v) || v < 1) v = 1;
    el.value = v;
    return v;
  }
  // Accept 4000 | 4,000 | 4 000 | 4000.5 | 4.000,50
  function readPrice(el){
    let s = String(el.value || '').trim();
    s = s.replace(/\s+/g,'');
    const hasC = s.includes(','), hasD = s.includes('.');
    if (hasC && hasD) s = s.replace(/,/g,'');          // comma thousands
    else if (hasC && !hasD) s = s.replace(/,/g,'.');   // comma decimal
    else if (/^\d+\.\d{3}$/.test(s)) s = s.replace(/\./g,''); // dot thousands
    const v = parseFloat(s);
    return isNaN(v) || v < 0 ? 0 : v;
  }
  function normalizePrice(el){ el.value = readPrice(el).toFixed(2); }

  function recalcRow(tr){
    const qty  = cleanQty(tr.querySelector('.js-qty'));
    const unit = readPrice(tr.querySelector('.js-unit'));
    const total = Math.max(0, qty * unit);
    const tgt = tr.querySelector('.js-row-total');
    if (tgt){ tgt.dataset.value = total; tgt.textContent = fmt(total); }
    return total;
  }
  function getDataValue(id){ const el=document.getElementById(id); return el ? parseFloat(el.dataset.value)||0 : 0; }
  function recalcAll(){
    let sub = 0;
    document.querySelectorAll('tr[data-row]').forEach(tr => sub += recalcRow(tr));
    const tax = getDataValue('js-tax'), shipping = getDataValue('js-shipping'), coupon = getDataValue('js-coupon');
    const grand = sub + tax + shipping - coupon;

    const subEl = document.getElementById('js-subtotal'); if (subEl){ subEl.dataset.value=sub; subEl.textContent=fmt(sub); }
    const grandEl = document.getElementById('js-grand'); if (grandEl){ grandEl.dataset.value=grand; grandEl.textContent=fmt(grand); }

    const hidden = document.getElementById('computedGrand'); if (hidden){ hidden.value = Number(grand||0).toFixed(2); }
  }

  const asEl = n => (n && n.nodeType === 1) ? n : null;
  const hasClass = (n,c)=> (asEl(n)?.classList?.contains(c))||false;
  const qClosest = (n,sel)=> asEl(n)?.closest?.(sel) || null;

  document.addEventListener('click', function(e){
    const t = asEl(e.target);
    if (hasClass(t,'js-qty-plus') || qClosest(t,'.js-qty-plus')) {
      const tr = qClosest(t,'tr[data-row]'); if (!tr) return;
      const input = tr.querySelector('.js-qty');
      input.value = ( (v=>isNaN(v)||v<1?1:v)(parseInt(input.value,10)) + 1 );
      recalcAll(); return;
    }
    if (hasClass(t,'js-qty-minus') || qClosest(t,'.js-qty-minus')) {
      const tr = qClosest(t,'tr[data-row]'); if (!tr) return;
      const input = tr.querySelector('.js-qty');
      const v = parseInt(input.value,10);
      input.value = (isNaN(v)||v<=1)?1:(v-1);
      recalcAll(); return;
    }
  });

  document.addEventListener('keydown', function(e){
    const t = asEl(e.target);
    if (hasClass(t,'js-qty') && ['-','+','e','E','.'].includes(e.key)) e.preventDefault();
    if (hasClass(t,'js-unit') && e.key === ',') {
      e.preventDefault();
      const start = t.selectionStart, end = t.selectionEnd;
      t.value = t.value.slice(0,start) + '.' + t.value.slice(end);
      t.setSelectionRange(start+1, start+1);
      recalcAll();
    }
  });

  document.addEventListener('input', function(e){
    const t = asEl(e.target);
    if (hasClass(t,'js-qty') || hasClass(t,'js-unit')) recalcAll();
  });
  document.addEventListener('blur', function(e){
    const t = asEl(e.target);
    if (hasClass(t,'js-unit')) { normalizePrice(t); recalcAll(); }
  }, true);

  document.querySelectorAll('.js-qty, .js-unit').forEach(el=>{
    el.addEventListener('wheel', ev=>{
      if (document.activeElement === el) ev.preventDefault();
    }, {passive:false});
  });

  recalcAll();
})();
</script>

{{-- jQuery fallback + Select2 init --}}
<script>
  (function ensureJQ(cb){
    if (window.jQuery) return cb(window.jQuery);
    var s=document.createElement('script');
    s.src='https://code.jquery.com/jquery-3.7.1.min.js';
    s.onload=function(){ cb(window.jQuery); };
    document.head.appendChild(s);
  })(function($){
    var initSel2=function(){
      if ($.fn.select2) {
        $('.js-product-select').each(function(){
          var $el=$(this);
          $el.select2({
            width:'100%',
            placeholder:$el.data('placeholder')||'Search…',
            minimumResultsForSearch:0,
            dropdownParent: $(document.body)
          });
        });
      }
    };
    if (!$.fn.select2){
      var s=document.createElement('script');
      s.src='https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js';
      s.onload=initSel2;
      document.body.appendChild(s);
    } else {
      initSel2();
    }
  });
</script>
@endsection
