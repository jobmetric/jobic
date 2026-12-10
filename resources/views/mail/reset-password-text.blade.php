{{ __('auth.reset_mail_subject') }}

{{ __('auth.reset_mail_line1', ['site' => $siteName]) }}

{{ __('auth.reset_mail_action') }}
{!! $url !!}

{{ __('auth.reset_mail_line2', ['count' => (new \NumberFormatter($locale, \NumberFormatter::DECIMAL))->format($minutes)]) }}

{{ __('auth.reset_mail_line3') }}
