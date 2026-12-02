{{-- Investment structure of Hou Ju Energy (figures from the design's business sheet). Fixed content, shown on the houju page only. --}}
@php
    $storage = [['Dong Hai Mu Energy Storage Co., Ltd.', 'DHM', '4.8'], ['Dong Hua Green Energy Co., Ltd.', 'DHG', '2.9'], ['Shengqun Energy Storage Technology Co., Ltd.', 'SQ', '16.2'], ['Shou Feng Electric Power Co., Ltd.', 'SF', '99']];
@endphp
<section class="biz-hou">
    <div class="biz-hou-head">
        <div>
            <span class="biz-eyebrow">HOU JU ENERGY AT A GLANCE</span>
            <h2>{!! __web('business.hou_title') !!}</h2>
        </div>
        <p>{{ __web('business.hou_lead') }}</p>
    </div>
    <div class="biz-hou-snapshot">
        <article><span>01</span><small>{{ __web('business.location') }}</small><strong>{{ __web('business.taiwan') }}</strong></article>
        <article><span>02</span><small>{{ __web('business.areas') }}</small><strong>{{ __web('business.areas_value') }}</strong></article>
        <article><span>03</span><small>{{ __web('business.share') }}</small><strong>25%</strong></article>
    </div>
    <div class="biz-ownership">
        <div class="biz-ownership-title"><span>{{ __web('business.structure') }}</span><strong>Hou Ju Energy Technology Corporation</strong></div>
        <div class="biz-ownership-bars">
            <div><span>MP Energy</span><b style="--share:75%">75%</b></div>
            <div><span>EGAT International</span><b style="--share:25%">25%</b></div>
        </div>
    </div>
    <div class="biz-project-switch" role="group" aria-label="{{ __web('business.switch_label') }}">
        <button type="button" data-biz-project="solar" aria-pressed="true">{{ __web('business.solar_tab') }}</button>
        <button type="button" data-biz-project="storage" aria-pressed="false">{{ __web('business.storage_tab') }}</button>
    </div>
    <div class="biz-panel biz-solar-panel" data-biz-panel="solar">
        <div class="biz-panel-intro">
            <div><small>FLOATING SOLAR</small><h3>Yuan-Yu Solar Energy Co., Ltd. (YY)</h3><p>{{ __web('business.solar_text') }}</p></div>
            <strong>37.58 <small>MW</small></strong>
        </div>
        <div class="biz-region-grid">
            <article><span>CHIAYI</span><strong>33.78 <small>MWp</small></strong><p>{{ __web('business.chiayi_text') }}</p></article>
            <article><span>PINGTUNG</span><strong>3.80 <small>MWp</small></strong><p>{{ __web('business.pingtung_text') }}</p></article>
        </div>
    </div>
    <div class="biz-panel" data-biz-panel="storage" hidden>
        <div class="biz-panel-intro">
            <div><small>BATTERY ENERGY STORAGE SYSTEM</small><h3>{{ __web('business.storage_title') }}</h3><p>{{ __web('business.storage_text') }}</p></div>
            <strong>4 <small>{{ __web('business.companies') }}</small></strong>
        </div>
        <div class="biz-storage">
            @foreach ($storage as $company)
                <article><small>{{ $company[1] }} / BESS</small><h3>{{ $company[0] }}</h3><strong>{{ $company[2] }} <small>MW</small></strong></article>
            @endforeach
        </div>
    </div>
    <p class="biz-hou-note">{{ __web('business.hou_note') }}</p>
</section>
