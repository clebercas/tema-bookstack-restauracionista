# Livros Populares

Módulo do BookStack 26.12: as listas "Livros populares", na página Livros, "Estantes populares", na página Estantes,
e as três da página de erro 404 (páginas, livros e capítulos) passam a mostrar o que o **público** vê. O BookStack só conta visitas de quem tem login, então as listas originais refletem os cliques dos administradores.

## Como funciona
Uma vez por dia, um script lê os registros do Apache e grava as listas; o módulo só as mostra, nas telas originais.

| Arquivo | Para quê |
|---|---|
| `functions.php` | troca `BooksIndexPopular`, `ShelvesIndexPopular` e `QueryPopular` pelas classes do módulo |
| `src/ListaDoPublico.php` | lê a lista e respeita as permissões de quem vê |
| `src/LivrosPopularesBloco.php`, `src/EstantesPopularesBloco.php` | um bloco cada; `QUANTIDADE` = 4 |
| `src/PopularesDaPagina404.php` | as três listas da página 404, de 10 cada |
| `servidor/contar.py` | conta as visitas; `DIAS` = 75, `PROPRIO` = endereço da biblioteca |
| `servidor/livros-populares.cron` | agendamento diário, às 3h25 do servidor |

- **Visita:** mesmo endereço e navegador, no mesmo dia. Desempate pelo número de páginas abertas.
- **Livro:** conta a página dele, dos capítulos e das páginas. **Página e capítulo:** só a própria página. **Estante:** só a página dela; somar os livros favoreceria as estantes maiores.
- **Fica de fora:** robôs declarados; Linux de mesa (nos registros, quase só robôs disfarçados); quem não carregou CSS nem
  JavaScript; quem não chegou por um link nem navegou pelo site; mais de 100 páginas por dia; endereços que editaram algo naquele dia.
- É uma estimativa, para menos. Diferenças pequenas entre livros ou estantes não significam muito.
- **Privacidade:** a lista gravada tem só números internos dos itens e totais, nunca endereços IP.
- **Sem lista válida**, o módulo volta à contagem original do BookStack.
- A janela de escolher links, no editor, usa a mesma consulta da página 404, mas fica com a contagem original: serve a quem edita.
- O Portal lê a lista de `/books` para a faixa "Mais lidos na Biblioteca" (`portal/servidor/api/livros_lidos.php`).

## Instalar
Pedir autorização antes: é um site no ar. Como root, nesta pasta:
```
install -d -m 755 /usr/local/lib/livros-populares /var/lib/livros-populares
install -m 755 servidor/contar.py /usr/local/lib/livros-populares/contar.py
/usr/local/lib/livros-populares/contar.py        # gera as listas e mostra os 4 primeiros de cada
install -m 644 servidor/livros-populares.cron /etc/cron.d/livros-populares
```
Depois, copiar esta pasta para `themes/restauracionista/modules/livros-populares/`.

- O script roda como root, para ler os registros e o banco. Por isso fica em `/usr/local/lib`, e não na pasta do site.
- Espera os registros em `/var/log/apache2/BookStack.access.log*`, no formato `combined`, e o banco `bookstack`. Em outro servidor, ajustar no script.
- O `instalar.sh` e o ZIP das Releases são só do tema: não incluem este módulo.

## Conferir
- `/var/lib/livros-populares/ultima-execucao.log` traz a data, os arquivos lidos e os 4 primeiros livros e estantes.
- Em `/books` e `/shelves`, as listas mostram os mesmos. Um endereço que não existe mostra as três listas da página 404.
- Após atualizar o BookStack, ver se `BooksIndexPopular.php` ou `ShelvesIndexPopular.php`, em `app/View/ViewBlocks/`, ou `app/Entities/Queries/QueryPopular.php` mudaram.

## Desfazer
Tirar a pasta do módulo de `themes` e apagar `/etc/cron.d/livros-populares`. O banco não é alterado.
