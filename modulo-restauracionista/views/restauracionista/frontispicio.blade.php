@if(request()->path() === '/' && user()->hasAppAccess())
    <div class="r9a-frontispicio print-hidden">
        @include('restauracionista.cruz')
        <p class="r9a-lema" lang="la"><span>I</span>nstaurare omnia in <span>C</span>hristo</p>
        <p class="r9a-lema-fonte">Epístola aos Efésios, 1, 10</p>
    </div>
@endif
