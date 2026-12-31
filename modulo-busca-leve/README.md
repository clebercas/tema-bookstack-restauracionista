# Busca Leve

Módulo do BookStack 26.12. O campo de busca pedia sugestões desde a primeira letra; cada letra solta percorria centenas de milhares de termos e prendia o MySQL por dezenas de segundos.

- **No navegador** (`views/busca-leve/script.blade.php`): só pede sugestões quando há uma palavra de 3 letras ou mais, e cancela o pedido anterior.
- **No servidor** (`functions.php`): em `/search/suggest`, ignora palavras soltas com menos de 3 letras.
- A busca completa (`/search`) não muda. Cancelar no navegador não interrompe a consulta que já começou no MySQL.

**Instalar:** copiar esta pasta para `themes/restauracionista/modules/busca-leve/`.
**Desfazer:** apagar essa pasta.
**Após atualizar o BookStack:** ver se `resources/js/components/global-search.js` mudou.
