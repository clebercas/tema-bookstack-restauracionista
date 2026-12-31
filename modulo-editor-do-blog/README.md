# Editor do Blog

Módulo do BookStack 26.12 para escrever os artigos do [Blog da Ação Restauracionista](https://acaorestauracionista.com.br)
na Biblioteca e publicá-los no Portal. Substitui o formulário em Adianti, que fica como reserva.

## Usar
1. Na Biblioteca, menu **Blog**: **Escrever artigo**, ou **Trazer para o editor** num artigo existente.
2. Escrever em Markdown ou no editor visual; a troca fica no menu ao lado de "Editando Página". Imagens: arrastar para o texto.
   As páginas-modelo (Artigo, Tradução, Documento pontifício) ficam na barra lateral, em "Modelos"; para alterá-las, abrir o livro "Modelos do Blog".
3. Salvar. **Salvar não publica**: a faixa no alto da página diz se há alterações por enviar.
4. **Publicar no Blog**: título, descrição, idioma, capa, temas, categoria, palavras-chave e data. Ao terminar, volta à lista.

| Para | Fazer |
|---|---|
| Agendar | pôr data futura (hora de Brasília); o artigo aparece sozinho na hora |
| Deixar para depois | Guardar sem publicar |
| Ligar duas versões | em **Tradução de**, escolher o artigo do outro idioma; basta fazer num dos dois |
| Saber se um artigo tem as duas versões | na lista, ele traz **Também em espanhol** ou **Também em português** |
| Ver o que falta traduzir | na lista, em **Mostrar**, escolher **Sem tradução**; combina com o idioma e com a procura |
| Retirar | Tirar do Blog; o texto continua na Biblioteca |
| Republicar | Publicar de novo: mantém o número e o endereço |

- Apagar a página na Biblioteca **não** tira o artigo do Blog. Usar antes "Tirar do Blog".
- Passar do editor visual para Markdown pode perder formatação complexa; as Revisões da página permitem voltar.
- Se o artigo mudar pelo painel antigo, o editor avisa e pergunta qual versão vale.
- Linhas de autoria do modelo sem preencher somem ao publicar; frases do modelo esquecidas no texto impedem a publicação.

## Como funciona
A página do BookStack é o original; o Portal lê o banco do Blog, que recebe o HTML pronto.

| Arquivo | Para quê |
|---|---|
| `functions.php` | ligação com o banco, rotas, menu e faixa |
| `src/EditorBlog.php` | envio, importação, imagens e detecção de mudança por fora |
| `src/EditorBlogTelas.php` | telas e validação |
| `src/EditorBlogPreparar.php` | comando `editor-blog:preparar`: cria os livros "Blog" e "Modelos do Blog", fechados; pode ser repetido ao atualizar |
| `views/editor-blog/` | lista, painel, faixa, menu e estilo |

- **Quem pode:** quem tem permissão de alterar o livro "Blog". Para incluir um autor, dar à função dele, nas permissões desse livro, ver, criar e editar.
  Os modelos passam a aparecer para ela sozinhos; visitantes e quem não cria artigos nunca os veem.
- **Idiomas:** `post.idioma` (`pt`, `es`) decide em que versão do Blog o artigo sai; `post.traducao_id` liga o par, nos dois lados.
  O nome dos temas em espanhol fica em `tema.descricao_es`; tema novo sem esse nome aparece em português. A categoria "Espanhol" (14) ficou sem uso.
- **Imagens:** são copiadas para `app/images/posts/NÚMERO/`, com nome tirado do conteúdo; o Blog não depende da Biblioteca.
  Capa com mais de 1600 px de largura é reduzida.
- **Banco:** `post.situacao` (`publicado`, `agendado`, `oculto`), `post.atualizado_em`, tabela `post_bookstack` (artigo ↔ página)
  e visão `post_visivel`. **Toda consulta pública deve ler `post_visivel`, nunca `post`**, senão ocultos e agendados aparecem.
- **Horário:** `post_date` é a hora de Brasília; o servidor está em UTC. A visão desconta 3 horas.

## Instalar
Pedir autorização e fazer cópia do banco, do `.env` e dos arquivos do Portal antes. Nesta ordem:

1. **Banco**, com [`portal/banco/migrar.php`](../portal/banco/migrar.php), como root. Sem a última palavra, só ensaia:
   ```
   php migrar.php BANCO PASTA_DO_PAINEL URL_DO_PAINEL [gravar|desfazer]
   ```
   Ele guarda o estado anterior ao lado do script, em `guardado-BANCO/`: não apagar. Em seguida, `php idiomas.php BANCO [gravar|desfazer]`. Depois, [`permissoes.sql`](../portal/banco/permissoes.sql).
2. **Portal**: arquivos de [`portal/servidor/`](../portal/servidor/); `htaccess.txt` é o `.htaccess` da raiz do site.
3. **Biblioteca**: no `.env`:
   ```
   BLOG_DB_DATABASE=
   BLOG_DB_USERNAME=blog_editor
   BLOG_DB_PASSWORD=
   BLOG_SITE_URL=https://acaorestauracionista.com.br
   BLOG_MIDIA_DIR=            # pasta do painel, a que contém app/images/posts
   BLOG_MIDIA_URL=            # endereço dessa pasta
   ```
   Opcionais: `BLOG_DB_HOST` (`localhost`), `BLOG_LOGIN` (autor gravado nos artigos novos, `admin`) e `BLOG_ORIGEM_URL`
   (só em cópia de teste: de onde vêm as imagens que não estão nela).
4. Copiar esta pasta para `themes/restauracionista/modules/editor-do-blog/` e rodar, **com o usuário do servidor web**:
   `sudo -u www-data php artisan editor-blog:preparar`
5. O servidor web precisa gravar em `app/images/posts/` e aceitar envios de 20 MB (`upload_max_filesize`, `post_max_size`).

O `instalar.sh` e o ZIP das Releases são só do tema: não incluem este módulo.

## Conferir
- Visitante em `/blog` volta à página inicial, e o livro "Blog" não aparece na lista nem na busca.
- Guardar um artigo sem publicar: `api/blog_post.php?id=N` responde 404. Publicar: responde 200, e ele entra em `/rss.xml` e `/sitemap.xml`.
- Após atualizar o BookStack, testar numa cópia: o módulo usa classes internas dele (`PageRepo`, `PageContent`, `ImageStorage`).

## Desfazer
- Só o editor: apagar a pasta do módulo. Os artigos publicados continuam no Blog.
- Tudo: repor primeiro os arquivos do Portal e só depois `idiomas.php BANCO desfazer` e `migrar.php … desfazer`, porque o Portal depende da visão.
  Resolver antes os artigos ocultos e agendados, que voltariam a aparecer.
