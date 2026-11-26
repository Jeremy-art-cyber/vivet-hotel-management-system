<div class="doc-head">
  <div>
    <div class="doc-brand">VIVET <span style="font-size:.5em;letter-spacing:.3em">HOTEL</span></div>
    <div class="small">{{ config('vivet.location') }}</div>
    <div class="small">
      @if(config('vivet.address')){{ config('vivet.address') }}<br>@endif
      @if(config('vivet.phone') || config('vivet.email')){{ config('vivet.phone') }} {{ config('vivet.email') }}
      @else<span class="placeholder">Hotel address &amp; contact to be confirmed (set in .env)</span>@endif
    </div>
  </div>
  <div class="right">
    <h2 style="font-size:1.4rem">{{ $docTitle }}</h2>
    <div class="mono">{{ $docNo }}</div>
    <div class="small muted">{{ $docDate->format('j F Y, H:i') }}</div>
  </div>
</div>
