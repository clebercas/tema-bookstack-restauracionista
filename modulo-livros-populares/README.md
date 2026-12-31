# Livros Populares

Módulo do BookStack 26.12: a lista "Livros populares", na página Livros, passa a mostrar o que o **público** lê. O
BookStack só conta visitas de quem tem login, então a lista original reflete os cliques dos administradores.

## Como funciona
Uma vez por dia, um script lê os registros do Apache e grava a lista; o módulo só a mostra, na tela original.

| Arquivo | Para quê |
|---|---|
| `functions.php` | troca o bloco `BooksIndexPopular` pelo do módulo |
| `src/LivrosPopularesBloco.php` | lê a lista e respeita as permissões de quem vê; `QUANTIDADE` = 4 livros |
| `servidor/contar.py` | conta as visitas; `DIAS` = 75, `PROPRIO` = endereço da biblioteca |
| `servidor/livros-populares.cron` | agendamento diário, às 3h25 do servidor |

- **Visita:** mesmo endereço e navegador, no mesmo dia. Desempate pelo número de páginas abertas.
- **Fica de fora:** robôs declarados; Linux de mesa (nos registros, quase só robôs disfarçados); quem não carregou CSS nem
  JavaScript; quem não chegou por um link nem navegou pelo site; mais de 100 páginas por dia; endereços que editaram algo naquele dia.
- É uma estimativa, para menos. Diferenças pequenas entre livros não significam muito.
- **Privacidade:** a lista gravada tem só números de livros e totais, nunca endereços IP.
- **Sem lista válida**, o módulo volta à contagem original do BookStack.
- Estantes populares e a página de erro 404 continuam com a contagem original.

## Instalar
Pedir autorização antes: é um site no ar. Como root, nesta pasta:
```
install -d -m 755 /usr/local/lib/livros-populares /var/lib/livros-populares
install -m 755 servidor/contar.py /usr/local/lib/livros-populares/contar.py
/usr/local/lib/livros-populares/contar.py        # gera a lista e mostra os 4 primeiros
install -m 644 servidor/livros-populares.cron /etc/cron.d/livros-populares
```
Depois, copiar esta pasta para `themes/restauracionista/modules/livros-populares/`.

- O script roda como root, para ler os registros e o banco. Por isso fica em `/usr/local/lib`, e não na pasta do site.
- Espera os registros em `/var/log/apache2/BookStack.access.log*`, no formato `combined`, e o banco `bookstack`. Em outro servidor, ajustar no script.
- O `instalar.sh` e o ZIP das Releases são só do tema: não incluem este módulo.

## Conferir
- `/var/lib/livros-populares/ultima-execucao.log` traz a data, os arquivos lidos e os 4 primeiros.
- Em `/books`, a lista mostra os mesmos livros.
- Após atualizar o BookStack, ver se `app/View/ViewBlocks/BooksIndexPopular.php` mudou.

## Desfazer
Tirar a pasta do módulo de `themes` e apagar `/etc/cron.d/livros-populares`. O banco não é alterado.
