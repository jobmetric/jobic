@php
    $linkDriver = $registry->has($driver) ? $registry->get($driver) : null;
    $fields = $linkDriver?->form()->build()->getAllCustomFields() ?? [];
@endphp
@if(!$linkDriver || ($linkDriver instanceof \App\Contracts\SearchableMenuLinkDriver && !$linkDriver->selectable()))
    <p class="crud-menu-link-note" role="status"><x-vuero.icon name="info" size="18" /><span>{{ __('taxonomies.link_target_unavailable') }}</span></p>
@elseif($linkDriver instanceof \App\Contracts\SearchableMenuLinkDriver)
    @php
        $field = $linkDriver->targetField();
        $id = $values[$field] ?? null;
        $option = $id ? $linkDriver->selected($id) : null;
        $warning = $option['warning'] ?? ($id && !$option ? __('taxonomies.link_target_unavailable') : '');
    @endphp
    <x-form.field variant="crud" :label="__('taxonomies.link_destination')" for="menu-link-target" :error="$field">
        <x-form.select :name="$field" id="menu-link-target" placeholder required
            :data-menu-targets="route('admin.taxonomies.driver-targets', [$type, $driver])">
            @if($option)<option value="{{ $option['id'] }}" data-state="{{ $option['state'] }}" data-warning="{{ $option['warning'] }}" selected>{{ $option['text'] }}</option>@endif
        </x-form.select>
    </x-form.field>
    <div class="crud-menu-link-note" data-menu-target-warning role="status" @if(!$warning) hidden @endif>
        <x-vuero.icon name="info" size="18" />
        <span data-menu-target-warning-text>{{ $warning }}</span>
    </div>
@elseif($linkDriver instanceof \App\MenuLinks\SitePageLinkDriver)
    @php
        $pages = $linkDriver->pages();
        $selected = $values['menu_link_site_page'] ?? null;
    @endphp
    <x-form.field variant="crud" :label="__('taxonomies.link_site_page')" for="menu-link-site-page" error="menu_link_site_page">
        <x-form.select name="menu_link_site_page" id="menu-link-site-page" placeholder required>
            @foreach($pages as $key => $page)
                <option value="{{ $key }}" @selected($selected === $key)>{{ __($page['label']) }}</option>
            @endforeach
        </x-form.select>
    </x-form.field>
    @if(is_string($selected) && !isset($pages[$selected]))
        <p class="crud-menu-link-note" role="status"><x-vuero.icon name="info" size="18" /><span>{{ __('taxonomies.link_target_unavailable') }}</span></p>
    @endif
@elseif($linkDriver instanceof \App\MenuLinks\ExternalUrlLinkDriver)
    <x-form.field variant="crud" :label="__('taxonomies.link_url')" for="menu-link-url" error="menu_link_url">
        <x-form.input id="menu-link-url" name="menu_link_url" type="url" :value="$values['menu_link_url'] ?? null"
            maxlength="2048" placeholder="https://" dir="ltr" required />
    </x-form.field>
@elseif($fields === [])
    <p class="crud-menu-link-note"><x-vuero.icon name="info" size="18" /><span>{{ __('taxonomies.link_no_fields') }}</span></p>
@else
    <fieldset class="crud-form-fields crud-taxonomy-main-fields">
        @foreach($fields as $customField)
            @php
                $name = $customField->params['name'];
                $rendered = $customField->toHtml($values[$name] ?? null, class: 'input', classParent: 'crud-field crud-menu-link-field', hasErrorTagForm: false, hasErrorTagJs: false);
            @endphp
            {!! is_array($rendered) ? ($rendered['body'] ?? '') : $rendered !!}
            <small class="crud-field-error" data-error-for="{{ $name }}"></small>
        @endforeach
    </fieldset>
@endif
