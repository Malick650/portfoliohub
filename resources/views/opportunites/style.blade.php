<style>
*{box-sizing:border-box}
body{margin:0;background:#f6f7fb;color:#1f2430;font-family:var(--font-body,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif);font-size:15px;line-height:1.5}
.op{max-width:760px;margin:0 auto;padding:28px 18px 60px}
.op-marque{display:inline-block;margin-bottom:18px;color:#1f4fff;font-weight:600;text-decoration:none}
.op-large{max-width:1080px}
.op-grille{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:20px;align-items:start}
.op-cote{position:sticky;top:20px}.op-cote h2:first-child{margin-top:0}
.op-form h2{margin-top:22px}
.op-apercu{background:#fff;border:1px solid #e5e7eb;border-left:4px solid #1f4fff;border-radius:12px;padding:16px;overflow-wrap:anywhere}
.op-apercu h3{margin:0 0 4px;font-size:1.05rem;font-weight:600}.op-apercu p{margin:0 0 8px;font-size:.88rem;color:#5b6170}.op-apercu p:last-child{margin:0}
.op-manque{list-style:none;margin:0;padding:0;display:grid;gap:6px}
.op-manque button{width:100%;min-height:44px;text-align:left;padding:9px 12px;border:1px solid #f0d9a8;border-radius:10px;background:#fffaf0;color:#6b4a00;font:inherit;font-size:.86rem;cursor:pointer}
.op-manque button:hover{border-color:#d9a637}
.op-etat-lecture{margin:-4px 0 0;min-height:1.4em;font-size:.86rem;font-weight:600;color:#14703f}
.op-fichier{display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px;position:relative}
.op-fichier input{position:absolute;width:1px;height:1px;opacity:0}
.op-b2{display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:0 18px;border:1.5px solid #173dff;border-radius:10px;color:#173dff;font-weight:600;cursor:pointer}
.op-fichier:focus-within .op-b2{outline:3px solid #173dff;outline-offset:2px}
.op-fichier span{font-size:.9rem;color:#5b6275}
@media (max-width:640px){.op-b2{width:100%}}
@media (prefers-color-scheme:dark){.op-b2{color:#9db0ff;border-color:#9db0ff}.op-fichier span{color:#aab0c0}}
.op-c .lu{border-color:#8fc7a6;background:#f5fbf7}
.op-plus{margin:6px 0 14px}.op-plus summary{cursor:pointer;font-weight:600;font-size:.9rem;padding:12px 0;color:#1f4fff}
.op-btn-g{width:100%;min-height:48px;margin-top:8px}.op-btn:disabled{opacity:.6}
.op-btn:focus-visible,.op-manque button:focus-visible,.op-plus summary:focus-visible{outline:3px solid #1f4fff66;outline-offset:2px}
.op-actions{display:flex;flex-wrap:wrap;gap:8px}
@media (max-width:860px){.op-grille{grid-template-columns:minmax(0,1fr)}.op-cote{position:static}.op-c input,.op-c select,.op-c textarea{font-size:16px;min-height:44px}}
.op h1{margin:0 0 6px;font-size:1.5rem;font-weight:600}
.op h2{margin:26px 0 10px;font-size:1.05rem;font-weight:600}
.op-intro{margin:0 0 20px;color:#5b6170}
.op-form,.op-ok,.op-carte{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:20px}
.op-c{display:flex;flex-direction:column;gap:5px;margin:0 0 14px;font-size:.88rem;font-weight:600;flex:1}
.op-c input,.op-c select,.op-c textarea{font:inherit;font-weight:400;font-size:.95rem;padding:9px 11px;border:1px solid #d9dce3;border-radius:9px;background:#fff;color:inherit;width:100%}
.op-c textarea{resize:vertical}
.op-c input:focus,.op-c select:focus,.op-c textarea:focus{outline:2px solid #1f4fff33;border-color:#1f4fff}
.op-ligne{display:flex;gap:14px;flex-wrap:wrap}.op-ligne>.op-c{min-width:200px}
.op-f{font-weight:400;color:#8a8f9c}
.op-e{color:#b42318;font-weight:500;font-size:.82rem}
.op-err{background:#fef3f2;color:#b42318;border-radius:10px;padding:10px 14px}
.op-ok p{margin:0 0 10px}.op-lien{word-break:break-all;font-weight:600}
.op-case{display:flex;gap:8px;align-items:flex-start;font-size:.88rem;margin:4px 0 8px}
.op-petit{font-size:.82rem;color:#6b7280;margin:6px 0 14px}
.op-btn{display:inline-block;padding:10px 20px;border:0;border-radius:10px;background:#1f4fff;color:#fff;font:inherit;font-weight:600;cursor:pointer;text-decoration:none}
.op-btn-2{background:transparent;color:#1f4fff;border:1px solid #1f4fff}
.op-piege{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}
.op-fiches{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px}
.op-fiche{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:14px;font-size:.88rem}
.op-fiche h3{margin:0 0 4px;font-size:.95rem;font-weight:600}.op-fiche p{margin:0 0 6px;color:#5b6170}
.op-tag{display:inline-block;padding:2px 8px;border-radius:999px;background:#eef2ff;color:#1f2a5a;font-size:.76rem;margin:0 4px 4px 0}
.op-etat{font-size:.8rem;font-weight:600;color:#065f46}
@media (prefers-color-scheme:dark){body{background:#12141a;color:#e6e8ee}.op-c .lu{background:#14231b!important;border-color:#2f6b48!important}.op-etat-lecture{color:#7fd3a3}.op-manque button{background:#2a2414;border-color:#5c4a1c;color:#f0d9a8}.op-err{background:#3a1c1a;color:#ffb4ab}.op-marque,.op-plus summary,.op-btn-2,.op-lien a{color:#8fa8ff}.op-e{color:#ffb4ab}.op-apercu p{color:#a8aebb}.op-apercu{background:#1a1d25;border-color:#2c313c #2c313c #2c313c #8fa8ff}.op-form,.op-ok,.op-carte,.op-fiche{background:#1a1d25;border-color:#2c313c}
.op-c input,.op-c select,.op-c textarea{background:#12141a;border-color:#2c313c}.op-tag{background:#26304d;color:#dbe3ff}.op-intro,.op-fiche p{color:#a8aebb}}
</style>
