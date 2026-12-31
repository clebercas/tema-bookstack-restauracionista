#!/usr/bin/python3 -I
"""Conta a leitura do público nos registros do Apache e grava os livros, estantes, páginas e capítulos mais vistos.
Visita = mesmo leitor (endereço + navegador) no mesmo dia. Critérios no README do módulo. Não grava endereços IP."""
import re,gzip,glob,os,json,subprocess,tempfile,time
from collections import defaultdict,Counter
from multiprocessing import Pool
from datetime import datetime,timedelta
from urllib.parse import urlsplit
DIAS=75; GUARDAR=30; MINIMO=4; LIMITE_IP=100
SAIDA='/var/lib/livros-populares/lista.json'; PROPRIO='biblioteca.acaorestauracionista.com.br'
BOT=re.compile(r'bot|crawl|spider|slurp|facebook|meta-|got \(|curl|wget|python|http-client|httpclient|java/|go-http|headless|phantom|turnitin|preview|whatsapp|telegram|scrap|axios|node|okhttp|feed|monitor|lighthouse|googleother|compatible;|\+http|https?://',re.I)
ADM=re.compile(r'^/(settings|create-|shelves/[^/]+/(edit|permissions|delete|create-)|books/[^/]+/(edit|create-|draft|permissions|sort|delete|page/[^/]+/(edit|delete|move|permissions)|chapter/[^/]+/(edit|delete))|ajax/page/\d+/save-draft)')
TIPOS={'book':'books','bookshelf':'shelves'}
ALVO=re.compile(r'^/(books|shelves)/([^/?#]+)(?:/(page|chapter)/([^/?#]+))?/?(?:[?#].*)?$')
def ler(f):
    v=[];nav=set();adm=set();robo={}
    with (gzip.open if f.endswith('.gz') else open)(f,'rt',errors='replace') as h:
        for l in h:
            q=l.split('"')
            try: ip,_,_,ts,_=q[0].split(None,4); me,u=q[1].split(None,2)[:2]; st=q[2].split(None,1)[0]; ref=q[3]; ua=q[5]
            except (ValueError,IndexError): continue
            r=robo.get(ua)
            if r is None: r=robo[ua]=len(ua)<20 or 'X11; Linux' in ua or bool(BOT.search(ua))
            if r: continue
            d=ts[1:12]
            if st in('200','302') and ADM.match(u): adm.add((ip,d))
            if st not in('200','304'): continue
            if u.split('?',1)[0].endswith(('.css','.js')): nav.add((ip,ua))
            b=ALVO.match(u) if me=='GET' else None
            if b: v.append((d,ref,(ip,ua),(b[1],b[2]),u,b[3] and (b[3],b[4])))
    return v,nav,adm
def sinal(xs):
    for x in xs:
        try: r=urlsplit(x[1]); h=r.hostname
        except ValueError: continue
        if h and (h!=PROPRIO or r.path.rstrip('/')!=x[4].split('?')[0].rstrip('/')): return True
    return False
def sql(q):
    s=subprocess.run(['mysql','bookstack','-N','-e',q],check=True,capture_output=True,text=True).stdout
    return [l.split('\t') for l in s.splitlines()]
def main():
    t=time.time(); os.nice(10)
    slug={(TIPOS[t],s):int(i) for t,i,s in sql("select type,id,slug from entities where type in('book','bookshelf') and deleted_at is null")}
    vivos={(t,i) for (t,_),i in slug.items()}
    for t0,i,s in sql("select sluggable_type,sluggable_id,slug from slug_history where sluggable_type in('book','bookshelf')"):
        if (TIPOS[t0],int(i)) in vivos: slug.setdefault((TIPOS[t0],s),int(i))
    parte={(t,int(l),s):int(i) for t,i,l,s in sql("select type,id,book_id,slug from entities where type in('page','chapter') and deleted_at is null")}
    vivas={(t,i) for (t,_,_),i in parte.items()}
    for t0,i,l,s in sql("select sluggable_type,sluggable_id,parent_slug,slug from slug_history where sluggable_type in('page','chapter') and parent_slug is not null order by id desc"):
        l=slug.get(('books',l))
        if l and (t0,int(i)) in vivas: parte.setdefault((t0,l,s),int(i))
    ini=datetime.now()-timedelta(days=DIAS)
    fs=[f for f in glob.glob('/var/log/apache2/BookStack.access.log*') if os.path.getmtime(f)>=ini.timestamp()]
    V=[];nav=set();adm=set()
    with Pool(2) as p:
        for v,n,a in p.imap_unordered(ler,sorted(fs,key=os.path.getsize,reverse=True)): V+=v;nav|=n;adm|=a
    ok={d for d in {x[0] for x in V} if datetime.strptime(d,'%d/%b/%Y')>=ini-timedelta(days=1)}
    porip=Counter((x[0],x[2][0]) for x in V); vis=defaultdict(list)
    for x in V:
        k=(x[0],x[2][0])
        if x[0] in ok and x[2] in nav and (x[2][0],x[0]) not in adm and porip[k]<=LIMITE_IP and x[3] in slug: vis[(x[0],x[2])].append(x)
    R={t:defaultdict(set) for t in('books','shelves','page','chapter')};P=Counter()
    for k,xs in vis.items():
        if sinal(xs):
            for x in xs:
                i=slug[x[3]];R[x[3][0]][i].add(k);P[x[3][0],i]+=1
                j=x[5] and parte.get((x[5][0],i,x[5][1]))
                if j: R[x[5][0]][j].add(k);P[x[5][0],j]+=1
    def ordem(t): return sorted(R[t],key=lambda i:(-len(R[t][i]),-P[t,i],i))[:GUARDAR]
    o=ordem('books'); e=ordem('shelves')
    if min(len(o),len(e))<MINIMO: raise SystemExit('poucas visitas contadas; lista anterior mantida')
    d={'gerado':datetime.now().isoformat(timespec='seconds'),'dias':DIAS,
       'ids':o,'visitas':{str(i):len(R['books'][i]) for i in o},
       'estantes':e,'visitas_estantes':{str(i):len(R['shelves'][i]) for i in e},
       'paginas':ordem('page'),'capitulos':ordem('chapter')}
    fd,tmp=tempfile.mkstemp(dir=os.path.dirname(SAIDA))
    with os.fdopen(fd,'w') as w: json.dump(d,w)
    os.chmod(tmp,0o644); os.replace(tmp,SAIDA)
    print(d['gerado'],len(fs),'arquivos,',len(R['books']),'livros,',len(R['shelves']),'estantes,',len(R['page']),'páginas,',len(R['chapter']),'capítulos,',round(time.time()-t),'s:',o[:4],e[:4])
if __name__=='__main__': main()
