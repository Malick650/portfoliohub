<style>
/* Pages des recruteurs : mêmes couleurs que le site public (bleu #1534d6 et blanc), claires sur tous les appareils (D-105). */
*{box-sizing:border-box}
:root{color-scheme:light}
body{margin:0;background:#f3f6ff;color:#12100e;font-family:var(--font-body,'Inter',system-ui,-apple-system,"Segoe UI",Roboto,sans-serif);font-size:1.0625rem;line-height:1.55}
.op{max-width:72.5rem;margin:0 auto;padding:0 clamp(1rem,3vw,2.5rem) 5rem}
.op-large{max-width:92.5rem}
/* Titre en blanc sur une bande bleue qui passe derrière l'en-tête et le haut du formulaire */
.op::before{content:"";position:absolute;z-index:-1;left:0;right:0;top:0;height:clamp(25rem,34vw,29.375rem);background:#1534d6}
.op h1{margin:0;padding-top:clamp(1.75rem,4vw,4rem);color:#fff;font-size:clamp(2.125rem,5vw,4.5rem);line-height:1.06;font-weight:600;letter-spacing:-.03em;text-wrap:balance}
.op-intro{margin:1rem 0 clamp(1.5rem,3vw,2.75rem);max-width:60ch;color:#e4e9ff;font-size:clamp(1.0625rem,1.5vw,1.3125rem)}.op-intro a{color:#fff}
.op-grille{display:grid;grid-template-columns:minmax(0,1fr) minmax(20rem,25rem);gap:1.75rem;align-items:start}
.op-grille:has(>.op-cote[hidden]){grid-template-columns:minmax(0,1fr)}
.op-form,.op-ok,.op-carte{background:#fff;border-radius:1.375rem;padding:clamp(1.25rem,3vw,3rem);box-shadow:0 0 0 1px #dfe6ff,0 24px 60px rgba(21,52,214,.12)}
.op h2{margin:2.25rem 0 1rem;font-size:clamp(1.3125rem,1.8vw,1.6875rem);line-height:1.25;font-weight:600;letter-spacing:-.015em}
.op-cote{position:sticky;top:6.25rem;background:#fff;border-radius:1.375rem;padding:1.75rem;box-shadow:0 0 0 1px #dfe6ff,0 24px 60px rgba(21,52,214,.12)}.op-cote h2:first-child{margin-top:0}
.op-apercu{background:#1534d6;color:#fff;border-radius:16px;padding:22px;overflow-wrap:anywhere}
.op-apercu h3{margin:0 0 6px;font-size:1.25rem;font-weight:600}.op-apercu p{margin:0 0 8px;font-size:1rem;color:#e4e9ff}.op-apercu p:last-child{margin:0}
.op-manque{list-style:none;margin:0;padding:0;display:grid;gap:.5rem}
.op-manque button{width:100%;min-height:3rem;text-align:left;padding:.6875rem 1rem;border:1px solid #b9c6ff;border-radius:.75rem;background:#f3f6ff;color:#1230b8;font:inherit;font-size:1rem;cursor:pointer}
.op-manque button:hover{border-color:#1534d6;background:#e8edff}
.op-etat-lecture{margin:.5rem 0 0;min-height:1.5em;font-weight:600;color:#14703f}
.op-fichier{display:flex;flex-wrap:wrap;align-items:center;gap:.625rem 1.125rem;position:relative}
.op-fichier input{position:absolute;width:1px;height:1px;opacity:0}.op-fichier span{color:#4d5570}
.op-b2,.op-btn{display:inline-flex;align-items:center;justify-content:center;min-height:3.25rem;padding:0 1.625rem;border-radius:.625rem;font:inherit;font-weight:600;text-align:center;text-decoration:none;cursor:pointer}
.op-b2,.op-btn-2{background:#fff;border:1.5px solid #1534d6;color:#1534d6}
.op-btn{border:0;background:#1534d6;color:#fff}.op-btn:hover{background:#0f28ad}.op-btn-2,.op-btn-2:hover{background:#fff;border:1.5px solid #1534d6;color:#1534d6}
.op-btn-g{width:100%;min-height:3.75rem;margin-top:.875rem;font-size:1.1875rem}.op-btn:disabled{opacity:.6}
.op-btn:focus-visible,.op-manque button:focus-visible,.op-plus summary:focus-visible,.op-fichier:focus-within .op-b2{outline:3px solid #8ea0ff;outline-offset:2px}
.op-c{display:flex;flex-direction:column;gap:.4375rem;margin:0 0 1rem;font-size:.875rem;line-height:1.3;font-weight:600;color:#4a5568;flex:1}
.op-c input,.op-c select,.op-c textarea{font:inherit;font-size:1rem;font-weight:400;min-height:3rem;padding:.6875rem .875rem;border:1px solid #cfd4dc;border-radius:.625rem;background:#f3f6ff;color:#1a1a2c;width:100%}
.op-c textarea{resize:vertical;line-height:1.55}.op-c ::placeholder{color:#737b8c}
.op-c select{appearance:none;padding-right:2.5rem;background:#f3f6ff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%234a5568' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E") no-repeat right 12px center/18px}
.op-c input:focus,.op-c select:focus,.op-c textarea:focus{outline:3px solid #cbd6ff;border-color:#1534d6}
.op-c .lu{border-color:#8fc7a6;background-color:#f5fbf7}
.op-ligne{display:flex;gap:0 1.5rem;flex-wrap:wrap}.op-ligne>.op-c{min-width:min(16.25rem,100%)}
.op-plus{margin:.625rem 0 1.125rem}.op-plus summary{cursor:pointer;font-weight:600;padding:.875rem 0;color:#1534d6}
.op-actions{display:flex;flex-wrap:wrap;gap:.625rem}
.op-f{font-weight:400;color:#5b6380}.op-e{color:#b42318;font-weight:500;font-size:.9375rem}
.op-err{background:#fef3f2;color:#b42318;border-radius:.875rem;padding:.875rem 1.125rem}
.op-ok p{margin:0 0 .875rem}.op-lien{word-break:break-all;font-weight:600}
.op-case{display:flex;gap:.75rem;align-items:flex-start;margin:.375rem 0 .75rem}.op-case input{width:1.375rem;height:1.375rem;flex:none;margin:.125rem 0 0;accent-color:#1534d6}
.op-petit{font-size:1rem;color:#4d5570;margin:.5rem 0 1.125rem}
.op-piege{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}
.op-fiches{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(18.75rem,100%),1fr));gap:1.125rem}
.op-fiche{background:#fff;border-radius:1.125rem;padding:1.5rem;box-shadow:0 0 0 1px #dfe6ff,0 14px 36px rgba(21,52,214,.08)}
.op-fiche h3{margin:0 0 .375rem;font-size:1.2rem;font-weight:600}.op-fiche p{margin:0 0 .625rem;color:#4d5570}
.op-tag{display:inline-block;padding:.25rem .75rem;border-radius:6.1875rem;background:#e8edff;color:#1230b8;font-size:.9375rem;margin:0 .375rem .375rem 0}
.op-apercu .op-tag{background:#fff}
.op-etat{font-weight:600;color:#065f46}
@media (max-width:900px){.op-grille{grid-template-columns:minmax(0,1fr)}.op-cote{position:static}}
@media (max-width:640px){.op-b2{width:100%}.op-form,.op-cote{border-radius:1.125rem}.op::before{height:26.875rem}}
 /* Publier une offre : mêmes cartes, titres et boutons que le formulaire de CV (demande du 27/12/2026) */
.op-form{display:grid;gap:1.125rem;padding:0;background:none;box-shadow:none;border-radius:0}
.op-sec{background:#fff;border-radius:.875rem;padding:clamp(1.125rem,2.2vw,1.875rem);box-shadow:0 0 0 1px #dfe6ff,0 14px 36px rgba(21,52,214,.08)}
.op-sec h2{margin:0;font-size:1.1875rem;line-height:1.3}
.op-sec .op-aide{padding-bottom:.875rem;margin:.1875rem 0 1.125rem;border-bottom:1px solid #e6eaf5;font-size:.875rem;color:#5b6380}
.op-sec>.op-c:last-child{margin-bottom:0}.op-sec>.op-ligne:last-child{margin-bottom:-1rem}
.op-choix{display:flex;align-items:center;gap:.75rem;width:100%;min-height:3.75rem;padding:.5rem 1rem .5rem .75rem;border:1.5px solid #1534d6;border-radius:.625rem;background:#fff;color:#1230b8;font-size:1rem;font-weight:600;cursor:pointer}
.op-choix:hover{background:#f3f6ff}.op-choix i{flex:none;display:grid;place-items:center;width:2.375rem;height:2.375rem;border-radius:.5rem;background:#e8edff}
.op-choix svg{width:1.25rem;height:1.25rem;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none}.op-choix b{flex:1;font-weight:600}
.op-fichier:focus-within .op-choix{outline:3px solid #8ea0ff;outline-offset:2px}.op-fichier>span{font-size:.875rem;margin-bottom:.875rem}
.op-plus{margin:0}.op-plus summary{padding:0;font-size:1.1875rem;color:#12100e;list-style:none;display:flex;align-items:center;justify-content:space-between;gap:.75rem}
.op-plus summary::-webkit-details-marker{display:none}
.op-plus summary::after{content:"";flex:none;width:2.125rem;height:2.125rem;border:1px solid #dfe4f0;border-radius:.5625rem;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2312100e' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E") no-repeat center/18px;transition:transform .2s}
.op-plus[open] summary::after{transform:rotate(180deg)}
.op-case{font-size:.9375rem;line-height:1.5}
.op-cote h2{font-size:1.1875rem}
@media(max-width:640px){.op-sec{padding:1.125rem 1rem}}
</style>
