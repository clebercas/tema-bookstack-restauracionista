# Guia para agentes de IA: Portal da Ação Restauracionista

Página inicial de https://acaorestauracionista.com.br, que é o blog, com a aparência da Biblioteca. HTML, CSS e
JavaScript puros: sem etapa de build, sem Bootstrap, jQuery nem fontes externas. Responda à pessoa em português.

## Regras
- É um site no ar. **Mostre o passo 1 e peça autorização antes do passo 2.**
- O Portal não está em Git no servidor: sem a cópia de segurança do passo 2 não há como voltar.
- `api/`, `post.php`, `sitemap.php`, `rss.php`, `.htaccess` e o banco têm fonte em `servidor/` e `banco/`. Só os altere se a tarefa pedir, com autorização e cópia de segurança; mude aqui e no servidor juntos.
- Consulta pública lê a visão `post_visivel`, **nunca** a tabela `post`: ela tem artigos ocultos e agendados.
- `api/db_connect_blog.php` tem senha: só existe no servidor. Aqui fica o `.exemplo.php`.
- **Dois idiomas.** Português em `/`, espanhol em `/es/`; o `lang` do `<html>` decide, e o servidor o põe. Texto novo no `portal.js` vai em `dizer('português', 'español')`;
  texto novo ou alterado no `index.html` precisa do trecho correspondente em `servidor/es.json`, que troca trechos exatos.
- Não altere as páginas antigas (`biblia.html`, `summa.html` etc.).
- Não apague `blog.css`, `blog.js` nem `style.css`: servem para desfazer, e o `style.css` é usado pelas páginas antigas.
- Não copie `testar.py` nem este arquivo para o servidor.

## O que há aqui
| Arquivo | Para quê |
|---|---|
| `index.html` | A página. Serve o início, as listas, a busca e, por meio do `post.php`, todos os artigos |
| `nao-encontrada.html` | Página de erro 404, completa em si mesma. O `.htaccess` a usa nos endereços inexistentes (`ErrorDocument 404 /nao-encontrada.html`) e o `post.php`, nos artigos inexistentes |
| `privacidade.html`, `privacidad.html` | Página de Privacidade, em `/privacidade` e `/es/privacidad`. Se o site passar a guardar outro dado ou a usar outro serviço externo, atualize as duas |
| `templates/bible-static/portal/portal.css` | Aparência; as cores estão no começo |
| `templates/bible-static/portal/portal.js` | Rotas, listas, artigo, busca, modo claro e escuro |
| `templates/bible-static/portal/fontes.css`, `fontes/`, `img/` | EB Garamond, capitulares Goudy e imagens |
| `previa-whatsapp/imagem.html` | Fonte da imagem de prévia do site (`img/previa.jpg`): fotografar em 1200 × 630. Não vai para o servidor |
| `servidor/` | Parte em PHP: APIs do Blog, `post.php`, `es.php` e `es.json` (o Blog em espanhol), `sitemap.php`, `rss.php` e `htaccess.txt` (o `.htaccess` da raiz) |
| `banco/` | `migrar.php` e, depois dele, `idiomas.php` (ensaiam, gravam e desfazem) e `permissoes.sql` |
| `testar.py` | Servidor de teste, só para o computador |

Vão para o servidor **o `index.html`, o `nao-encontrada.html`, as duas páginas de Privacidade e a pasta `templates/bible-static/portal/`**, nos mesmos caminhos. A pasta é nova e não substitui nada.

## 1. Examinar (não altera nada)
No servidor, ache a pasta do site: a que tem `index.html`, `post.php` e `api/`.
```
SITE=/caminho/do/site
ls -ld "$SITE"/index.html "$SITE"/post.php "$SITE"/api "$SITE"/templates/bible-static
grep -c 'home-meta' "$SITE/index.html"              # deve dar 2
ls -d "$SITE"/templates/bible-static/portal         # se já existir, é uma atualização
grep -nE 'index\.html|preg_replace|str_replace' "$SITE/post.php"
```
O `post.php` lê o `index.html`, troca o título e a descrição e retira o bloco `home-meta`. O novo `index.html` manteve essas linhas
iguais. Se o `post.php` procurar mais alguma coisa que não esteja no novo arquivo, pare e avise a pessoa.

## 2. Instalar (com autorização)
Dentro da pasta `portal/` deste repositório, já no servidor. Use `sudo` se a pasta do site exigir.
```
COPIA="$HOME/copia-portal-$(date +%Y%m%d-%H%M%S)"; mkdir "$COPIA"
cp -p "$SITE/index.html" "$COPIA/"
[ ! -d "$SITE/templates/bible-static/portal" ] || cp -rp "$SITE/templates/bible-static/portal" "$COPIA/portal"
cp -r templates/bible-static/portal "$SITE/templates/bible-static/"
chown -R --reference="$SITE/index.html" "$SITE/templates/bible-static/portal"
chmod -R u=rwX,go=rX "$SITE/templates/bible-static/portal"
cp nao-encontrada.html "$SITE/"
cat index.html > "$SITE/index.html"                 # por último; mantém dono e permissões
echo "Cópia de segurança em $COPIA"
```
Anote o caminho da cópia e diga-o à pessoa.

## 3. Conferir
```
U=https://acaorestauracionista.com.br
for c in / /templates/bible-static/portal/portal.js /templates/bible-static/portal/portal.css \
  /templates/bible-static/portal/fontes/garamond.woff2 '/api/blog_posts.php?limit=1' '/post.php?id=416'; do
  curl -s -o /dev/null -w "%{http_code} %{content_type}  $c\n" "$U$c"; done      # todos 200; o .js, como javascript
curl -s "$U/post.php?id=416" | grep -E '<title>|og:title|og:image"|home-meta'     # dados do artigo, sem "home-meta"
curl -s "$U/post.php?id=416" | grep -c 'portal/portal.js'                         # deve dar 1
```
Se puder ver páginas, confira no celular (390 px) e no computador, em claro e escuro: início, artigo, tema, busca, menu e
Ctrl+clique num cartão. Peça à pessoa que confira no celular dela. Se algo falhar, desfaça primeiro e investigue depois.

## 4. Desfazer
```
cat "$COPIA/index.html" > "$SITE/index.html"
[ ! -d "$COPIA/portal" ] || cp -r "$COPIA/portal" "$SITE/templates/bible-static/"
```
Na primeira instalação basta a primeira linha: a pasta `portal/` pode ficar, porque nada mais a usa.

## Alterar o Portal
1. Edite os arquivos e teste com `python3 portal/testar.py` (http://localhost:8090). Usa os artigos do site, só para leitura.
   `--rede` permite abrir no celular, na mesma rede Wi-Fi.
2. Ao mudar `portal.css`, `portal.js` ou `fontes.css`, aumente o `?v=` correspondente no `index.html` e no `nao-encontrada.html`; sem isso o visitante vê a versão antiga.
3. Confira de 320 a 1440 px. **A maior parte do público usa celular.**

### O que não pode mudar
- **Links verdadeiros.** Cada cartão é `<a href="/post.php?id=N">`. Ctrl+clique, Cmd+clique e botão do meio têm de abrir nova aba.
  Não troque por `onclick` nem cancele cliques com tecla auxiliar.
- **Modo escuro é o padrão.** A escolha do visitante fica em `localStorage.blog_theme` e só é gravada quando ele clica no ícone.
- **O bloco entre `<!-- home-meta` e `/home-meta -->`**, o `<title>` e a `description` do `index.html`: o `post.php` depende deles.
- **Endereços antigos:** `/#post?id=N`, `/#tema?id=N`, `/#ano?ano=N`, `/#categoria?id=N`, `/#busca?q=…` e `/#get_all`. Os de listas existem também depois de `/es/`.
- **Trocar de idioma carrega outra página**: os links de idioma e de tradução não levam `data-interno`.
- `/api` e `/templates` são caminhos absolutos: o Portal supõe estar na raiz do domínio.

Os artigos são escritos na Biblioteca: ver [modulo-editor-do-blog](../modulo-editor-do-blog/README.md).

### API usada (somente leitura)
| Endereço | Devolve |
|---|---|
| `/api/blog_meta.php?idioma=pt` ou `es` | temas (já no idioma), anos e categorias, com totais, e os totais do outro idioma |
| `/api/blog_posts.php?limit=&offset=` com `idioma`, `tema`, `ano`, `categoria` ou `busca` | artigos e `total`; no máximo 50 por vez |
| `/api/blog_videos.php` | os 4 vídeos mais recentes do canal, sem os Shorts, para a faixa da página inicial. Cópia de 1 hora em `api/cache/`, que só existe no servidor e pertence ao `www-data`; para atualizar já, apague `api/cache/videos.json` |
| `/api/livros_lidos.php` | os 4 livros mais lidos, para a faixa da página inicial. Depende, na Biblioteca, da lista "Livros populares" da página `/books` ([modulo-livros-populares](../modulo-livros-populares/README.md)). Cópia de 1 hora na mesma pasta. Os links da faixa levam `noreferrer`, para que os cliques do Portal não contem sozinhos como leitura: não retirar |
| `/api/artigos_lidos.php?idioma=pt` ou `es` | os 4 artigos mais lidos, para a primeira faixa da página inicial. Lê `/var/lib/artigos-lidos/lista.json`; ver "Artigos mais lidos" |
| `/api/ano_cristao.php` | o texto de hoje do Ano Cristão (horário de Brasília). Depende, na Biblioteca, dos endereços dos 12 livros (`/books/janeiro`…) e dos títulos "Dia N — …". Sem o texto, vêm só `dia` e `mes` (e `livro`, se o mês foi lido), e o cartão mostra uma mensagem. Mesma pasta de cópias; 29/02 repete o dia 28 enquanto não houver "Dia 29" |
| `/api/blog_post.php?id=N` | o artigo, com `idioma`, `traducao`, `prev` e `next` (do mesmo idioma); 404 se não existir |

Sem `idioma`, `blog_meta.php` e `blog_posts.php` respondem com todos os artigos, como antes.

A `busca` procura a frase exata no texto inteiro e ordena por data. Por isso o `portal.js` guarda uma lista de títulos (por 1 hora, na
aba): dela saem as sugestões e o grupo «No título».

### Artigos mais lidos
`servidor/contagem/contar_artigos.py` lê os registros do Apache uma vez por dia (3h40) e grava a lista: só números de artigos e totais, nunca endereços IP.
- **Leitura:** mesmo endereço e navegador, mesmo artigo, mesmo dia, nos últimos 75 dias, pelo pedido a `blog_post.php`. Ficam de fora robôs, Linux de mesa,
  quem não carregou CSS nem JavaScript, quem edita a Biblioteca e quem passa de 30 artigos por dia. É uma estimativa, para menos.
- **Cliques na própria faixa** vão com `&de=lidos` e não contam: não retirar, senão os mesmos artigos não sairiam mais dela.
- `FORA`: artigos que não entram na faixa, por escolha editorial. Cada idioma só tem faixa com 4 artigos de 3 leituras ou mais (`MINIMO`, `LEITURAS`).
- Instalar, como root: `install -d -m 755 /usr/local/lib/artigos-lidos /var/lib/artigos-lidos`; `install -m 755 servidor/contagem/contar_artigos.py /usr/local/lib/artigos-lidos/`;
  rodar uma vez; `install -m 644 servidor/contagem/artigos-lidos.cron /etc/cron.d/artigos-lidos`. Conferir em `/var/lib/artigos-lidos/ultima-execucao.log`.

### Vídeos do YouTube dentro dos artigos
O `portal.js` (`semPlayer`) troca o player pela capa, com link para o YouTube; o texto no banco não muda. Vídeo novo: guardar a capa em `img/videos/ID.jpg` (sem ela, fica o fundo azul com o botão).
Vídeo apagado do YouTube: pôr o ID em `SAIRAM`.

### Problemas conhecidos
- Em alguns artigos (278 e 306, por exemplo) as notas não têm destino no texto, e o clique nelas não faz nada.
