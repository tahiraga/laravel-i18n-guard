{{-- All of these resolve against the fixture locale. --}}
<h1>{{ __('messages.hello') }}</h1>
<p>@lang('messages.bye')</p>
<small>{{ trans('messages.nested.deep') }}</small>
