<div class="starter-carousel-responsive">
    @include('site.starter.banner-slideshow', ['slides' => $desktop, 'settings' => $settings, 'device' => 'desktop'])
    @include('site.starter.banner-slideshow', ['slides' => $mobile, 'settings' => $settings, 'device' => 'mobile'])
</div>
