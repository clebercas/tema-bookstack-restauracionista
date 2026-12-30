#!/bin/sh
# Instalador do tema da Biblioteca Restauracionista para BookStack.
# Sem opção de ação, só examina o servidor: não altera nada. Ver AGENTS.md.
main() {
set -u
REPO=clebercas/tema-bookstack-restauracionista
NOME="Biblioteca Restauracionista"
PADRAO=restauracionista
CHAVES="APP_THEME APP_DEFAULT_DARK_MODE APP_VIEWS_BOOKS APP_VIEWS_BOOKSHELVES APP_VIEWS_BOOKSHELF"
ACAO=verificar DIR= CONTAINER= VERSAO=latest ZIP= PADROES=0 CONFIGURAR=0 FORCAR=0 TMP=

uso() {
cat <<'U'
Uso: sh instalar.sh [ação] [opções]
Ações:
  --verificar      examina o servidor sem alterar nada (é o que acontece sem opções)
  --instalar       instala ou atualiza o tema
  --desfazer       volta ao estado anterior à última instalação
Opções:
  --dir PASTA      pasta do BookStack (se omitida, procura nos lugares usuais)
  --container NOME executa dentro do contêiner Docker do BookStack
  --versao vX.Y.Z  versão do tema (padrão: a mais recente)
  --zip ARQUIVO    usa um ZIP já presente no servidor, em vez de baixar
  --padroes        abre em modo claro e em grade para quem não escolheu outra coisa (.env)
  --configurar     página inicial = Estantes; cria o link do rodapé se não houver nenhum
  --forcar         aceita versão do BookStack mais nova que a testada
U
}
diz() { printf '%s\n' "$*"; }
falha() { diz "ERRO: $*" >&2; diz "RESULTADO=erro"; [ -n "$TMP" ] && rm -rf "$TMP"; exit 1; }

ARGS=
while [ $# -gt 0 ]; do
    case "$1" in
        --verificar|--instalar|--desfazer) ACAO=${1#--} ;;
        --padroes) PADROES=1 ;;
        --configurar) CONFIGURAR=1 ;;
        --forcar) FORCAR=1 ;;
        --dir|--container|--versao|--zip)
            [ $# -ge 2 ] || falha "falta o valor de $1"
            case "$2" in *[!A-Za-z0-9_./-]*) falha "valor com caractere não aceito em $1" ;; esac
            case "$1" in --dir) DIR=$2 ;; --container) CONTAINER=$2 ;; --versao) VERSAO=$2 ;; --zip) ZIP=$2 ;; esac
            [ "$1" = --container ] || ARGS="$ARGS $1 $2"
            shift 2; continue ;;
        -h|--help|--ajuda) uso; exit 0 ;;
        *) uso; falha "opção desconhecida: $1" ;;
    esac
    ARGS="$ARGS $1"; shift
done

# Docker: o mesmo roteiro roda dentro do contêiner.
if [ -n "$CONTAINER" ]; then
    [ -f "$0" ] || falha "com --container, baixe o instalar.sh e execute o arquivo"
    command -v docker >/dev/null || falha "docker não encontrado"
    # shellcheck disable=SC2086
    docker exec -i "$CONTAINER" sh -s -- $ARGS < "$0"
    exit $?
fi

# ---------- Onde está o BookStack ----------
eh_bookstack() { [ -f "$1/artisan" ] && [ -f "$1/version" ] && [ -d "$1/app/Theming" ]; }
if [ -n "$DIR" ]; then
    eh_bookstack "$DIR" || falha "não há um BookStack com suporte a temas em $DIR"
else
    for d in /app/www /var/www/bookstack /var/www/html/bookstack /var/www/html /var/www/BookStack /srv/bookstack /opt/bookstack "$PWD"; do
        eh_bookstack "$d" && { DIR=$d; break; }
    done
    [ -n "$DIR" ] || falha "BookStack não encontrado; informe --dir PASTA ou --container NOME"
fi
cd "$DIR" || falha "sem acesso a $DIR"
command -v php >/dev/null || falha "php não encontrado no terminal"
[ -d themes ] || falha "a pasta themes não existe em $DIR"
[ -r .env ] || falha "sem leitura do .env; execute com sudo"

# ---------- Usuário: nunca deixar arquivos do root para o servidor web ----------
DONO=$(stat -L -c %U themes); EU=$(id -un)
# O dono dos temas pode não ser o servidor web; o que grava em storage/ roda como o dono de lá.
WEB=$(stat -L -c %U storage/framework/views 2>/dev/null) || WEB=$DONO
como() { # usuário comando...
    quem=$1; shift
    if [ "$EU" = "$quem" ] || [ "$EU" != root ]; then "$@"
    elif command -v s6-setuidgid >/dev/null; then s6-setuidgid "$quem" "$@"
    elif command -v runuser >/dev/null; then runuser -u "$quem" -- "$@"
    elif command -v sudo >/dev/null; then sudo -E -u "$quem" "$@"
    else "$@"; fi
}
roda() { como "$DONO" "$@"; }
php_bs() { # código PHP com o BookStack carregado
    roda php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); '"$1" </dev/null 2>/dev/null
}

# ---------- Diagnóstico ----------
BS=$(tr -d 'v \r\n' < version)
TEMA=$(php_bs 'echo config("view.theme") ?: "";') || falha "o BookStack não carregou pelo terminal (banco de dados fora do ar?)"
achar_modulo() { # pasta do módulo já instalado no tema $1
    for j in "themes/$1"/modules/*/bookstack-module.json; do
        [ -f "$j" ] && grep -q "\"name\": *\"$NOME\"" "$j" && { dirname "$j"; return; }
    done
}
versao_de() { sed -n 's/.*"version": *"\([^"]*\)".*/\1/p' "$1/bookstack-module.json"; }
ALVO=${TEMA:-$PADRAO}
ATUAL=$(achar_modulo "$ALVO")

diz "BookStack:        $BS em $DIR"
diz "Tema ativo:       ${TEMA:-nenhum}"
diz "Módulo instalado: $([ -n "$ATUAL" ] && versao_de "$ATUAL" || echo não)"
diz "Usuário/dono:     $EU / $DONO"

COMPATIVEL=sim
case "$BS" in
    26.12|26.12.*) ;;
    *) MENOR=$(printf '%s\n26.12\n' "$BS" | sort -V | head -1)
       if [ "$MENOR" = "$BS" ]; then COMPATIVEL=nao; else COMPATIVEL=nao-testada; fi ;;
esac
diz "Compatível:       $COMPATIVEL"
PERMISSAO=sim
{ [ -w themes ] && [ -w .env ]; } || PERMISSAO=nao
diz "Pode escrever:    $PERMISSAO"
[ -z "$TEMA" ] || [ "$TEMA" = "$PADRAO" ] || diz "AVISO: já existe o tema \"$TEMA\"; o módulo entra nele, sem substituí-lo."

if [ "$ACAO" = verificar ]; then
    [ "$COMPATIVEL" = nao ] && falha "o tema exige BookStack 26.12 ou mais novo"
    [ "$PERMISSAO" = nao ] && falha "sem permissão de escrita; execute com sudo"
    diz "RESULTADO=pronto"; exit 0
fi
[ "$PERMISSAO" = sim ] || falha "sem permissão de escrita; execute com sudo"

# ---------- Apoio ----------
TMP=$(mktemp -d) || falha "sem pasta temporária"; chmod 755 "$TMP"
por_env() { # chave valor ("" apaga); mantém dono, permissão e atalho do arquivo
    grep -v "^$1=" .env > "$TMP/env"; [ -z "$2" ] || { [ -z "$(tail -c1 "$TMP/env")" ] || echo >> "$TMP/env"; echo "$1=$2" >> "$TMP/env"; }
    cat "$TMP/env" > .env; rm -f "$TMP/env"
}
limpar() {
    if [ -f bootstrap/cache/config.php ]; then roda php artisan config:cache </dev/null >/dev/null 2>&1; fi
    como "$WEB" php artisan view:clear </dev/null >/dev/null 2>&1
}
COPIAS=storage/backups
desfazer() {
    c=$(ls -d "$COPIAS"/tema-restauracionista-*[0-9] 2>/dev/null | sort | tail -1)
    [ -n "$c" ] || return 1
    t=$(cat "$c/tema"); m=$(achar_modulo "$t"); [ -n "$m" ] && rm -rf "$m"
    [ -d "$c/modulo" ] && roda cp -R "$c/modulo" "themes/$t/modules/biblioteca-restauracionista"
    for k in $CHAVES; do por_env "$k" "$(sed -n "s/^$k=//p" "$c/env" | tail -1)"; done
    [ -f "$c/ajustes.json" ] && ARQ="$c/ajustes.json" && export ARQ && php_bs '
        foreach (json_decode(file_get_contents(getenv("ARQ")), true) as $k => $v) { $v === null ? setting()->remove($k) : setting()->put($k, $v); }'
    limpar; mv "$c" "$c-desfeita"
}

if [ "$ACAO" = desfazer ]; then
    desfazer || falha "não há instalação anterior para desfazer"
    diz "Estado anterior restaurado."; diz "RESULTADO=desfeito"; rm -rf "$TMP"; exit 0
fi

# ---------- Instalação ----------
[ "$COMPATIVEL" != nao ] || falha "o tema exige BookStack 26.12 ou mais novo"
[ "$COMPATIVEL" = sim ] || [ "$FORCAR" = 1 ] || falha "BookStack $BS ainda não foi testado com o tema; teste em uma cópia ou use --forcar"

if [ -n "$ZIP" ]; then [ -f "$ZIP" ] || falha "ZIP não encontrado: $ZIP"; cp "$ZIP" "$TMP/tema.zip"
else
    if [ "$VERSAO" = latest ]; then U="https://github.com/$REPO/releases/latest/download"
    else U="https://github.com/$REPO/releases/download/$VERSAO"; fi
    for a in restauracionista.zip SHA256SUMS; do
        if command -v curl >/dev/null; then curl -fsSL -m 60 "$U/$a" -o "$TMP/$a" </dev/null
        else wget -qT 60 "$U/$a" -O "$TMP/$a" </dev/null; fi || falha "não foi possível baixar $U/$a"
    done
    (cd "$TMP" && grep ' restauracionista.zip$' SHA256SUMS | sha256sum -c - >/dev/null 2>&1) || falha "o ZIP baixado não confere com o SHA256SUMS"
    mv "$TMP/restauracionista.zip" "$TMP/tema.zip"
fi
chmod 644 "$TMP/tema.zip"

COPIA="$COPIAS/tema-restauracionista-$(date +%Y%m%d%H%M%S)"
roda mkdir -p "$COPIA" || falha "não foi possível criar $COPIA"; chmod 700 "$COPIA"
echo "$ALVO" > "$COPIA/tema"; : > "$COPIA/env"
for k in $CHAVES; do grep "^$k=" .env >> "$COPIA/env"; done
if [ -n "$ATUAL" ]; then cp -R "$ATUAL" "$COPIA/modulo" && rm -rf "$ATUAL"; fi
diz "Cópia de segurança: $DIR/$COPIA"
voltar() { desfazer; falha "$1; o estado anterior foi restaurado"; }

roda mkdir -p "themes/$ALVO/modules" || voltar "não foi possível criar a pasta do tema"
[ -n "$TEMA" ] || por_env APP_THEME "$PADRAO"
if [ "$PADROES" = 1 ]; then
    por_env APP_DEFAULT_DARK_MODE false
    for k in APP_VIEWS_BOOKS APP_VIEWS_BOOKSHELVES APP_VIEWS_BOOKSHELF; do por_env "$k" grid; done
fi
limpar
[ "$(php_bs 'echo config("view.theme");')" = "$ALVO" ] ||
    voltar "o APP_THEME do .env não valeu; no Docker, defina APP_THEME=$PADRAO no ambiente do contêiner"

printf 'yes\nyes\n' > "$TMP/sim"
roda php artisan bookstack:install-module "$TMP/tema.zip" < "$TMP/sim" > "$TMP/saida" 2>&1
NOVO=$(achar_modulo "$ALVO")
[ -n "$NOVO" ] || { tail -5 "$TMP/saida"; voltar "o BookStack não aceitou o módulo"; }
chmod -R a+rX "$NOVO"

if [ "$CONFIGURAR" = 1 ]; then
    ARQ="$COPIA/ajustes.json"; export ARQ; roda touch "$ARQ"
    php_bs '$q = fn ($k) => Illuminate\Support\Facades\DB::table("settings")->where("setting_key", $k)->exists() ? setting($k) : null;
        $antes = ["app-homepage-type" => $q("app-homepage-type")];
        if (empty(setting("app-footer-links", []))) $antes["app-footer-links"] = $q("app-footer-links");
        file_put_contents(getenv("ARQ"), json_encode($antes));
        setting()->put("app-homepage-type", "bookshelves");
        if (array_key_exists("app-footer-links", $antes)) setting()->put("app-footer-links", [["label" => "Ação Restauracionista", "url" => "https://acaorestauracionista.com.br/"]]);' ||
        voltar "não foi possível gravar os ajustes"
fi
limpar

# ---------- Prova: a página de entrada abre e traz o tema ----------
PROVA=$(como "$WEB" php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php";
    $r = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle(BookStack\Http\Request::create("/login"));
    echo $r->getStatusCode(), str_contains($r->getContent(), "/restauracionista/tema.css") ? " tema" : " sem-tema";' </dev/null 2>/dev/null)
[ "$PROVA" = "200 tema" ] || voltar "a página de entrada não abriu com o tema (${PROVA:-sem resposta})"
rm -rf "$TMP"
diz "Módulo instalado: $(versao_de "$NOVO") em $DIR/$NOVO"
diz "Endereço para conferir: $(php_bs 'echo config("app.url");')"
diz "Para voltar atrás: a mesma chamada, com --desfazer"
diz "RESULTADO=instalado"
}
main "$@"
