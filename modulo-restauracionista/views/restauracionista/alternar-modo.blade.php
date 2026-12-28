{{-- Quem está conectado já tem esta opção no menu do usuário. --}}
@if(user()->isGuest())
    <form action="{{ url('/preferences/toggle-dark-mode') }}" method="post" class="r9a-modo">
        {{ csrf_field() }}
        {{ method_field('patch') }}
        <input type="hidden" name="_return" value="{{ request()->fullUrl() }}">
        @php $r9aEscuro = setting()->getForCurrentUser('dark-mode-enabled'); @endphp
        <button title="{{ $r9aEscuro ? trans('common.light_mode') : trans('common.dark_mode') }}">
            @icon($r9aEscuro ? 'light-mode' : 'dark-mode')<span>{{ $r9aEscuro ? trans('common.light_mode') : trans('common.dark_mode') }}</span>
        </button>
    </form>
@endif
