@php($hpId = 'hp_website_url_'.uniqid())
<div class="recapp-hp-field" aria-hidden="true">
    <label for="{{ $hpId }}">Non compilare questo campo</label>
    <input
        id="{{ $hpId }}"
        type="text"
        name="website_url"
        value=""
        tabindex="-1"
        autocomplete="off"
    >
    <input type="hidden" name="_hp_ts" value="{{ now()->timestamp }}">
</div>
