<style nonce="{{ $cspNonce ?? '' }}">
.eb-faixa{display:flex;flex-wrap:wrap;gap:.6rem 1rem;align-items:center;justify-content:space-between;border:1px solid rgba(128,128,128,.5);border-radius:4px;padding:.7rem 1rem;margin:0 0 1.5rem;font-size:.95rem}
.eb-faixa p{margin:0}.eb-faixa .button,.eb-acoes .button{margin:0}
.eb-grade{display:grid;grid-template-columns:minmax(0,3fr) minmax(0,2fr);gap:1.5rem 2.5rem}
@media(max-width:800px){.eb-grade{grid-template-columns:minmax(0,1fr)}}
.eb-campo{margin-bottom:1.4rem}.eb-campo>label,.eb-rotulo{display:block;font-weight:700;margin-bottom:.35rem}
.eb-campo input[type=text],.eb-campo input[type=datetime-local],.eb-campo textarea,.eb-campo select{width:100%;max-width:100%;box-sizing:border-box}
.eb-campo textarea{min-height:5.5rem}.eb-campo input[type=datetime-local]{font:inherit;color:inherit;background:transparent;border:1px solid rgba(160,130,70,.9);padding:.6rem .7rem}.dark-mode .eb-campo input[type=datetime-local]{color-scheme:dark}
.page-content .eb-faixa a.button{color:#fff;text-decoration:none}.eb-ajuda{font-size:.88rem;opacity:.8;margin:.3rem 0 0}.eb-erro{color:#c0392b;font-weight:700;margin:.3rem 0 0}
.dark-mode .eb-erro{color:#ff9c8f}
.eb-temas{display:flex;flex-wrap:wrap;gap:.45rem}.eb-temas label{cursor:pointer}
.eb-temas span{display:block;border:1px solid currentColor;border-radius:99px;padding:.28rem .8rem;font-size:.9rem;opacity:.75}
.eb-temas input,.eb-capas input{position:absolute;opacity:0;width:1px;height:1px}
.eb-temas input:checked+span{background:#1a3f73;color:#fff;border-color:#c9a24a;opacity:1;font-weight:700}
.eb-temas input:focus-visible+span,.eb-capas input:focus-visible+img{outline:3px solid var(--color-link);outline-offset:2px}
.eb-capas{display:flex;flex-wrap:wrap;gap:.5rem;margin-bottom:.7rem}.eb-capas label{cursor:pointer}
.eb-capas img{display:block;width:96px;height:54px;object-fit:cover;border:3px solid transparent;border-radius:4px}.eb-capas input:checked+img{border-color:var(--color-primary)}
.eb-cartao{border:1px solid rgba(128,128,128,.45);border-radius:4px;overflow:hidden;max-width:360px}
.eb-cartao .capa{display:block;width:100%;aspect-ratio:16/9;object-fit:cover;background:rgba(128,128,128,.2)}.eb-cartao div{padding:.8rem 1rem 1rem}
.eb-cartao strong{display:block;font-size:1.15rem;line-height:1.3}.eb-cartao p{margin:.4rem 0}.eb-cartao small{opacity:.75}
.eb-acoes{display:flex;flex-wrap:wrap;gap:.7rem;align-items:center;border-top:1px solid rgba(128,128,128,.35);padding-top:1.2rem;margin-top:.5rem}
.eb-aviso{border-left:4px solid #c0392b;padding:.8rem 1rem;margin:0 0 1.5rem;background:rgba(192,57,43,.1)}.eb-aviso p{margin:0 0 .6rem}
.eb-linha{display:grid;grid-template-columns:96px minmax(0,1fr) auto;gap:1rem;align-items:center;padding:.8rem 0;border-bottom:1px solid rgba(128,128,128,.3)}
.eb-linha img,.eb-linha .vazia{width:96px;height:54px;object-fit:cover;border-radius:4px;background:rgba(128,128,128,.2);display:block}
.eb-linha strong{display:block;line-height:1.3}.eb-linha small{opacity:.8}.eb-linha form,.eb-linha .button{margin:0}
.eb-linha.sem-capa{grid-template-columns:minmax(0,1fr) auto}
.eb-par{font-weight:700}
@media(max-width:600px){.eb-linha{grid-template-columns:72px minmax(0,1fr)}.eb-linha img,.eb-linha .vazia{width:72px;height:42px}.eb-linha>:last-child{grid-column:1/-1}.eb-linha.sem-capa{grid-template-columns:minmax(0,1fr)}}
.eb-topo{display:flex;flex-wrap:wrap;gap:.8rem;justify-content:space-between;align-items:center;margin-bottom:1rem}.eb-topo h1{margin:0}
.eb-filtro{display:grid;grid-template-columns:minmax(0,1fr) 11rem 11rem auto;gap:.8rem 1rem;align-items:end;margin-bottom:.8rem}
.eb-filtro label{display:block;font-size:.88rem;font-weight:700;margin-bottom:.3rem}.eb-filtro input,.eb-filtro select{width:100%;max-width:100%;height:2.7rem;box-sizing:border-box;margin:0}.eb-filtro .button{height:2.7rem;margin:0}
.eb-total{font-size:.92rem;margin:0 0 .4rem;opacity:.9}
@media(max-width:800px){.eb-filtro{grid-template-columns:repeat(2,minmax(0,1fr))}.eb-filtro .busca{grid-column:1/-1}.eb-filtro .button{grid-column:1/-1;text-align:center}}
</style>
