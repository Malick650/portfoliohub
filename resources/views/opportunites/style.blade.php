<style>
*{box-sizing:border-box}
body{margin:0;background:#f6f7fb;color:#1f2430;font-family:var(--font-body,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif);font-size:15px;line-height:1.5}
.op{max-width:760px;margin:0 auto;padding:28px 18px 60px}
.op-marque{display:inline-block;margin-bottom:18px;color:#1f4fff;font-weight:600;text-decoration:none}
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
@media (prefers-color-scheme:dark){body{background:#12141a;color:#e6e8ee}.op-form,.op-ok,.op-carte,.op-fiche{background:#1a1d25;border-color:#2c313c}
.op-c input,.op-c select,.op-c textarea{background:#12141a;border-color:#2c313c}.op-tag{background:#26304d;color:#dbe3ff}.op-intro,.op-fiche p{color:#a8aebb}}
</style>
