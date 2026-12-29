# Guia para agentes de IA

Este repositório é um módulo de tema para o BookStack 26.12. A tarefa mais comum é **instalar o tema no servidor**.
O `instalar.sh` faz o trabalho; siga os passos na ordem e responda à pessoa em português.

> **Portal (blog) da Ação Restauracionista:** é outro projeto, na pasta `portal/`. Siga o [portal/AGENTS.md](portal/AGENTS.md), não este guia.

## Regras
- Mostre o resultado do passo 2 e **peça autorização antes do passo 3**. É um site no ar.
- Não mostre nem copie o conteúdo do `.env`: tem senhas.
- Não atualize o BookStack, não mexa no banco de dados à mão e não apague outros temas ou módulos.
- Não contorne um `RESULTADO=erro`. Leia a mensagem, corrija a causa ou pergunte.

## 1. Descobrir como o BookStack está instalado
| Situação | Como executar |
|---|---|
| Instalação comum, você está no servidor | `sudo sh instalar.sh AÇÃO` |
| Instalação comum, por SSH | `ssh USUARIO@SERVIDOR 'sudo sh -s -- AÇÃO' < instalar.sh` |
| Docker (`docker ps` mostra o BookStack) | `sh instalar.sh AÇÃO --container NOME` |
| Hospedagem sem terminal | Instalação manual, no fim deste guia |

Obter o arquivo:
`curl -fsSLO https://github.com/clebercas/tema-bookstack-restauracionista/releases/latest/download/instalar.sh`

Se a pasta não for encontrada, acrescente `--dir /caminho/do/bookstack`. Se o `sudo` pedir senha, a pessoa é quem deve digitá-la.

## 2. Examinar (não altera nada)
`AÇÃO` = `--verificar`. Continue só com `RESULTADO=pronto`. Conte à pessoa a versão do BookStack, o tema ativo e se o
módulo já está instalado. Pergunte também se há cópia de segurança recente do servidor.

## 3. Instalar ou atualizar
`AÇÃO` = `--instalar`, com estas opções, se a pessoa quiser:
- `--padroes`: visitantes que nunca escolheram veem modo claro e grade.
- `--configurar`: página inicial = Estantes, e link no rodapé se não houver nenhum (sem link não há rodapé).
- `--versao vX.Y.Z`: versão determinada.

O roteiro guarda o estado anterior em `storage/backups/`, confere o arquivo baixado, instala, abre a página de entrada
para provar que o tema carregou e, se algo falhar, restaura tudo sozinho. Sucesso é `RESULTADO=instalado` e código 0.
Numa atualização, `--padroes` e `--configurar` não são necessários.

## 4. Conferir
Troque `ENDERECO` pelo que o instalador mostrou:
```
curl -s ENDERECO/login | grep -o '[^"]*restauracionista/tema.css[^"]*'   # deve mostrar um endereço
curl -s -o /dev/null -w '%{http_code}\n' "O ENDEREÇO MOSTRADO ACIMA"     # deve dar 200
```
Se puder ver páginas, confira início, uma estante, um livro, uma página, `/tags` e `/login`, em modo claro e escuro.
Peça à pessoa que confira também no celular.

## 5. Desfazer
`AÇÃO` = `--desfazer`. Volta ao estado anterior à última instalação; repetido, volta mais uma. Em emergência, basta
apagar o valor de `APP_THEME` no `.env`: o BookStack volta à aparência original.

## Erros comuns
| Mensagem | O que fazer |
|---|---|
| sem permissão de escrita | executar com `sudo` |
| o APP_THEME do .env não valeu | no Docker, pôr `APP_THEME=restauracionista` no `environment` do serviço, recriar o contêiner **com autorização** e repetir |
| ainda não foi testado com o tema | testar numa cópia (`teste-bookstack/`); `--forcar` só com autorização |
| o tema exige BookStack 26.12 | atualizar o BookStack é outra tarefa; avise a pessoa |
| já existe o tema "X" (aviso) | é normal: o módulo entra nele. Se a aparência misturar, avise |
| tema some ao recriar o contêiner | a pasta `themes` não está num volume; corrigir isso no `compose` |

## Instalação manual
1. Baixar `restauracionista.zip` de Releases e extrair em `themes/restauracionista/modules/biblioteca-restauracionista/`.
2. No `.env`, anotar o valor atual de `APP_THEME` e trocá-lo por `restauracionista`. Se já houver um tema, manter o
   valor e extrair em `themes/TEMA_ATUAL/modules/`.
3. Apagar os arquivos de `storage/framework/views/`, exceto `.gitignore`.

## Alterar o tema
- Editar `modulo-fonte/tema.css`, **nunca** `modulo-restauracionista/public/restauracionista/tema.css`, que é gerado.
- Depois, `python3 modulo-fonte/empacotar.py`. O GitHub recusa se os dois não baterem.
- Não usar arquivo `.js` separado: o BookStack o entrega com tipo errado e o navegador o bloqueia. O script fica em
  `views/restauracionista/estilos.blade.php`.
- Testar na cópia local, em claro e escuro, computador e celular. Publicar conforme o `README.md`.
