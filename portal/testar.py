#!/usr/bin/env python3
"""Mostra o novo Portal só neste computador, com os artigos reais do site (apenas leitura).
Uso: python3 portal/testar.py          e abrir http://localhost:8090
     python3 portal/testar.py --rede   para abrir também no celular, na mesma rede Wi-Fi"""
import html, json, os, re, socket, sys, time, urllib.error, urllib.request
from http.server import SimpleHTTPRequestHandler, ThreadingHTTPServer
PASTA, SITE, GUARDA = os.path.dirname(os.path.abspath(__file__)), 'https://acaorestauracionista.com.br', {}
def api(caminho):
    t, d = GUARDA.get(caminho, (0, b''))
    if time.time() - t > 600:
        d = urllib.request.urlopen(urllib.request.Request(SITE + caminho, headers={'User-Agent': 'Mozilla/5.0'}), timeout=30).read()
        GUARDA[caminho] = (time.time(), d)
    return d
def em_espanhol(p):  # como o es.php: troca os trechos do es.json, os maiores primeiro
    t = json.load(open(PASTA + '/servidor/es.json', encoding='utf-8'))
    return re.sub('|'.join(re.escape(k) for k in sorted(t, key=len, reverse=True)), lambda m: t[m[0]], p)
class H(SimpleHTTPRequestHandler):
    def __init__(self, *a, **k): super().__init__(*a, directory=PASTA, **k)
    def log_message(self, *a): pass
    def end_headers(self): self.send_header('Cache-Control', 'no-store'); super().end_headers()
    def enviar(self, corpo, tipo, cod=200):
        self.send_response(cod); self.send_header('Content-Type', tipo); self.send_header('Content-Length', str(len(corpo))); self.end_headers(); self.wfile.write(corpo)
    def do_GET(self):
        try:
            if self.path.startswith('/api/'): return self.enviar(api(self.path), 'application/json; charset=utf-8')
            if self.path.split('?')[0].split('#')[0] == '/es/':
                return self.enviar(em_espanhol(open(PASTA + '/index.html', encoding='utf-8').read()).encode(), 'text/html; charset=utf-8')
            if self.path.startswith('/post.php'):  # imita o post.php: troca as metatags do index.html
                p = open(PASTA + '/index.html', encoding='utf-8').read(); m = re.search(r'id=(\d+)', self.path)
                try: d = json.loads(api('/api/blog_post.php?id=' + m[1]))
                except Exception: d = {}
                p = re.sub(r'<!-- home-meta.*?/home-meta -->', '', p, flags=re.S)
                p = re.sub(r'<title>.*?</title>', lambda _: '<title>%s</title>' % html.escape(d.get('title') or 'Artigo'), p)
                if d.get('idioma') == 'es': p = em_espanhol(p)
                return self.enviar(p.encode(), 'text/html; charset=utf-8')
        except urllib.error.HTTPError as e: return self.enviar(e.read(), 'application/json; charset=utf-8', e.code)
        except Exception as e: return self.enviar(json.dumps({'error': str(e)}).encode(), 'application/json', 502)
        super().do_GET()
if __name__ == '__main__':
    rede = '--rede' in sys.argv; n = [a for a in sys.argv[1:] if a.isdigit()]; porta = int(n[0]) if n else 8090; ip = 'localhost'
    if rede:
        with socket.socket(socket.AF_INET, socket.SOCK_DGRAM) as s: s.connect(('192.0.2.1', 9)); ip = s.getsockname()[0]  # só descobre o endereço; nada é enviado
    print('Portal em http://%s:%d (Ctrl+C encerra)' % (ip, porta), flush=True); ThreadingHTTPServer(('0.0.0.0' if rede else '127.0.0.1', porta), H).serve_forever()
