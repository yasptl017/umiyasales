@php
  $zoomAttrs = '';
  if ($p->image_url) {
      $a = ['data-zoom' => $p->image_url, 'data-title' => $p->title, 'data-price' => '₹'.number_format($p->price, 0), 'role' => 'button', 'tabindex' => '0', 'aria-label' => 'View photo of '.$p->title];
      if ($p->mrp && $p->mrp > $p->price) { $a['data-mrp'] = '₹'.number_format($p->mrp, 0); $a['data-off'] = $p->discount.'% OFF'; }
      if (count($p->gallery) > 1) { $a['data-gallery'] = json_encode($p->gallery); }
      if ($p->sold_out) { $a['data-sold'] = '1'; }
      foreach ($a as $k => $v) { $zoomAttrs .= ' '.$k.'="'.e($v).'"'; }
  }
@endphp
<div class="card {{ $p->sold_out ? 'sold' : '' }}">
  <div class="img"{!! $zoomAttrs !!}>
    @if($p->image_url)<img src="{{ $p->image_url }}" alt="{{ $p->title }}" loading="lazy">@endif
    @if($p->discount > 0)<span class="badge">{{ $p->discount }}% OFF</span>@endif
    @if($p->is_today && !$p->sold_out)<span class="badge new">NEW</span>@endif
    @if($p->sold_out)<div class="sold-tag"><span>SOLD OUT</span></div>@endif
  </div>
  <div class="body">
    <h3 title="{{ $p->title }}"><a href="{{ route('product.show', $p) }}">{{ $p->title }}</a></h3>
    <div class="price">
      <b>₹{{ number_format($p->price, 0) }}</b>
      @if($p->mrp && $p->mrp > $p->price)<s>₹{{ number_format($p->mrp, 0) }}</s>@endif
    </div>
    @if($p->sold_out)
      <span class="btn disabled">Sold Out</span>
    @else
      <div class="card-actions">
        <button class="btn cart-add" type="button" data-cart-add data-product-id="{{ $p->id }}" data-product-title="{{ $p->title }}" data-product-price="{{ $p->price }}" data-product-url="{{ $p->detailUrl() }}" aria-label="Add {{ $p->title }} to cart" title="Add to cart"><svg class="i"><use href="#i-cart"/></svg></button>
        <a class="btn wa" href="{{ $p->whatsappUrl() }}" target="_blank" rel="noopener"><svg class="i"><use href="#i-whatsapp"/></svg> Buy now</a>
      </div>
    @endif
  </div>
</div>
