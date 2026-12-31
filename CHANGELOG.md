# Histórico de versões

## Busca Leve 1.0.0 (separado do tema)
- `modulo-busca-leve/`: as sugestões do campo de busca só consideram palavras de 3 letras ou mais, e cada nova digitação cancela o pedido anterior. Letras soltas prendiam o MySQL por dezenas de segundos. A busca completa não muda.

## Portal 1.12.0 (separado do tema)
- Faixa "Artigos mais lidos" na página inicial, entre os artigos e os vídeos: os 4 artigos do Blog mais lidos pelo público, por idioma. Em espanhol, aparece quando houver leituras suficientes.
- `servidor/contagem/`, novo: conta as leituras uma vez por dia nos registros do Apache, sem robôs e sem guardar endereços IP. `api/artigos_lidos.php`, novo, entrega a lista.

## Portal 1.11.0 (separado do tema)
- Faixa "Mais lidos na Biblioteca" na página inicial, abaixo dos últimos vídeos, nos dois idiomas: os 4 livros mais lidos pelo público, com capa, título e resumo.
- `api/livros_lidos.php`, novo: lê a lista "Livros populares" da Biblioteca (módulo `modulo-livros-populares/`) e guarda cópia por 1 hora em `api/cache/`.

## Livros Populares 1.2.0 (separado do tema)
- Página de erro 404: as listas de páginas, livros e capítulos populares também seguem o público. A janela de escolher links, no editor, continua com a contagem de quem tem login.

## Livros Populares 1.1.0 (separado do tema)
- "Estantes populares", na página Estantes, também segue o público: contam as visitas à página de cada estante, com os mesmos critérios.

## Livros Populares 1.0.0 (separado do tema)
- `modulo-livros-populares/`: a lista "Livros populares" passa a seguir a leitura do público, contada uma vez por dia nos registros do Apache, sem robôs. A contagem do BookStack só inclui quem tem login.

## Portal 1.10.0 (separado do tema)
- Cartão "Ano Cristão" abaixo da Bíblia, nos dois idiomas: a capa do mês, o dia e o título do texto de hoje, com link para ele na Biblioteca.
- Se o texto do dia faltar, o cartão traz o Salmo 117, 24 e leva às leituras do mês ou à estante.
- `api/ano_cristao.php`, novo: lê a página pública do livro do mês e guarda cópia por 1 hora em `api/cache/`.

## Portal 1.9.1 (separado do tema)
- "Últimos vídeos" no celular: os quatro à vista, um grande e três em lista, no lugar da faixa de deslizar, que escondia os demais.

## Portal 1.9.0 (separado do tema)
- Faixa "Últimos vídeos" na página inicial, antes do rodapé, nos dois idiomas: os 4 vídeos mais recentes do canal, sem os Shorts; o clique abre o YouTube em nova aba.
- `api/blog_videos.php`, novo: lê a lista pública do canal (RSS, sem chave) e guarda cópia por 1 hora em `api/cache/`, que precisa ser gravável pelo servidor web. Se o YouTube falhar, vale a última cópia.

## Portal 1.8.1 (separado do tema)
- Sai a linha "Tradução em espanhol" abaixo do título: o cartão no fim do artigo e o seletor de idioma no cabeçalho levam à outra versão.

## Portal 1.8.0 (separado do tema)
- Artigos com as duas versões terminam com um cartão para a outra: capa, "Também em espanhol" (ou "También en portugués"), título e descrição no idioma dela. A linha abaixo do título continua.
- `api/blog_post.php`: `traducao` traz também `subtitle` e `image_url`.

## Editor do Blog 1.2.1 (separado do tema)
- Filtros da lista em duas caixas de escolha, "Idioma" e "Mostrar", com "Todos" por padrão; todos combinam entre si. A de idiomas segue `EditorBlog::IDIOMAS`.
- Total de artigos e "Limpar filtros" acima da lista.

## Editor do Blog 1.2.0 (separado do tema)
- A lista de artigos mostra o idioma de cada um e, nos que têm par, "Também em espanhol" ou "Também em português", com link para a outra versão.
- Filtro "Sem tradução", que combina com o idioma e com a procura e diz quantos artigos existem só em um idioma.

## Portal 1.7.1 (separado do tema)
- Notas de artigos escritos no editor da Biblioteca: o clique acha a nota também quando ela começa com acento ou com um endereço.

## Portal 1.7.0 (separado do tema)
- Blog em dois idiomas: português em `/` e espanhol em `/es/`, cada um com os próprios artigos, temas, arquivo, busca e feed (`/es/rss.xml`; o `/rss.xml` fica só com os artigos em português).
- "Português / Español" no cabeçalho, no lugar de "Artigos", que repetia a página inicial; no celular, faixa logo abaixo dele. Leva à tradução do artigo, ao mesmo tema, ano ou busca.
- Artigos que existem nos dois idiomas indicam um ao outro (20 pares), também para os buscadores (`hreflang`).
- Convite discreto na página inicial a quem tem o navegador em espanhol.
- Banco: `portal/banco/idiomas.php` (`post.idioma`, `post.traducao_id`, `tema.descricao_es`). A categoria "Espanhol" fica sem uso.

## Editor do Blog 1.1.0 (separado do tema)
- Campos "Idioma" e "Tradução de"; a lista de artigos filtra por idioma. Exige `portal/banco/idiomas.php`.

## 1.3.5
- "Catolicismo Tradicional" abaixo do nome, no cabeçalho e no rodapé. Em celulares estreitos o nome fica numa linha só.

## Portal 1.6.3 (separado do tema)
- "Catolicismo Tradicional" abaixo do nome, no cabeçalho e no rodapé.

## Portal 1.6.2 (separado do tema)
- Imagem de prévia da página inicial no WhatsApp e nas redes: medalhão, "Ação Restauracionista" e "Catolicismo Tradicional". Os artigos seguem com a própria capa.

## Portal 1.6.1 (separado do tema)
- Títulos dentro do artigo voltam a sair em vermelho quando têm alinhamento ou outro estilo gravado. Saiu a regra que ignorava cor, fundo e fonte gravados no texto, e que apagava também a cor do título: agora isso se corrige no editor da Biblioteca.

## 1.3.4
- Janelas (imagens, links, código, confirmação) e número da página nas listas: no modo escuro, o alto usa o azul do cabeçalho em vez do azul claro; botão de enviar imagem com borda dourada; fundo nos tons do tema.

## Editor do Blog 1.0.3 (separado do tema)
- Os modelos aparecem só para quem pode criar artigos no livro "Blog". Ao mudar as permissões desse livro, as dos modelos acompanham.

## Editor do Blog 1.0.2 (separado do tema)
- Os modelos ficam num livro próprio, "Modelos do Blog", e não aparecem mais entre os artigos. Continuam no editor. Ao atualizar, rodar `editor-blog:preparar` de novo.

## Editor do Blog 1.0.1 (separado do tema)
- Depois de publicar, atualizar, agendar, guardar ou tirar do Blog, volta à lista de artigos.

## Editor do Blog 1.0.0 (separado do tema)
- `modulo-editor-do-blog/`: os artigos do Blog passam a ser escritos na Biblioteca, em Markdown ou no editor visual, com imagens arrastadas, páginas-modelo, agendamento e importação dos artigos existentes. O formulário em Adianti fica como reserva.

## Portal 1.6.0 (separado do tema)
- `portal/servidor/` e `portal/banco/`: a parte do servidor passa a ser versionada (APIs, `post.php`, `sitemap.php`, `.htaccess` e mudanças no banco).
- Artigos publicados, agendados ou ocultos; o público só recebe o que está na visão `post_visivel`.
- Listas e artigo anterior/seguinte pela data, não mais pelo número.
- Feed novo, sempre atual, em `/rss.xml`.
- Os totais dos temas agora são iguais aos das listas.
- Banco: 39 imagens embutidas no texto de 17 artigos viraram arquivos; 1.039 linhas repetidas saíram do feed antigo.

## 1.3.3
- Instalador: a conferência final e a limpeza das telas rodam com o usuário do servidor web, dono de `storage/`. Antes, se a pasta `themes` fosse do root, sobravam arquivos do root em `storage/framework` e o site podia dar erro 500 logo depois de instalar.

## 1.3.2
- Tela Entrar: a cruz em medalhão, sobre a borda da folha.

## 1.3.1
- Cabeçalho e rodapé: a cruz da Ação Restauracionista em medalhão, passando da borda, como no Portal. O desenho vai embutido no CSS e substitui, no cabeçalho, o logotipo das configurações.
- No computador, a coluna da esquerda começa um pouco mais abaixo, para o medalhão não cobrir o título.

## Portal 1.5.0 (separado do tema)
- Artigos, só na exibição: imagens e vídeos no centro; letra ornada também quando o texto abre com negrito, itálico, link ou imagem; `<br><br>` vira parágrafo; em artigo sem títulos, linhas curtas em negrito viram subtítulos; imagem que não abre fica escondida.

## Portal 1.4.2 (separado do tema)
- Cabeçalho: a cruz em medalhão, passando da borda, como no rodapé.

## Portal 1.4.1 (separado do tema)
- Rodapé: a cruz da Ação Restauracionista em medalhão (`img/medalhao.svg`), sobre a borda.

## Portal 1.4.0 (separado do tema)
- Página própria para artigo ou endereço não encontrado (`nao-encontrada.html`), com a cruz, busca e atalhos.

## Portal 1.3.0 (separado do tema)
- Cartões com imagem, título, descrição e data, como na Biblioteca; o tema aparece só dentro do artigo.

## Portal 1.2.0 (separado do tema)
- Galeria de imagens nos artigos (`<div class="galeria">`; o modelo está no `portal.css`): miniaturas em mosaico e imagem ampliada sobre a página, com setas, teclado e toque.

## Portal 1.1.0 (separado do tema)
- Cartões no tamanho dos da Biblioteca: três por linha no computador, título em até 3 linhas e tema em uma só.
- Listas de 12 em 12 artigos; a página inicial traz o destaque e mais 12.

## Portal 1.0.2 (separado do tema)
- Menu do celular: link para a estante da Bíblia do Padre Figueiredo, logo abaixo da busca.

## Portal 1.0.1 (separado do tema)
- O cartão lateral da Biblioteca, que já está no menu, deu lugar ao da Bíblia do Padre Figueiredo, com link para a estante.

## Portal 1.0.0 (separado do tema)
- `portal/`: página inicial do Portal (blog) com a aparência da Biblioteca, busca com sugestões e guia para agentes de IA.

## Módulo de prévia de links 1.1.0 (separado do tema)
- `modulo-previa-social/`: imagem e descrição na página inicial; capa do livro nas páginas e nos capítulos.

## 1.3.0
- `instalar.sh`: examina, instala, atualiza e desfaz, com cópia de segurança e restauração automática.
- `AGENTS.md`: guia para um agente de IA fazer a instalação.
- As Releases trazem `SHA256SUMS` para conferir o pacote.

## 1.2.1
- Licença MIT, incluída também no pacote.

## 1.2.0
- Letra ornada só no começo do texto; páginas avulsas (ficha, notas, índice...) ficam sem ela.
- Marcador de página `Capitular` = `sim` ou `não` para exceções, invisível aos leitores.

## 1.1.0
- Capitulares em Goudy Initialen, com o alfabeto completo e acento acima do quadro.

## 1.0.0
- Primeira versão: telas do BookStack 26.12 em modo claro e escuro, no computador e no celular.
