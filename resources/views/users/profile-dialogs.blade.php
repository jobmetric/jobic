@if($handoff && $handoff['count'])
    <dialog class="crud-dialog user-handoff-picker" data-handoff-picker aria-labelledby="handoff-picker-title">
        <header><span class="crud-dialog-symbol"><x-vuero.icon name="file-text" size="22" /></span><h2 id="handoff-picker-title">{{ __('users.handoff_browse') }}</h2><button type="button" class="crud-icon-button" data-picker-close aria-label="{{ __('users.dismiss') }}"><x-vuero.icon name="x" /></button></header>
        <div class="user-handoff-picker__filters">
            <label class="crud-search">
                <x-vuero.icon name="search" size="18" />
                <span class="sr-only">{{ __('users.handoff_search') }}</span>
                <x-form.input type="search" name="handoff-search" maxlength="100" :placeholder="__('users.handoff_search')" data-handoff-search />
            </label>
            <x-form.select name="handoff-type" data-handoff-filter :aria-label="__('users.handoff_type')">
                <option value="">{{ __('users.handoff_all_types') }}</option>
                @foreach($handoff['types'] as $type)<option value="{{ $type['key'] }}">{{ $type['label'] }}</option>@endforeach
            </x-form.select>
        </div>
        <div class="crud-dialog-body">
            <div class="user-handoff-picker__results" data-handoff-results>
                @include('common.crud.loading', ['label' => __('users.loading')])
                <div data-handoff-items></div>
                <p data-picker-empty hidden>{{ __('users.handoff_no_results') }}</p>
                <button type="button" class="vuero-button" data-picker-retry hidden>{{ __('users.retry') }}</button>
            </div>
        </div>
        <footer>
            <nav class="crud-table-footer user-handoff-picker__pagination" aria-label="{{ __('users.handoff_browse') }}">
                <button type="button" class="vuero-button" data-picker-page="-1" disabled>{{ __('users.previous') }}</button>
                <span data-picker-page-label></span>
                <button type="button" class="vuero-button" data-picker-page="1" disabled>{{ __('users.next') }}</button>
            </nav>
            <div class="user-handoff-picker__action">
                <span data-handoff-count role="status"></span>
                <button type="button" class="vuero-button is-primary" data-picker-review disabled>{{ __('users.handoff_review') }}</button>
            </div>
        </footer>
    </dialog>
    <dialog class="crud-dialog user-handoff-review" data-profile-action-dialog="handoff" aria-labelledby="handoff-dialog-title">
        <header>
            <span class="crud-dialog-symbol"><x-vuero.icon name="check" size="22" /></span>
            <div class="user-handoff-review__heading">
                <h2 id="handoff-dialog-title">{{ __('users.handoff_review') }}</h2>
            </div>
            <button type="button" class="crud-icon-button" data-profile-close aria-label="{{ __('users.dismiss') }}"><x-vuero.icon name="x" /></button>
        </header>
        <form>
            <div class="user-handoff-review__recipient">
                <span class="crud-dialog-symbol"><x-vuero.icon name="user" size="20" /></span>
                    <x-form.field variant="crud" :label="__('users.handoff_recipient')" for="handoff-user" error="recipient">
                        <x-form.select name="recipient" id="handoff-user" required>
                            <option value="">{{ __('admin.options.select') }}</option>
                            @foreach($handoffRecipients as $recipient)<option value="{{ $recipient->id }}">{{ $recipient->name }}</option>@endforeach
                        </x-form.select>
                    </x-form.field>
            </div>
            <div class="crud-dialog-body">
                <div class="user-handoff-review__summary"><strong data-handoff-confirm></strong></div>
                <div class="user-handoff-review__items" data-handoff-review></div>
            </div>
            <footer>
                <button type="button" class="vuero-button" data-handoff-back>{{ __('users.handoff_back') }}</button>
                <button type="submit" class="vuero-button is-primary">{{ __('users.handoff_action') }}</button>
            </footer>
        </form>
    </dialog>
@endif
@if($canRecover && !auth()->user()->is($record) && ($record->two_factor_enabled_at || $record->two_factor_pending_at))
    <dialog class="crud-dialog" data-profile-action-dialog="two-factor" aria-labelledby="two-factor-recovery-title">
        <header><span class="crud-dialog-symbol"><x-vuero.icon name="shield" size="22" /></span><h2 id="two-factor-recovery-title">{{ __('users.recovery_factor') }}</h2><button type="button" class="crud-icon-button" data-profile-close aria-label="{{ __('users.dismiss') }}"><x-vuero.icon name="x" /></button></header>
        <form>
            <div class="crud-dialog-body">
                <p>{{ __('users.recovery_factor_warning') }}</p>
                <input type="hidden" name="operation" value="reset_two_factor">
                <x-form.field variant="crud" :label="__('users.recovery_admin_password')" for="recovery-admin-password" error="current_password">
                    <div class="cms-settings-control"><x-form.password id="recovery-admin-password" name="current_password" required autocomplete="current-password" maxlength="255" /></div>
                </x-form.field>
            </div>
            <footer><button type="button" class="vuero-button" data-profile-close>{{ __('users.cancel') }}</button><button type="submit" class="vuero-button is-primary">{{ __('users.recovery_factor') }}</button></footer>
        </form>
    </dialog>
@endif
