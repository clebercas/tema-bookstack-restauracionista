# Tema da Biblioteca Restauracionista (BookStack 26.12)

Aparência tradicional católica para a [biblioteca da Ação Restauracionista](https://biblioteca.acaorestauracionista.com.br/),
feita como módulo de tema do [BookStack](https://www.bookstackapp.com/).

| Claro | Escuro |
|---|---|
| ![Início em modo claro](imagens/inicio-claro.jpg) | ![Início em modo escuro](imagens/inicio-escuro.jpg) |

![Página de leitura](imagens/leitura.jpg)

- `modulo-restauracionista/`: o módulo. `modulo-fonte/tema.css`: os estilos, para editar.
- `modulo-previa-social/`: módulo opcional, com a prévia de links (ver abaixo).
- `modulo-editor-do-blog/`: escreve os artigos do Blog nos editores da Biblioteca e os publica no Portal; guia em [modulo-editor-do-blog/README.md](modulo-editor-do-blog/README.md).
- `modulo-livros-populares/`: módulo opcional, com os livros, estantes, páginas e capítulos populares pela leitura do público; guia em [modulo-livros-populares/README.md](modulo-livros-populares/README.md).
- `modulo-busca-leve/`: módulo opcional, com sugestões de busca só a partir de 3 letras, para poupar o banco; guia em [modulo-busca-leve/README.md](modulo-busca-leve/README.md).
- `portal/`: página inicial (blog) de acaorestauracionista.com.br, com a mesma aparência. Não faz parte do tema; guia em [portal/AGENTS.md](portal/AGENTS.md).
- `teste-bookstack/`: cópia de teste com Docker.
- Os pacotes prontos (ZIP) ficam em **Releases**. Mudanças de cada versão: `CHANGELOG.md`.

## Cópia de teste
Na pasta `teste-bookstack`:
- primeira vez: copiar `.env.example` para `.env` e preencher; ligar; instalar o módulo como no servidor;
  o BookStack novo entra com `admin@admin.com` / `password` (trocar a senha em seguida)
- ligar: `docker compose up -d` e abrir http://localhost:6875
- desligar: `docker compose stop`

## Alterar o tema
1. Editar `modulo-fonte/tema.css` (cores no começo do arquivo) ou os textos em `modulo-restauracionista/views/restauracionista/`.
2. Rodar `python3 modulo-fonte/empacotar.py`: gera o CSS final e o ZIP.

## Publicar uma versão
1. Mudar `version` em `modulo-restauracionista/bookstack-module.json`, anotar no `CHANGELOG.md` e rodar `empacotar.py`.
2. `git add -A && git commit -m "Versão X.Y.Z" && git tag vX.Y.Z && git push && git push --tags`
3. O GitHub confere, gera o ZIP e cria a Release sozinho.

## Letra ornada (capitular)
Aparece sozinha quando o texto principal (primeiro parágrafo longo, entre os 8 primeiros) começa por letra
maiúscula comum (não por aspas, itálico ou número romano de seção). Páginas como "Sobre esta edição", "Ficha", "Índice", "Notas" e "Bibliografia" ficam sem ela.
Exceções, com um marcador na página: `Capitular` = `não` (retira) ou `sim` (força). Os leitores não veem o marcador.

## Instalar no servidor
**Com um agente de IA** (Claude Code ou outro, com acesso ao servidor), peça:

> Instale no meu servidor o tema de https://github.com/clebercas/tema-bookstack-restauracionista seguindo o AGENTS.md. Mostre a verificação e peça minha autorização antes de instalar.

**À mão**, no servidor:
```
curl -fsSLO https://github.com/clebercas/tema-bookstack-restauracionista/releases/latest/download/instalar.sh
sudo sh instalar.sh --verificar                              # não altera nada
sudo sh instalar.sh --instalar --padroes --configurar        # instala
sudo sh instalar.sh --instalar                               # atualiza, mais tarde
sudo sh instalar.sh --desfazer                               # volta atrás
```
No Docker, sem `sudo` e com `--container NOME`. Sem terminal no servidor, ver "Instalação manual" no [AGENTS.md](AGENTS.md).
O texto dos livros e das páginas não é alterado; `--configurar` muda só a página inicial e o rodapé.

**Ao atualizar o BookStack:** testar antes na cópia. O único modelo substituído é a linha da lista de
marcadores (`views/tags/parts/tags-list-item.blade.php`); o resto é acrescentado ao original.

## Prévia de links (opcional)
O módulo `modulo-previa-social/` acrescenta imagem e descrição à página inicial, e a capa do livro às páginas e aos
capítulos, para a prévia no WhatsApp, Telegram e Facebook. Não faz parte do ZIP nem do `instalar.sh`: copiar a pasta para
`themes/restauracionista/modules/previa-social/`. A imagem e o texto são desta biblioteca; em outro site, trocá-los em
`public/previa-social/` e `views/previa-social/metas.blade.php`.

## Licença
O código é livre, sob a [licença MIT](LICENSE). As fontes têm licença própria: EB Garamond, OFL; capitulares Goudy
Initialen, LPPL (textos em `modulo-restauracionista/public/restauracionista/fontes/`). O nome, o logotipo e as capas
da biblioteca, que aparecem nas imagens deste repositório, não fazem parte da licença.
