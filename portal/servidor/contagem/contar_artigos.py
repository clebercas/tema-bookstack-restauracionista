#!/usr/bin/python3 -I
"""Conta a leitura do público nos registros do Apache e grava os artigos do Blog mais lidos, por idioma.
Leitura = mesmo leitor (endereço + navegador), mesmo artigo, mesmo dia. Não grava endereços IP."""
import re,gzip,glob,os,json,subprocess,sys,tempfile,time
from collections import Counter
from multiprocessing import Pool
from datetime import datetime,timedelta
DIAS=75; GUARDAR=30; MINIMO=4; LEITURAS=3; LIMITE_IP=30
# Fora da faixa, por escolha editorial; continuam no Blog.
FORA={405,413}
SAIDA=sys.argv[1] if len(sys.argv)>1 else '/var/lib/artigos-lidos/lista.json'
PORTAL='/var/log/apache2/acaorestauracionista.com.br.access.log*'; BIBLIOTECA='/var/log/apache2/BookStack.access.log*'
# BOT e ADM: os mesmos do módulo livros-populares.
BOT=re.compile(r'bot|crawl|spider|slurp|facebook|meta-|got \(|curl|wget|python|http-client|httpclient|java/|go-http|headless|phantom|turnitin|preview|whatsapp|telegram|scrap|axios|node|okhttp|feed|monitor|lighthouse|googleother|compatible;|\+http|https?://',re.I)
ADM=re.compile(r'"[A-Z]+ /(settings|create-|shelves/[^/ ]+/(edit|permissions|delete|create-)|books/[^/ ]+/(edit|create-|draft|permissions|sort|delete|page/[^/ ]+/(edit|delete|move|permissions)|chapter/[^/ ]+/(edit|delete))|ajax/page/\d+/save-draft)[^"]*" (200|302) ')
ARTIGO=re.compile(r'^/api/blog_post\.php\?id=(\d+)(&de=lidos)?$')
def ler(a):
    f,adm=a; v=set();faixa=set();nav=set();ips=set();robo={}
    with (gzip.open if f.endswith('.gz') else open)(f,'rt',errors='replace') as h:
        for l in h:
            if adm:
                if ADM.search(l): ips.add(l.split(None,1)[0])
                continue
            q=l.split('"')
            try: ip,_,_,ts,_=q[0].split(None,4); me,u=q[1].split(None,2)[:2]; st=q[2].split(None,1)[0]; ua=q[5]
            except (ValueError,IndexError): continue
            if me!='GET' or st not in('200','304'): continue
            r=robo.get(ua)
            if r is None: r=robo[ua]=len(ua)<20 or 'X11; Linux' in ua or bool(BOT.search(ua))
            if r: continue
            if u.split('?',1)[0].endswith(('.css','.js')): nav.add((ip,ua))
            m=ARTIGO.match(u)
            if m: (faixa if m[2] else v).add((ts[1:12],ip,ua,int(m[1])))
    return v,faixa,nav,ips
def main():
    t=time.time(); os.nice(10); ini=datetime.now()-timedelta(days=DIAS)
    q="select id,idioma from post_visivel where category_id!=13 and id not in(3,29)"
    s=subprocess.run(['mysql','acao_site','-N','-e',q],check=True,capture_output=True,text=True).stdout
    idioma={int(i):l for i,l in (x.split('\t') for x in s.splitlines())}
    fs=[(f,g==BIBLIOTECA) for g in(PORTAL,BIBLIOTECA) for f in glob.glob(g) if os.path.getmtime(f)>=ini.timestamp()]
    V=set();faixa=set();nav=set();adm=set()
    with Pool(2) as p:
        for v,x,n,a in p.imap_unordered(ler,sorted(fs,key=lambda f:-os.path.getsize(f[0]))): V|=v;faixa|=x;nav|=n;adm|=a
    # Quem chegou pela própria faixa não conta; senão os mesmos artigos não sairiam mais dela.
    V={v for v in V-faixa if v[1] not in adm and (v[1],v[2]) in nav and datetime.strptime(v[0],'%d/%b/%Y')>=ini-timedelta(days=1)}
    pordia=Counter((v[0],v[1]) for v in V)
    C=Counter(v[3] for v in V if pordia[v[0],v[1]]<=LIMITE_IP and v[3] in idioma and v[3] not in FORA)
    d={'gerado':datetime.now().isoformat(timespec='seconds'),'dias':DIAS}
    for l in('pt','es'):
        # Empate: o artigo mais novo primeiro. Com poucos artigos lidos, a lista fica vazia e a faixa não aparece.
        o=[i for i in sorted(C,key=lambda i:(-C[i],-i)) if idioma[i]==l and C[i]>=LEITURAS][:GUARDAR]
        d[l]=o if len(o)>=MINIMO else []; d['leituras_'+l]={str(i):C[i] for i in d[l]}
    if not d['pt']: raise SystemExit('poucas leituras contadas; lista anterior mantida')
    fd,tmp=tempfile.mkstemp(dir=os.path.dirname(SAIDA))
    with os.fdopen(fd,'w') as w: json.dump(d,w)
    os.chmod(tmp,0o644); os.replace(tmp,SAIDA)
    print(d['gerado'],len(fs),'arquivos,',sum(C.values()),'leituras,',round(time.time()-t),'s:',d['leituras_pt'],d['leituras_es'])
if __name__=='__main__': main()
