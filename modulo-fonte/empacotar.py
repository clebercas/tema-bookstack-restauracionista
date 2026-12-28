#!/usr/bin/env python3
"""Gera o CSS final e o ZIP do módulo.  Uso: python3 modulo-fonte/empacotar.py
Edite modulo-fonte/tema.css. Cada seletor ganha o prefixo ":root:root" para vencer
as regras do BookStack, sobretudo as do modo escuro."""
import json, pathlib, re, zipfile
raiz = pathlib.Path(__file__).resolve().parent.parent
mod = raiz / 'modulo-restauracionista'
css = re.sub(r'/\*.*?\*/', '', (raiz / 'modulo-fonte/tema.css').read_text(), flags=re.S)

def partes(sel):
    nivel, ini = 0, 0
    for i, c in enumerate(sel):
        nivel += c in '([' ; nivel -= c in ')]'
        if c == ',' and not nivel:
            yield sel[ini:i]; ini = i + 1
    yield sel[ini:]

def prefixo(s):
    s = s.strip()
    if s.startswith(':root'): return s
    if s.startswith('html'): return ':root:root' + s[4:]
    if s.startswith('.dark-mode '): return ':root:root' + s
    return ':root:root ' + s

def regras(t):
    saida, i = [], 0
    while (a := t.find('{', i)) >= 0:
        sel, n, j = t[i:a].strip(), 1, a + 1
        while n:
            n += t[j] == '{'; n -= t[j] == '}'; j += 1
        corpo = t[a + 1:j - 1]
        if sel.startswith('@media'): corpo = '\n' + regras(corpo) + '\n'
        elif not sel.startswith('@'): sel = ','.join(map(prefixo, partes(sel)))
        saida.append(f'{sel}{{{corpo}}}'); i = j
    return '\n'.join(saida)

(mod / 'public/restauracionista/tema.css').write_text(
    '/* Gerado por modulo-fonte/empacotar.py; edite modulo-fonte/tema.css */\n' + regras(css) + '\n')
versao = json.loads((mod / 'bookstack-module.json').read_text())['version']
zip_ = raiz / f'restauracionista-{versao}.zip'
with zipfile.ZipFile(zip_, 'w', zipfile.ZIP_DEFLATED) as z:
    z.write(raiz / 'LICENSE', 'LICENSE')
    for f in sorted(mod.rglob('*')):
        if f.is_file(): z.write(f, f.relative_to(mod))
print(zip_)
