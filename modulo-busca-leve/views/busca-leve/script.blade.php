@if($cspNonce ?? false)
<script nonce="{{ $cspNonce }}">
// Busca Leve: sugestões só a partir de uma palavra de 3 letras, e um pedido por vez.
document.addEventListener('DOMContentLoaded', () => {
    const campo = document.getElementById('header-search-box-input');
    const http = window.$http;
    if (!campo || !http || !http.request) return;

    let atual = null;
    const cancelar = () => { if (atual) atual.abort(); atual = null; };
    const basta = texto => texto.split(/\s+/).some(palavra => [...palavra].length >= 3);

    // Roda antes do código do BookStack.
    document.addEventListener('input', evento => {
        if (evento.target !== campo) return;
        cancelar();
        if (basta(campo.value)) return;
        evento.stopImmediatePropagation();
        campo.closest('form').classList.remove('search-active');
    }, true);

    const original = http.get.bind(http);
    http.get = (url, params = {}) => {
        if (url !== '/search/suggest') return original(url, params);
        cancelar();
        const nunca = new Promise(() => {});
        if (!basta(campo.value)) return nunca;
        const controle = atual = new AbortController();
        return http.request(url, {method: 'GET', params, signal: controle.signal})
            .then(resposta => (controle.signal.aborted ? nunca : resposta),
                erro => { if (controle.signal.aborted) return nunca; throw erro; });
    };
});
</script>
@endif
