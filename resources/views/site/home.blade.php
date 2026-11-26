<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Vivet Hotel | A More Thoughtful Stay · {{ config('vivet.location') }}</title>
  <meta name="description" content="Vivet Hotel, {{ config('vivet.location') }} — comfortable rooms, welcoming dining and leisure spaces, and attentive hospitality. Check availability and send a reservation request online.">
  <meta property="og:title" content="Vivet Hotel — A little more special. A lot more welcoming.">
  <meta property="og:description" content="Comfortable rooms, welcoming spaces and personal hospitality in {{ config('vivet.location') }}.">
  <meta property="og:type" content="website">
  <meta property="og:image" content="{{ site_image('hero', null, 1200) }}">
  <meta name="theme-color" content="#172018">
  <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
  <link rel="stylesheet" href="{{ asset('css/site.css') }}?v=1">
</head>
<body>
<a href="#main" class="skip-link">Skip to content</a>
<div class="progress-bar" aria-hidden="true"><i id="progress"></i></div>

{{-- ================= HEADER ================= --}}
<header class="site-header" id="siteHeader">
  <div class="shell header-row">
    <a href="#top" class="brand" aria-label="Vivet Hotel — home">
      <canvas class="petal-canvas" aria-hidden="true"></canvas>
      <span class="brand-bg" style="background-image:{{ site_bg('brand-floral', 900) }}" aria-hidden="true"></span>
      <span class="brand-mark" aria-hidden="true">V</span>
      <span class="brand-text"><strong>VIVET</strong><small>HOTEL</small></span>
    </a>
    <nav class="main-nav" id="mainNav" aria-label="Main">
      <a href="#experience">Experience</a>
      <a href="#rooms">Rooms</a>
      <a href="#amenities">Amenities</a>
      <a href="#hotel-spaces">Spaces</a>
      <a href="#dining">Dining</a>
      <a href="#gallery">Gallery</a>
      <a href="#moments">Moments</a>
      <a href="#faq">FAQ</a>
      <a href="#contact">Contact</a>
    </nav>
    <a href="#availability" class="btn btn-gold header-cta">Book</a>
    <button class="nav-toggle" aria-controls="mainNav" aria-expanded="false" id="navToggle"><span></span><span></span><span class="sr-only">Menu</span></button>
  </div>
</header>

{{-- Section dots --}}
<nav class="dots" aria-label="Sections" id="dots">
  @foreach(['top' => 'Welcome', 'experience' => 'A day at Vivet', 'rooms' => 'Rooms', 'amenities' => 'Amenities', 'hotel-spaces' => 'Spaces', 'gallery' => 'Gallery', 'dining' => 'Dining', 'moments' => 'Moments', 'availability' => 'Book', 'faq' => 'FAQ', 'contact' => 'Contact'] as $id => $label)
    <a href="#{{ $id }}" data-dot="{{ $id }}"><span>{{ $label }}</span></a>
  @endforeach
</nav>

<main id="main">

{{-- ================= HERO ================= --}}
<section class="hero" id="top">
  <div class="hero-media" aria-hidden="true">
    <div class="hero-img" style="background-image:{{ site_bg('hero', 2400) }}"></div>
    <div class="hero-shade"></div>
  </div>
  <div class="shell hero-inner">
    <p class="eyebrow reveal">Welcome to Vivet Hotel · {{ config('vivet.location') }}</p>
    <h1 class="hero-title" data-split>A relaxing stay, made <em>memorable.</em></h1>
    <p class="hero-lead reveal">Make yourself at home in thoughtfully prepared rooms, enjoy welcoming spaces, and let our team take care of the details. From arrival to departure, we want every part of your stay to feel easy.</p>
    <div class="hero-actions reveal">
      <a href="#rooms" class="btn btn-gold magnetic">Explore Our Rooms</a>
      <a href="#experience" class="btn btn-ghost magnetic">Take the tour ↓</a>
    </div>

    {{-- Quick availability bar --}}
    <form class="quick-book reveal" id="quickBook" aria-label="Quick availability search">
      <label><span>Check-in</span><input type="date" name="check_in" required></label>
      <label><span>Check-out</span><input type="date" name="check_out" required></label>
      <label><span>Guests</span>
        <select name="guests">@for($i = 1; $i <= 6; $i++)<option value="{{ $i }}" @selected($i === 2)>{{ $i }} {{ $i === 1 ? 'guest' : 'guests' }}</option>@endfor</select></label>
      <button class="btn btn-gold" type="submit">Check availability</button>
    </form>
  </div>
  <div class="hero-cards" aria-hidden="true">
    <div class="float-card" data-depth="0.25"><small>Comfort</small><strong>Thoughtful</strong><span>Well-prepared spaces for a restful stay</span></div>
    <div class="float-card" data-depth="0.45"><small>Hospitality</small><strong>Personal</strong><span>A friendly team ready to help</span></div>
  </div>
  <a href="#experience" class="scroll-cue" aria-label="Scroll to the next section"><span></span></a>
</section>

{{-- ================= A DAY AT VIVET (scrollytelling) ================= --}}
<section class="story" id="experience" aria-labelledby="story-title">
  <div class="story-sky" id="sky" aria-hidden="true">
    <div class="stars"></div>
    <svg class="arc" viewBox="0 0 1000 500" preserveAspectRatio="none">
      <path id="arcPath" d="M -40 480 Q 500 -120 1040 480" fill="none" stroke="rgba(255,255,255,.18)" stroke-dasharray="4 10"/>
    </svg>
    <div class="orb" id="orb"></div>
  </div>
  <div class="shell story-grid">
    <div class="story-steps">
      <header class="story-head">
        <p class="eyebrow">Scroll through a stay</p>
        <h2 id="story-title">A day at <em>Vivet</em></h2>
        <p>From the moment you arrive to the morning you leave — here's how a stay unfolds.</p>
      </header>
      @php
        $story = [
          ['slot' => 'space-reception', 'phase' => 'Afternoon', 'title' => 'Arrive & be welcomed', 'text' => 'Our front desk team is ready to welcome you and help make arrival straightforward.'],
          ['slot' => 'room-deluxe-room', 'phase' => 'Afternoon', 'title' => 'Settle into your room', 'text' => 'Inviting accommodation designed to help you settle in and unwind after the journey.'],
          ['slot' => 'space-pool', 'phase' => 'Golden hour', 'title' => 'A poolside pause', 'text' => 'Take time to refresh and enjoy the hotel\'s leisure spaces during your stay.'],
          ['slot' => 'space-restaurant', 'phase' => 'Evening', 'title' => 'Dinner together', 'text' => 'Good food and a relaxed setting in the hotel\'s restaurant — something delicious to share.'],
          ['slot' => 'space-bar', 'phase' => 'Night', 'title' => 'Unwind at the lounge', 'text' => 'Relax with a drink and enjoy the evening in the bar lounge.'],
          ['slot' => 'room-detail', 'phase' => 'Late night', 'title' => 'A restful night', 'text' => 'Comfortable accommodation for restful nights and easy mornings.'],
          ['slot' => 'breakfast', 'phase' => 'Morning', 'title' => 'Start the day well', 'text' => 'Wake up refreshed and ease into the morning before your plans begin.'],
          ['slot' => 'hero', 'phase' => 'Departure', 'title' => 'Until next time', 'text' => 'Our team is here to help with anything you need before you go — and to welcome you back.'],
        ];
      @endphp
      @foreach($story as $i => $s)
        <article class="step" data-step="{{ $i }}" data-phase="{{ $i }}">
          <span class="step-phase">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }} · {{ $s['phase'] }}</span>
          <h3>{{ $s['title'] }}</h3>
          <p>{{ $s['text'] }}</p>
          <div class="step-img-mobile" style="background-image:{{ site_bg($s['slot'], 900) }}" aria-hidden="true"></div>
        </article>
      @endforeach
    </div>
    <div class="story-stage" aria-hidden="true">
      <div class="stage-frame">
        @foreach($story as $i => $s)
          <div class="stage-img @if($i === 0) on @endif" data-img="{{ $i }}" style="background-image:{{ site_bg($s['slot'], 1400) }}"></div>
        @endforeach
        <div class="stage-caption"><span id="stageNo">01</span><span id="stagePhase">Afternoon</span></div>
      </div>
      <div class="clock" id="clock"><i></i></div>
    </div>
  </div>
</section>

{{-- ================= ROOMS EXPLORER ================= --}}
<section class="section rooms" id="rooms" aria-labelledby="rooms-title">
  <div class="shell">
    <header class="sec-head">
      <p class="eyebrow">Find your room</p>
      <h2 id="rooms-title">Who's coming along?</h2>
      <p>Choose your party size and watch the rooms that fit come forward. Tap a room to look inside.</p>
    </header>

    <div class="party" role="group" aria-label="Party size">
      <button type="button" class="round" data-party="-1" aria-label="Fewer guests">−</button>
      <div class="party-people" id="partyPeople" aria-live="polite"></div>
      <button type="button" class="round" data-party="1" aria-label="More guests">+</button>
      <span class="party-label"><strong id="partyCount">2</strong> <span id="partyWord">guests</span></span>
    </div>

    <div class="room-deck" id="roomDeck">
      @foreach($roomTypes as $t)
        <article class="room-card tilt" data-max="{{ $t->max_occupancy }}" data-type="{{ $t->id }}" tabindex="0" role="button" aria-label="View {{ $t->name }}">
          <div class="room-photo" style="background-image:{{ $t->imageCss() }}"></div>
          <div class="room-body">
            <span class="room-meta">Room collection · up to {{ $t->max_occupancy }} guests</span>
            <h3>{{ $t->name }}</h3>
            <p>{{ $t->description }}</p>
            <span class="room-more">Look inside →</span>
          </div>
          <span class="room-fit" aria-hidden="true">Fits your party</span>
          <span class="room-nofit">For up to {{ $t->max_occupancy }} guests</span>
        </article>
      @endforeach
    </div>
    <p class="note">Illustrative photos. Contact the hotel to confirm room details and occupancy.</p>
  </div>

  {{-- Room detail drawer --}}
  <div class="drawer" id="roomDrawer" role="dialog" aria-modal="true" aria-labelledby="drawerTitle" hidden>
    <div class="drawer-backdrop" data-close></div>
    <div class="drawer-panel">
      <button class="drawer-close" data-close aria-label="Close">×</button>
      <div class="drawer-photo" id="drawerPhoto"></div>
      <div class="drawer-body">
        <span class="room-meta" id="drawerMeta"></span>
        <h3 id="drawerTitle"></h3>
        <p id="drawerDesc"></p>
        <div class="drawer-facts">
          <div><small>Guests</small><strong id="drawerGuests"></strong></div>
          <div><small>Beds</small><strong id="drawerBeds"></strong></div>
          <div><small>Rate</small><strong id="drawerRate"></strong></div>
        </div>
        <ul class="chips" id="drawerAmenities"></ul>
        <button class="btn btn-gold" id="drawerBook">Request this room</button>
      </div>
    </div>
  </div>
</section>

{{-- ================= AMENITIES ================= --}}
<section class="section amenities" id="amenities" aria-labelledby="amen-title">
  <div class="shell">
    <header class="sec-head">
      <p class="eyebrow">Made for your stay</p>
      <h2 id="amen-title">Services &amp; Amenities</h2>
    </header>
    @php
      $amen = [
        ['Easy Reservations', 'Get in touch with our team to ask about room options and plan your visit.', '<rect x="8" y="12" width="32" height="28" rx="4"/><path d="M8 20h32M16 8v8M32 8v8M17 29l5 5 9-10"/>'],
        ['Comfortable Rooms', 'Choose from inviting accommodation designed to help you settle in and unwind.', '<path d="M6 34V18M6 26h36v8M42 34V24a6 6 0 0 0-6-6H22v8"/><circle cx="14" cy="21" r="4"/>'],
        ['Warm Reception', 'Our front desk team is ready to welcome you and help make arrival straightforward.', '<path d="M10 30a14 14 0 0 1 28 0M6 34h36M24 12v4"/><circle cx="24" cy="10" r="2"/>'],
        ['Dining', 'Enjoy good food and a relaxed setting in the hotel\'s restaurant and bar area.', '<path d="M14 6v14a4 4 0 0 0 8 0V6M18 6v36M34 6c-4 0-6 6-6 12s2 8 6 8v16"/>'],
        ['Pool & Leisure', 'Take time to refresh and enjoy the hotel\'s leisure spaces during your stay.', '<path d="M4 30c4 0 4 3 8 3s4-3 8-3 4 3 8 3 4-3 8-3 4 3 8 3M4 38c4 0 4 3 8 3s4-3 8-3 4 3 8 3 4-3 8-3 4 3 8 3M16 26V10a4 4 0 0 1 8 0M30 26V10a4 4 0 0 1 8 0M16 16h14M16 22h14"/>'],
        ['Helpful Guest Service', 'Ask our team for assistance with hotel facilities and information about your visit.', '<path d="M8 22a16 16 0 1 1 32 0v8a4 4 0 0 1-4 4h-2V22h6M8 22v8a4 4 0 0 0 4 4h2V22H8M30 34c0 4-3 6-8 6"/>'],
      ];
    @endphp
    <div class="amen-grid">
      @foreach($amen as $a)
        <div class="amen reveal" style="--d: {{ $loop->index * 70 }}ms">
          <svg viewBox="0 0 48 48" class="draw" aria-hidden="true">{!! $a[2] !!}</svg>
          <h3>{{ $a[0] }}</h3>
          <p>{{ $a[1] }}</p>
        </div>
      @endforeach
    </div>
  </div>
</section>

{{-- ================= HOTEL SPACES (horizontal scroll) ================= --}}
<section class="spaces" id="hotel-spaces" aria-labelledby="spaces-title">
  <div class="spaces-sticky">
    <div class="shell spaces-head">
      <p class="eyebrow">Hotel experience areas</p>
      <h2 id="spaces-title">Spaces to slow down</h2>
      <p class="muted">Keep scrolling to wander through the hotel.</p>
    </div>
    <div class="spaces-track" id="spacesTrack">
      @php
        $spaces = [
          ['space-restaurant', 'Dining', 'Restaurant', 'Enjoy a relaxed meal in the hotel\'s dining space. Ask reception about service times and menu options.'],
          ['space-reception', 'Arrival', 'Reception', 'Speak with the reception team for a warm welcome, check-in assistance, and help during your visit.'],
          ['space-pool', 'Relaxation', 'Pool Area', 'Take a moment to unwind by the pool. Please contact the hotel to confirm access and opening hours.'],
          ['space-bar', 'Leisure', 'Bar Lounge', 'Relax with a drink and enjoy the hotel\'s bar area. Ask the team about current service times.'],
          ['garden', 'Outdoors', 'Garden & Terrace', 'Fresh air and a quiet corner to read, talk or simply pause between plans.'],
        ];
      @endphp
      @foreach($spaces as $s)
        <article class="space-card">
          <div class="space-img" style="background-image:{{ site_bg($s[0], 1400) }}"></div>
          <div class="space-copy">
            <span class="room-meta">{{ $s[1] }}</span>
            <h3>{{ $s[2] }}</h3>
            <p>{{ $s[3] }}</p>
          </div>
          <span class="space-no">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
        </article>
      @endforeach
    </div>
    <div class="shell"><div class="spaces-progress"><i id="spacesBar"></i></div></div>
  </div>
</section>

{{-- ================= GALLERY (explore wall) ================= --}}
<section class="section gallery" id="gallery" aria-labelledby="gal-title">
  <div class="shell">
    <header class="sec-head sec-head-row">
      <div>
        <p class="eyebrow">A look around</p>
        <h2 id="gal-title">Explore the wall</h2>
        <p>Drag to wander. Tap any photo to open it, then pinch, scroll or double-tap to zoom in.</p>
      </div>
      <div class="view-toggle" role="group" aria-label="Gallery view">
        <button type="button" class="on" data-view="wall">Wall</button>
        <button type="button" data-view="grid">Grid</button>
      </div>
    </header>
  </div>
  @php
    $gallery = [
      ['hero', 'A place to slow down', 'w3 h2'], ['room-deluxe-room', 'Restful rooms', 'w2 h2'], ['space-restaurant', 'Dining together', 'w2 h1'],
      ['space-pool', 'Poolside moments', 'w2 h2'], ['space-bar', 'Evening at the lounge', 'w2 h1'], ['room-executive-room', 'Space to settle in', 'w2 h2'],
      ['breakfast', 'Easy mornings', 'w2 h1'], ['room-premium-suite', 'A little extra', 'w3 h2'], ['space-reception', 'A warm welcome', 'w2 h1'],
      ['dish-1', 'From the kitchen', 'w1 h1'], ['garden', 'Fresh air', 'w2 h1'], ['room-family-room', 'Room for everyone', 'w2 h2'],
      ['evening', 'After dark', 'w2 h1'], ['dish-4', 'A sweet finish', 'w1 h1'], ['room-detail', 'The small details', 'w2 h1'],
    ];
  @endphp
  <div class="wall-viewport" id="wall" tabindex="0" aria-label="Photo wall. Use arrow keys to pan.">
    <div class="wall" id="wallInner">
      @foreach($gallery as $i => $g)
        <figure class="tile-ph {{ $g[2] }}" data-index="{{ $i }}">
          <img src="{{ site_image($g[0], null, 1000) }}" data-full="{{ site_image($g[0], null, 2400) }}" data-fallback="{{ site_fallback($g[0], 1000) }}"
               alt="{{ $g[1] }} — illustrative photo" loading="lazy" draggable="false" onerror="if(this.dataset.fallback&&this.src!==this.dataset.fallback){this.src=this.dataset.fallback;this.dataset.full=this.dataset.fallback.replace('w=1000','w=2400')}">
          <figcaption>{{ $g[1] }}</figcaption>
        </figure>
      @endforeach
    </div>
  </div>
  <div class="shell"><p class="note">Illustrative stock photos — to be replaced with photos of Vivet Hotel.</p></div>

  <div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Photo viewer" hidden>
    <div class="lb-stage" id="lbStage"><img id="lbImg" alt=""></div>
    <div class="lb-bar">
      <span id="lbCap"></span>
      <div class="lb-tools">
        <button type="button" data-lb="zoomout" aria-label="Zoom out">−</button>
        <button type="button" data-lb="reset" aria-label="Reset zoom">⟲</button>
        <button type="button" data-lb="zoomin" aria-label="Zoom in">+</button>
        <button type="button" data-lb="prev" aria-label="Previous photo">‹</button>
        <button type="button" data-lb="next" aria-label="Next photo">›</button>
        <button type="button" data-lb="close" aria-label="Close viewer">×</button>
      </div>
    </div>
  </div>
</section>

{{-- ================= DINING ================= --}}
<section class="section dining" id="dining" aria-labelledby="dining-title">
  <div class="shell">
    <header class="sec-head">
      <p class="eyebrow">Kitchen inspirations</p>
      <h2 id="dining-title">A Taste of Vivet</h2>
      <p>Settle in for generous flavours, comforting favourites, and something delicious to share. Hover or tap a plate to find out more.</p>
    </header>
    @php
      $dishes = [
        ['dish-1', 'House favourite', 'Slow-Braised BBQ Ribs', 'Tender, glazed ribs with a smoky-sweet finish, served with golden fries and crisp slaw.'],
        ['dish-2', 'Fresh & bright', 'Garden Harvest Bowl', 'Seasonal greens, roasted vegetables, herbs, and a lively house dressing.'],
        ['dish-3', 'From the grill', 'Ember-Grilled Platter', 'A savoury grilled selection with warm sides, made for sharing around the table.'],
        ['dish-4', 'A sweet finish', 'Vanilla & Berry Sundae', 'Creamy vanilla, ripe berries, and a little crunch to finish your evening on a high note.'],
      ];
    @endphp
    <div class="dish-row">
      @foreach($dishes as $d)
        <button type="button" class="dish reveal" style="--d: {{ $loop->index * 90 }}ms" aria-expanded="false">
          <span class="dish-plate" style="background-image:{{ site_bg($d[0], 900) }}"></span>
          <span class="dish-tag">{{ $d[1] }}</span>
          <span class="dish-name">{{ $d[2] }}</span>
          <span class="dish-desc">{{ $d[3] }}</span>
        </button>
      @endforeach
    </div>
    <p class="note">Menu ideas shown for presentation. Please confirm dishes, ingredients, dietary options and availability with the hotel.</p>
  </div>
</section>

{{-- ================= MOMENTS (videos) ================= --}}
<section class="section moments" id="moments" aria-labelledby="moments-title">
  <div class="shell">
    <header class="sec-head">
      <p class="eyebrow">Watch &amp; unwind</p>
      <h2 id="moments-title">A Few Moments at Vivet</h2>
      <p>A glimpse of the welcoming service, kitchen craft, and leisure that make a hotel stay memorable.</p>
    </header>
    @php
      $videos = [
        ['From the Kitchen', 'A chef adds the finishing touch to a freshly prepared dish.', '7818021/7818021-hd_1920_1080_24fps.mp4', '7818021/blaze-blazing-brandy-chef-7818021.jpeg', 'kitchen'],
        ['A Warm Welcome', 'Our reception team is ready to help guests feel at home.', '7820473/7820473-hd_1920_1080_25fps.mp4', '7820473/administration-adult-art-book-series-7820473.jpeg', 'reception'],
        ['Poolside Pause', 'Take a refreshing break and enjoy a little time by the water.', '8685964/8685964-hd_1080_1920_30fps.mp4', '8685964/action-athlete-athletic-blue-water-8685964.jpeg', 'pool'],
      ];
    @endphp
    <div class="moment-grid">
      @foreach($videos as $v)
        @php $local = file_exists(public_path('videos/'.$v[4].'.mp4')); @endphp
        <article class="moment reveal @if($loop->last) tall @endif">
          <video muted loop playsinline preload="none"
                 poster="https://images.pexels.com/videos/{{ $v[3] }}?auto=compress&w=900"
                 data-src="{{ $local ? asset('videos/'.$v[4].'.mp4') : 'https://videos.pexels.com/video-files/'.$v[2] }}"></video>
          <button type="button" class="play" aria-label="Play or pause {{ $v[0] }}"><span></span></button>
          <div class="moment-copy"><h3>{{ $v[0] }}</h3><p>{{ $v[1] }}</p></div>
        </article>
      @endforeach
    </div>
    <p class="note">Illustrative stock footage from <a href="https://www.pexels.com/video/chef-cooking-with-alcohol-7818021/" target="_blank" rel="noopener">Mario Schafer</a>, <a href="https://www.pexels.com/video/woman-talking-to-the-hotel-receptionist-7820473/" target="_blank" rel="noopener">Mikhail Nilov</a> and <a href="https://www.pexels.com/video/swimmers-having-a-competition-8685964/" target="_blank" rel="noopener">Kindel Media</a> via Pexels — to be replaced with Vivet Hotel's own clips.</p>
  </div>
</section>

{{-- ================= BOOKING ================= --}}
<section class="section booking" id="availability" aria-labelledby="book-title">
  <div class="shell">
    <header class="sec-head">
      <p class="eyebrow">Reservation request</p>
      <h2 id="book-title">Ask About Availability</h2>
      <p>Pick your dates on the calendar, see which rooms are free, and send a request. Our team will contact you to confirm — a request is not yet a confirmed booking.</p>
    </header>

    <ol class="book-steps" aria-label="Progress">
      <li class="on" data-bstep="1"><span>1</span>Dates</li>
      <li data-bstep="2"><span>2</span>Room</li>
      <li data-bstep="3"><span>3</span>Your details</li>
      <li data-bstep="4"><span>4</span>Sent</li>
    </ol>

    <div class="book-card">
      {{-- Step 1: calendar --}}
      <div class="bpanel on" data-panel="1">
        <div class="cal-ui">
          <div class="cal-nav">
            <button type="button" class="round" id="calPrev" aria-label="Previous month">‹</button>
            <div class="cal-months" id="calMonths"></div>
            <button type="button" class="round" id="calNext" aria-label="Next month">›</button>
          </div>
          <aside class="cal-side">
            <div class="sel-box"><small>Check-in</small><strong id="selIn">Select a date</strong></div>
            <div class="sel-box"><small>Check-out</small><strong id="selOut">—</strong></div>
            <div class="sel-box"><small>Nights</small><strong id="selNights">—</strong></div>
            <div class="sel-box"><small>Guests</small>
              <div class="stepper"><button type="button" class="round sm" data-g="-1" aria-label="Fewer guests">−</button><strong id="selGuests">2</strong><button type="button" class="round sm" data-g="1" aria-label="More guests">+</button></div></div>
            <button type="button" class="btn btn-gold wide" id="btnCheck" disabled>See available rooms</button>
            <p class="err" id="calErr" role="alert"></p>
          </aside>
        </div>
      </div>

      {{-- Step 2: results --}}
      <div class="bpanel" data-panel="2">
        <div class="results-head"><p id="resultsSummary"></p><button type="button" class="link" data-goto="1">← Change dates</button></div>
        <div class="results" id="results"></div>
      </div>

      {{-- Step 3: details --}}
      <div class="bpanel" data-panel="3">
        <div class="results-head"><p id="detailsSummary"></p><button type="button" class="link" data-goto="2">← Change room</button></div>
        <form id="requestForm" class="req-form" novalidate>
          <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
          <label class="fl"><input name="first_name" required maxlength="80" autocomplete="given-name" placeholder=" "><span>First name</span></label>
          <label class="fl"><input name="last_name" required maxlength="80" autocomplete="family-name" placeholder=" "><span>Last name</span></label>
          <label class="fl"><input name="email" type="email" required autocomplete="email" placeholder=" "><span>Email address</span></label>
          <label class="fl"><input name="phone" type="tel" required autocomplete="tel" placeholder=" "><span>Phone (e.g. +254 7XX XXX XXX)</span></label>
          <label class="fl full"><textarea name="special_requests" maxlength="500" placeholder=" "></textarea><span>Additional requests (optional)</span></label>
          <label class="consent full"><input type="checkbox" name="consent" value="1" required> <span>I agree that Vivet Hotel may use these details only to respond to this request, in line with the Kenya Data Protection Act, 2019.</span></label>
          <div class="full form-foot">
            <p class="err" id="formErr" role="alert"></p>
            <button class="btn btn-gold" type="submit" id="btnSend">Send reservation request</button>
          </div>
        </form>
      </div>

      {{-- Step 4: done --}}
      <div class="bpanel" data-panel="4">
        <div class="ticket" id="ticket">
          <div class="ticket-main">
            <p class="eyebrow">Request received</p>
            <h3>Thank you, <span id="tName"></span>.</h3>
            <p>Our reservations team will contact you to confirm availability and details. Please keep your reference.</p>
            <dl>
              <div><dt>Room</dt><dd id="tRoom"></dd></div>
              <div><dt>Check-in</dt><dd id="tIn"></dd></div>
              <div><dt>Check-out</dt><dd id="tOut"></dd></div>
              <div><dt>Nights</dt><dd id="tNights"></dd></div>
            </dl>
          </div>
          <div class="ticket-stub">
            <small>Reference</small>
            <strong id="tRef"></strong>
            <span class="stamp">Pending<br>confirmation</span>
          </div>
        </div>
        <button type="button" class="btn btn-ghost-dark" data-goto="1" id="btnAnother">Make another request</button>
      </div>
    </div>
  </div>
</section>

{{-- ================= FAQ ================= --}}
<section class="section faq" id="faq" aria-labelledby="faq-title">
  <div class="shell faq-grid">
    <header class="sec-head">
      <p class="eyebrow">Before you visit</p>
      <h2 id="faq-title">Frequently Asked Questions</h2>
      <p>Please confirm hotel-specific policies directly with reception; some details below are still being verified.</p>
    </header>
    <div class="faq-list">
      @php
        $faqs = [
          ['How do I check room availability?', 'Use the calendar in the "Ask About Availability" section to choose your dates and party size. You\'ll see which room types are free, and you can send a reservation request. Our team will contact you to confirm.'],
          ['Is my request a confirmed booking?', 'Not yet. Your request is saved with a reference number and our reservations team will contact you to confirm availability, rates and details.'],
          ['What are the check-in and check-out times?', 'These times have not been confirmed yet. Please check with Vivet Hotel reception before planning your arrival or departure.'],
          ['Is the swimming pool open to all guests?', 'Pool access, opening hours, and any age or guest restrictions need to be confirmed with the hotel.'],
          ['Can you accommodate dietary needs?', 'Please contact the restaurant or reception in advance to discuss ingredients, allergies, and available dietary options.'],
          ['How is my personal information used?', 'We only use the details you share to respond to your reservation request and manage your stay, in line with the Kenya Data Protection Act, 2019.'],
        ];
      @endphp
      @foreach($faqs as $f)
        <details class="qa">
          <summary>{{ $f[0] }}<i aria-hidden="true"></i></summary>
          <div class="qa-body"><p>{{ $f[1] }}</p></div>
        </details>
      @endforeach
    </div>
  </div>
</section>

{{-- ================= PLANNING YOUR STAY ================= --}}
<section class="section plan" id="visit" aria-labelledby="plan-title">
  <div class="shell">
    <header class="sec-head center">
      <p class="eyebrow">We're here to help</p>
      <h2 id="plan-title">Planning Your Stay</h2>
    </header>
    <div class="plan-line" id="planLine">
      <svg class="plan-path" viewBox="0 0 1000 40" preserveAspectRatio="none" aria-hidden="true"><path d="M 60 20 L 940 20" pathLength="1"/></svg>
      @foreach([['Choose a Room', 'Explore the room options above and send a request with your preferred dates.'], ['Arrange Your Visit', 'Our reservations team contacts you to confirm availability, rates and any requests.'], ['Enjoy Your Stay', 'When you arrive, our team helps you get settled and answers questions about the hotel.']] as $p)
        <div class="plan-step reveal" style="--d: {{ $loop->index * 140 }}ms"><span class="plan-no">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><h3>{{ $p[0] }}</h3><p>{{ $p[1] }}</p></div>
      @endforeach
    </div>
  </div>
</section>

{{-- ================= CTA + CONTACT ================= --}}
<section class="cta-band">
  <div class="shell cta-inner">
    <div><h2>Ready to plan a stay at Vivet Hotel?</h2><p>Choose your dates and room, then our team confirms the details with you.</p></div>
    <a href="#availability" class="btn btn-gold magnetic">Ask About Availability</a>
  </div>
</section>

<section class="section contact" id="contact" aria-labelledby="contact-title">
  <div class="shell contact-grid">
    <div>
      <p class="eyebrow">Reservations &amp; Guest Services</p>
      <h2 id="contact-title">Get in touch</h2>
      <ul class="contact-list">
        <li><small>Location</small>{{ config('vivet.address') ?: config('vivet.location') }}</li>
        <li><small>Phone</small>@if(config('vivet.phone'))<a href="tel:{{ preg_replace('/\s+/', '', config('vivet.phone')) }}">{{ config('vivet.phone') }}</a>@else<span class="tbc">To be confirmed</span>@endif</li>
        <li><small>Email</small>@if(config('vivet.email'))<a href="mailto:{{ config('vivet.email') }}">{{ config('vivet.email') }}</a>@else<span class="tbc">To be confirmed</span>@endif</li>
      </ul>
    </div>
    <div class="map-box">
      @if(config('vivet.map_embed_url'))
        <iframe src="{{ config('vivet.map_embed_url') }}" title="Map to Vivet Hotel" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
      @else
        <div class="map-placeholder"><span class="pin"></span><p>Map will appear here once the hotel's address is confirmed.</p></div>
      @endif
    </div>
  </div>
</section>
</main>

<footer class="site-footer">
  <div class="shell footer-row">
    <span><strong>VIVET HOTEL</strong> &nbsp; {{ config('vivet.tagline') }}</span>
    <span>© {{ now()->year }} Vivet Hotel · <a href="#contact">Guest services</a> · <a href="{{ route('login') }}">Staff login</a></span>
  </div>
</footer>

<a class="mobile-book" href="#availability">Ask About Availability</a>

@php
  $roomsJson = $roomTypes->map(fn ($t) => [
      'id' => $t->id, 'name' => $t->name, 'max' => $t->max_occupancy, 'beds' => $t->bed_configuration,
      'desc' => $t->description, 'amenities' => $t->amenities ?? [], 'image' => $t->imageUrl(), 'bg' => $t->imageCss(),
      'rate' => $showRates ? (float) $t->base_rate : null,
  ])->values();
@endphp
<script>
  window.VIVET = {
    rooms: @json($roomsJson),
    showRates: @json($showRates),
    endpoints: { availability: @json(route('site.availability')), request: @json(route('site.request')) },
    today: @json(today()->toDateString()),
  };
</script>
<script src="{{ asset('js/site.js') }}?v=1" defer></script>
</body>
</html>
