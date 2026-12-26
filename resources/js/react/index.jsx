import { useEffect, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { subscribe, start, soon } from './live.js';

/** Appelle fn(data) quand l'empreinte du thème change (la première lecture sert de référence). */
function useTopic(topic, fn) {
  const last = useRef(null);
  const cb = useRef(fn);
  cb.current = fn;
  useEffect(() => subscribe([topic], (d) => {
    const v = d.v && d.v[topic];
    if (v === undefined) return;
    if (last.current === null) { last.current = v; return; }
    if (v !== last.current) { last.current = v; cb.current(d); }
  }), [topic]);
}

const fmtBadge = (n, max) => (n > max ? max + '+' : String(n));

/* ── Pastilles du menu et de la barre du haut + nom / abonnement affichés ── */
function Badges() {
  useEffect(() => subscribe(['plan'], (d) => {
    const b = d.badges || {};
    const nb = document.getElementById('notifBadge');
    if (nb) { nb.textContent = fmtBadge(b.total || 0, 99); nb.style.display = b.total > 0 ? '' : 'none'; }
    const sb = document.getElementById('supportBadgeSidebar');
    if (sb) { sb.textContent = fmtBadge(b.support || 0, 9); sb.style.display = b.support > 0 ? '' : 'none'; }
    if (d.user) {
      const n = document.querySelector('.s-user-name'); if (n && n.textContent !== d.user.name) n.textContent = d.user.name;
      const e = document.querySelector('.s-user-email'); if (e && e.textContent !== d.user.email) e.textContent = d.user.email;
      const p = document.querySelector('.plan-badge'); const t = '\u2726 ' + d.user.plan_name;
      if (p && p.textContent.trim() !== t) p.textContent = t;
    }
  }), []);
  return null;
}

/* ── Abonnement : le contenu se met à jour quand le plan change ── */
function PlanPage() {
  useTopic('plan', () => { if (window.PH_LIVE) window.PH_LIVE.swap(['.content'], { force: false }).catch(() => {}); });
  return null;
}

/* ── Éditeurs : cartes « Mes portfolios » / « Mes CV » + bandeaux de limite ──
   Lot C (12/12/2026) : un changement d'abonnement (fait dans un autre navigateur ou appareil) met aussi à jour les zones data-live
   de l'éditeur — dont les bandeaux de limite (cvLimitZone, pfLimitZone) — sans recharger la page. */
function Carousels() {
  const refresh = () => { if (window.PH_LIVE) window.PH_LIVE.refresh(); };
  useTopic('portfolios', refresh);
  useTopic('cv', refresh);
  useTopic('plan', refresh);
  return null;
}

/* ── Notifications : listes + compteurs ── */
function NotificationsPage() {
  useTopic('notifications', () => {
    if (!window.PH_LIVE) return;
    window.PH_LIVE.swap(['.summary-val', '.notif-tabs .tab-count', '.panel-header', '#list-notifs', '#list-visites', '#list-visites-cv'], { force: true }).catch(() => {});
  });
  return null;
}

/* ── Transactions : tableau, cartes mobiles, compteurs, détails ── */
function TransactionsPage() {
  useTopic('transactions', () => {
    fetch('/utilisateur/transactions', { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-PH-Live': '1', Accept: 'text/html' } })
      .then((r) => { if (!r.ok) throw 0; return r.text(); })
      .then((html) => {
        const doc = new DOMParser().parseFromString(html, 'text/html');
        ['#txTableBody', '#mobileList', '#cnt-all', '#cnt-portfolio', '#cnt-cv', '#cnt-abonnement'].forEach((sel) => {
          const o = document.querySelector(sel), n = doc.querySelector(sel);
          if (o && n && o.innerHTML !== n.innerHTML) o.innerHTML = n.innerHTML;
        });
        const m = html.match(/const TX_DATA = (\[[\s\S]*?\]);\s*\n/);
        if (m && typeof TX_DATA !== 'undefined') { // eslint-disable-line no-undef
          try { const arr = JSON.parse(m[1]); TX_DATA.splice(0, TX_DATA.length, ...arr); } catch (e) { /* conservé */ } // eslint-disable-line no-undef
        }
        if (typeof window.filterTx === 'function') window.filterTx();
      })
      .catch(() => {});
  });
  return null;
}

/* ── Tableau de bord : rendu React complet des blocs chiffrés ── */
const Ico = ({ d, children }) => (
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">{d ? <path d={d} /> : children}</svg>
);
const IcoMonitor = () => <Ico><rect x="2" y="3" width="20" height="14" rx="2" /><path d="M8 21h8M12 17v4" /></Ico>;
const IcoDoc = () => <Ico><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z" /><polyline points="14 2 14 8 20 8" /><line x1="16" y1="13" x2="8" y2="13" /><line x1="16" y1="17" x2="8" y2="17" /></Ico>;
const IcoPlus = () => <Ico><line x1="12" y1="5" x2="12" y2="19" /><line x1="5" y1="12" x2="19" y2="12" /></Ico>;
const IcoShield = () => <Ico d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />;
const IcoCal = () => <Ico><rect x="3" y="4" width="18" height="18" rx="2" /><line x1="16" y1="2" x2="16" y2="6" /><line x1="8" y1="2" x2="8" y2="6" /><line x1="3" y1="10" x2="21" y2="10" /></Ico>;

const plural = (n, w) => w + (n > 1 ? 's' : '');

function Dashboard({ init }) {
  const [d, setD] = useState(init);
  const [ready, setReady] = useState(false);
  useEffect(() => { const t = setTimeout(() => setReady(true), 350); return () => clearTimeout(t); }, []);
  useEffect(() => subscribe(['dashboard'], (data) => { if (data.dashboard) setD(data.dashboard); }), []);

  const pf = d.nb_portfolios_total, cv = d.nb_cvs_total, left = d.jours_restants;
  const lm = d.nb_lettres_total || 0;
  const bar = (v) => (ready ? v : 0) + '%';
  return (
    <>
      {left !== null && left <= 7 && left > 0 && (
        <div className="plan-alert">
          <Ico><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" /><line x1="12" y1="9" x2="12" y2="13" /><line x1="12" y1="17" x2="12.01" y2="17" /></Ico>
          {' '}Votre abonnement <strong>{d.plan_name}</strong> expire dans <strong>{left} {plural(left, 'jour')}</strong>.{' '}
          <a href="/utilisateur/abonnement">Renouveler maintenant &rarr;</a>
        </div>
      )}

      <div className="stats-row">
        <div className="stat-card purple">
          <div className="stat-card-inner">
            <div className="stat-icon"><IcoMonitor /></div>
            <div className="stat-content">
              <div className="stat-value" id="statPortfolios">{pf}<span className="unit"> {plural(pf, 'portfolio')}</span></div>
              <div className="stat-label">Total portfolios</div>
            </div>
          </div>
          <div className="stat-bar"><div className="stat-bar-fill" style={{ width: bar(Math.min(100, pf * 20)) }} /></div>
        </div>
        <div className="stat-card orange">
          <div className="stat-card-inner">
            <div className="stat-icon"><IcoDoc /></div>
            <div className="stat-content">
              <div className="stat-value" id="statCV">{cv}<span className="unit"> CV</span></div>
              <div className="stat-label">Total CV</div>
            </div>
          </div>
          <div className="stat-bar"><div className="stat-bar-fill" style={{ width: bar(cv > 0 ? Math.min(100, cv * 20) : 5) }} /></div>
        </div>
        <div className="stat-card purple">
          <div className="stat-card-inner">
            <div className="stat-icon"><IcoDoc /></div>
            <div className="stat-content">
              <div className="stat-value" id="statLettres">{lm}<span className="unit"> {plural(lm, 'lettre')}</span></div>
              <div className="stat-label">Lettres de motivation</div>
            </div>
          </div>
          <div className="stat-bar"><div className="stat-bar-fill" style={{ width: bar(Math.min(100, lm * 20)) }} /></div>
        </div>
      </div>

      <div className="create-cta-row">
        <a href="/utilisateur/portfolios" className="create-cta-card purple">
          <div className="create-cta-icon"><IcoPlus /></div>
          <div className="create-cta-text"><h4>Créer un portfolio</h4><p>Démarrez un nouveau portfolio professionnel</p></div>
        </a>
        <a href="/utilisateur/cv?nouveau=1" className="create-cta-card purple">
          <div className="create-cta-icon"><IcoPlus /></div>
          <div className="create-cta-text"><h4>Créer un CV</h4><p>Démarrez un nouveau CV professionnel</p></div>
        </a>
        <a href="/utilisateur/portfolios" className="create-cta-card outline">
          <div className="create-cta-icon"><IcoMonitor /></div>
          <div className="create-cta-text"><h4>Voir mes portfolios</h4><p>{pf} {plural(pf, 'portfolio')} au total</p></div>
        </a>
        <a href="/utilisateur/cv" className="create-cta-card outline">
          <div className="create-cta-icon"><Ico><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z" /><polyline points="14 2 14 8 20 8" /></Ico></div>
          <div className="create-cta-text"><h4>Voir mes CV</h4><p>{cv} CV au total</p></div>
        </a>
      </div>

      <div className="plan-info-row">
        <div className="plan-info-item"><IcoShield /> Plan : <strong>{d.plan_name}</strong></div>
        <div className="plan-info-sep" />
        <div className="plan-info-item"><IcoMonitor /> Portfolios : <strong>{d.nb_portfolios_max === 0 ? 'Illimités' : d.nb_portfolios + ' / ' + d.nb_portfolios_max}</strong></div>
        {left !== null && (<>
          <div className="plan-info-sep" />
          <div className="plan-info-item"><IcoCal /> Expire dans : <strong>{left} {plural(left, 'jour')}</strong></div>
        </>)}
        <div style={{ marginLeft: 'auto' }}><a href="/utilisateur/abonnement" className="btn-sm outline">Gérer mon plan &rarr;</a></div>
      </div>
    </>
  );
}

function mount(node, el) { createRoot(node).render(el); }

function boot() {
  if (window.__PH_REACT_BOOTED || !window.__PH_AUTH) return;
  window.__PH_REACT_BOOTED = true;
  const path = location.pathname.replace(/\/+$/, '');
  const host = document.createElement('div');
  host.id = 'ph-react-root'; host.style.display = 'none';
  document.body.appendChild(host);

  const parts = [<Badges key="b" />];
  if (path === '/utilisateur/abonnement') parts.push(<PlanPage key="p" />);
  if (path === '/utilisateur/notifications') parts.push(<NotificationsPage key="n" />);
  if (path === '/utilisateur/transactions') parts.push(<TransactionsPage key="t" />);
  if (path === '/utilisateur/portfolios' || /^\/utilisateur\/portfolios\/\d+\/edit$/.test(path) || path === '/utilisateur/cv' || /^\/utilisateur\/cv\/\d+\/edit$/.test(path)) parts.push(<Carousels key="c" />);
  mount(host, <>{parts}</>);

  const dash = document.getElementById('ph-react-dashboard');
  if (dash) {
    let init = null;
    try { init = JSON.parse(document.getElementById('ph-dash-init').textContent); } catch (e) { /* récupéré au premier cycle */ }
    if (init) {
      mount(dash, <Dashboard init={init} />);
      subscribe(['dashboard'], () => {});
    }
  }
  start(8000);
  window.PH_REACT = { refresh: () => soon(0) };
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
