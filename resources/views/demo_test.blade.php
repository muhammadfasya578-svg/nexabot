
<h2 class="sr-only">NexaBot AI interactive simulation demo — compare Basic, Pro, and Business automation packages with live WhatsApp chat and workflow visualization</h2>

<style>
:root {
  --green: #16a34a;
  --green-light: #f0fdf4;
  --green-border: #dcfce7;
  --green-mid: #22c55e;
  --slate-50: #f8fafc;
  --slate-100: #f1f5f9;
  --slate-200: #e2e8f0;
  --slate-400: #94a3b8;
  --slate-500: #64748b;
  --slate-600: #475569;
  --slate-700: #334155;
  --slate-800: #1e293b;
}
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: var(--font-sans); background: transparent; }

.demo-wrap { padding: 1rem 0; }

.pkg-selector { display: flex; justify-content: center; gap: 6px; margin-bottom: 1.5rem; }
.pkg-btn {
  padding: 8px 20px; border-radius: 999px; font-size: 12px; font-weight: 500;
  border: 1px solid var(--color-border-secondary); background: var(--color-background-primary);
  color: var(--color-text-secondary); cursor: pointer; transition: all 0.2s;
}
.pkg-btn.active { background: var(--green); color: #fff; border-color: var(--green); }
.pkg-btn:hover:not(.active) { color: var(--green); border-color: var(--green); }

.feat-row { display: flex; gap: 6px; justify-content: center; flex-wrap: wrap; margin-bottom: 1.5rem; min-height: 36px; }
.feat-btn {
  padding: 6px 14px; border-radius: 999px; font-size: 11px; font-weight: 500;
  border: 1px solid var(--color-border-tertiary); background: var(--color-background-secondary);
  color: var(--color-text-secondary); cursor: pointer; transition: all 0.2s;
}
.feat-btn.active { background: #e8faf0; color: var(--green); border-color: #a7f3d0; }

.workspace { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
@media (max-width: 580px) { .workspace { grid-template-columns: 1fr; } }

.phone-wrap { display: flex; flex-direction: column; align-items: center; }
.phone {
  width: 240px; border-radius: 28px; border: 8px solid var(--color-border-secondary);
  background: var(--color-background-primary); overflow: hidden;
  display: flex; flex-direction: column; height: 420px;
}
.phone-header {
  background: var(--color-background-primary); padding: 10px 12px;
  border-bottom: 0.5px solid var(--color-border-tertiary);
  display: flex; align-items: center; gap: 8px; flex-shrink: 0;
}
.phone-avatar {
  width: 32px; height: 32px; border-radius: 50%;
  background: #e8faf0; display: flex; align-items: center; justify-content: center;
  font-size: 10px; font-weight: 500; color: var(--green); flex-shrink: 0;
  border: 1px solid #a7f3d0;
}
.phone-name { font-size: 11px; font-weight: 500; color: var(--color-text-primary); line-height: 1.2; }
.phone-status { font-size: 9px; color: var(--green); }
.chat-area { flex: 1; overflow-y: auto; padding: 10px 8px; display: flex; flex-direction: column; gap: 8px; background: var(--color-background-secondary); }
.bubble {
  max-width: 85%; padding: 7px 10px; border-radius: 12px; font-size: 10px; line-height: 1.4;
  opacity: 0; transform: translateY(4px); animation: fadeUp 0.3s ease forwards;
}
@keyframes fadeUp { to { opacity: 1; transform: translateY(0); } }
.bubble.out { background: var(--green); color: #fff; align-self: flex-end; border-bottom-right-radius: 3px; }
.bubble.in { background: var(--color-background-primary); color: var(--color-text-primary); align-self: flex-start; border-bottom-left-radius: 3px; border: 0.5px solid var(--color-border-tertiary); }
.bubble.sys { background: #e8faf0; color: var(--green); align-self: center; font-size: 9px; border-radius: 8px; text-align: center; border: 0.5px solid #a7f3d0; }
.typing { display: flex; gap: 3px; align-items: center; padding: 7px 10px; background: var(--color-background-primary); border-radius: 12px; border-bottom-left-radius: 3px; border: 0.5px solid var(--color-border-tertiary); align-self: flex-start; }
.typing span { width: 5px; height: 5px; border-radius: 50%; background: var(--green); animation: bounce 1.2s infinite; }
.typing span:nth-child(2) { animation-delay: 0.2s; }
.typing span:nth-child(3) { animation-delay: 0.4s; }
@keyframes bounce { 0%,60%,100% { transform: translateY(0); } 30% { transform: translateY(-4px); } }
.phone-bar { padding: 8px 10px; border-top: 0.5px solid var(--color-border-tertiary); display: flex; gap: 6px; flex-shrink: 0; background: var(--color-background-primary); }
.phone-input { flex: 1; background: var(--color-background-secondary); border: none; border-radius: 999px; padding: 5px 10px; font-size: 9px; color: var(--color-text-tertiary); }
.phone-send { width: 24px; height: 24px; border-radius: 50%; background: var(--green); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.phone-send i { font-size: 12px; color: #fff; }

.flow-panel {
  background: var(--color-background-primary); border: 0.5px solid var(--color-border-tertiary);
  border-radius: var(--border-radius-lg); padding: 16px; display: flex; flex-direction: column; gap: 0;
}
.flow-header { display: flex; align-items: center; justify-content: space-between; padding-bottom: 12px; border-bottom: 0.5px solid var(--color-border-tertiary); margin-bottom: 14px; }
.flow-title { font-size: 12px; font-weight: 500; color: var(--color-text-primary); display: flex; align-items: center; gap: 6px; }
.flow-badge { font-size: 9px; background: #e8faf0; color: var(--green); border: 0.5px solid #a7f3d0; padding: 3px 8px; border-radius: 999px; font-weight: 500; }

.node-list { display: flex; flex-direction: column; align-items: center; gap: 0; flex: 1; }
.flow-node {
  width: 100%; border-radius: 10px; border: 0.5px solid var(--color-border-tertiary);
  background: var(--color-background-primary); padding: 9px 11px;
  display: flex; align-items: center; gap: 9px; transition: all 0.3s; position: relative;
}
.flow-node.locked { opacity: 0.35; filter: grayscale(80%); }
.flow-node.active { border-color: #a7f3d0; background: #f8fffe; }
.node-icon {
  width: 32px; height: 32px; border-radius: 8px; background: #e8faf0; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center; border: 0.5px solid #a7f3d0;
}
.node-icon i { font-size: 16px; color: var(--green); }
.node-label { font-size: 8px; text-transform: uppercase; letter-spacing: 0.08em; color: var(--color-text-tertiary); font-weight: 500; }
.node-name { font-size: 11px; font-weight: 500; color: var(--color-text-primary); line-height: 1.2; margin-top: 1px; }
.node-desc { font-size: 9px; color: var(--color-text-secondary); margin-top: 1px; }
.node-desc.active-desc { color: var(--green); }
.lock-icon { margin-left: auto; flex-shrink: 0; }
.lock-icon i { font-size: 12px; color: var(--color-text-tertiary); }

.connector { width: 2px; height: 20px; background: var(--color-border-tertiary); position: relative; margin: 0 auto; flex-shrink: 0; }
.connector::after {
  content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 0%;
  background: var(--green); transition: height 0.4s ease;
}
.connector.lit::after { height: 100%; }

.stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 16px; }
.stat-card {
  background: var(--color-background-secondary); border-radius: var(--border-radius-md);
  padding: 10px 12px;
}
.stat-label { font-size: 9px; color: var(--color-text-secondary); font-weight: 500; text-transform: uppercase; letter-spacing: 0.07em; margin-bottom: 4px; }
.stat-val { font-size: 18px; font-weight: 500; color: var(--color-text-primary); line-height: 1; }
.stat-sub { font-size: 9px; color: var(--green); margin-top: 3px; }

.log-feed {
  background: var(--color-background-secondary); border-radius: var(--border-radius-md);
  padding: 10px 12px; margin-top: 16px; height: 80px; overflow-y: auto;
}
.log-line { font-family: var(--font-mono); font-size: 9px; color: var(--color-text-secondary); padding: 2px 0; border-bottom: 0.5px solid var(--color-border-tertiary); }
.log-line.trigger { color: var(--green); }
.log-line.status { color: #d97706; }
.log-line.system { color: var(--color-text-tertiary); }

.progress-bar-wrap { margin-top: 10px; display: none; }
.progress-bar-wrap.show { display: block; }
.progress-label { font-size: 9px; color: var(--color-text-secondary); margin-bottom: 4px; display: flex; justify-content: space-between; }
.progress-track { height: 6px; background: var(--color-border-tertiary); border-radius: 999px; overflow: hidden; }
.progress-fill { height: 100%; background: var(--green); border-radius: 999px; width: 0%; transition: width 0.5s ease; }

.sheet-table { width: 100%; border-collapse: collapse; font-size: 9px; margin-top: 10px; display: none; }
.sheet-table.show { display: table; }
.sheet-table th { background: #e8faf0; color: var(--green); padding: 4px 8px; text-align: left; font-weight: 500; font-size: 8px; }
.sheet-table td { padding: 4px 8px; border-bottom: 0.5px solid var(--color-border-tertiary); color: var(--color-text-secondary); }
.sheet-table tr.new-row td { background: #f0fff6; color: var(--green); animation: fadeUp 0.4s ease; }
</style>

<div class="demo-wrap">
  <div class="pkg-selector">
    <button class="pkg-btn active" onclick="setPkg('basic')">Basic</button>
    <button class="pkg-btn" onclick="setPkg('pro')">Pro</button>
    <button class="pkg-btn" onclick="setPkg('business')">Business</button>
  </div>

  <div class="feat-row" id="feat-row"></div>

  <div class="workspace">
    <div class="phone-wrap">
      <div class="phone">
        <div class="phone-header">
          <div class="phone-avatar">NB</div>
          <div>
            <div class="phone-name">NexaBot AI</div>
            <div class="phone-status">online</div>
          </div>
        </div>
        <div class="chat-area" id="chat-area"></div>
        <div class="phone-bar">
          <div class="phone-input">Tulis pesan...</div>
          <div class="phone-send"><i class="ti ti-send" aria-hidden="true"></i></div>
        </div>
      </div>

      <div class="stats-grid" id="stats-grid"></div>

      <div class="progress-bar-wrap" id="progress-wrap">
        <div class="progress-label"><span>Broadcast Progress</span><span id="progress-count">0 / 1000</span></div>
        <div class="progress-track"><div class="progress-fill" id="progress-fill"></div></div>
      </div>

      <table class="sheet-table" id="sheet-table">
        <thead><tr><th>Nama</th><th>No WA</th><th>Intent</th><th>Status</th></tr></thead>
        <tbody id="sheet-body"></tbody>
      </table>
    </div>

    <div>
      <div class="flow-panel">
        <div class="flow-header">
          <div class="flow-title">
            <i class="ti ti-git-branch" style="font-size:14px;color:var(--green)" aria-hidden="true"></i>
            Workflow Studio
          </div>
          <span class="flow-badge" id="flow-badge">Basic</span>
        </div>
        <div class="node-list" id="node-list"></div>
        <div class="log-feed" id="log-feed"></div>
      </div>
    </div>
  </div>
</div>

<script>
const DATA = {
  basic: {
    badge: 'Basic Active',
    features: [
      {
        id: 'autoreply', label: 'Auto Reply',
        chat: [
          {s:'out', t:'Halo kak, produk ready?'},
          {s:'in', t:'Halo 👋 Produk masih tersedia kak. Mau dibantu pilih paket terbaik?'}
        ],
        nodes: [
          {id:'trigger', icon:'ti-message', label:'Trigger', name:'Customer Message', desc:'WA Chat Inbound', active:true},
          {id:'autoreply', icon:'ti-bolt', label:'Action', name:'Auto Reply', desc:'Template sent', active:true},
          {id:'ai', icon:'ti-robot', label:'AI Core', name:'AI Classifier', desc:'Locked (upgrade)', active:false},
          {id:'sheet', icon:'ti-table', label:'Database', name:'Sheet Sync', desc:'Locked (upgrade)', active:false},
          {id:'followup', icon:'ti-send', label:'Campaign', name:'Follow Up', desc:'Locked (upgrade)', active:false},
        ],
        conns: [true, false, false, false],
        stats: [{l:'Response', v:'2.1s', s:'Instant'},{l:'Handled', v:'1', s:'This session'},{l:'Automation', v:'25%', s:'Basic mode'}],
        logs: ['BOOT: Basic sandbox active.','TRIGGER: WA message from +62852****01','ACTION: Static reply template dispatched.','STATUS: Done in 2.1s.']
      },
      {
        id: 'keyword', label: 'Keyword Response',
        chat: [
          {s:'out', t:'Harga paket Pro berapa?'},
          {s:'in', t:'Paket Pro tersedia mulai Rp149.000/bulan kak! Ada fitur AI Reply + Follow Up otomatis.'}
        ],
        nodes: [
          {id:'trigger', icon:'ti-message', label:'Trigger', name:'Customer Message', desc:'WA Chat Inbound', active:true},
          {id:'keyword', icon:'ti-search', label:'Detector', name:'Keyword Detection', desc:'"harga" detected', active:true},
          {id:'autoreply', icon:'ti-bolt', label:'Action', name:'AI Reply', desc:'Price reply sent', active:true},
          {id:'sheet', icon:'ti-table', label:'Database', name:'Sheet Sync', desc:'Locked (upgrade)', active:false},
          {id:'followup', icon:'ti-send', label:'Campaign', name:'Follow Up', desc:'Locked (upgrade)', active:false},
        ],
        conns: [true, true, false, false],
        stats: [{l:'Keyword', v:'"harga"', s:'Matched'},{l:'Latency', v:'1.8s', s:'Fast'},{l:'Mode', v:'Keyword', s:'Rule-based'}],
        logs: ['BOOT: Basic sandbox active.','TRIGGER: WA message from +62811****22','CLASSIFIER: Keyword "harga" matched at 100%.','ACTION: Price reply template dispatched.','STATUS: Done in 1.8s.']
      }
    ]
  },
  pro: {
    badge: 'Pro Active',
    features: [
      {
        id: 'followup', label: 'Follow Up',
        chat: [
          {s:'sys', t:'User tidak membalas selama 1 jam'},
          {s:'in', t:'Halo kak 👋 Masih tertarik dengan paket NexaBot AI? Kami siap bantu kamu setup hari ini!'},
          {s:'sys', t:'Follow-up scheduled — delivered'}
        ],
        nodes: [
          {id:'trigger', icon:'ti-message', label:'Trigger', name:'Customer Inactivity', desc:'No reply > 60 min', active:true},
          {id:'delay', icon:'ti-clock', label:'Delay', name:'Timer Scheduler', desc:'60 min elapsed', active:true},
          {id:'ai', icon:'ti-robot', label:'AI Core', name:'AI Follow Up', desc:'Contextual message', active:true},
          {id:'sheet', icon:'ti-table', label:'Database', name:'Sheet Sync', desc:'Locked (upgrade)', active:false},
          {id:'admin', icon:'ti-bell', label:'Routing', name:'Admin Alert', desc:'Reminder sent', active:true},
        ],
        conns: [true, true, false, true],
        stats: [{l:'Follow Ups', v:'4', s:'Today'},{l:'Delivery', v:'100%', s:'Success'},{l:'Open Rate', v:'68%', s:'Good'}],
        logs: ['BOOT: Pro scheduler active.','TRIGGER: No reply from +62877****99 (60 min).','SCHEDULER: Delay job completed.','AI: Generated contextual follow-up.','ACTION: WA message dispatched.','STATUS: Done in 0.8s.']
      },
      {
        id: 'order', label: 'Order Notification',
        chat: [
          {s:'out', t:'Saya mau order paket Pro'},
          {s:'in', t:'Baik kak, pesanan sedang diproses. Tim kami akan segera konfirmasi dalam 5 menit.'},
          {s:'sys', t:'Admin notified: New Order from +62877****99'}
        ],
        nodes: [
          {id:'trigger', icon:'ti-message', label:'Trigger', name:'Order Intent', desc:'"order" detected', active:true},
          {id:'ai', icon:'ti-robot', label:'AI Core', name:'AI Classifier', desc:'Intent: buy (94%)', active:true},
          {id:'reply', icon:'ti-bolt', label:'Action', name:'Confirm Reply', desc:'Order ack sent', active:true},
          {id:'sheet', icon:'ti-table', label:'Database', name:'Sheet Sync', desc:'Locked (upgrade)', active:false},
          {id:'admin', icon:'ti-bell', label:'Routing', name:'Admin Notification', desc:'Telegram alert sent', active:true},
        ],
        conns: [true, true, false, true],
        stats: [{l:'Orders', v:'12', s:'This week'},{l:'Notif', v:'100%', s:'Delivered'},{l:'Latency', v:'0.8s', s:'Fast'}],
        logs: ['BOOT: Pro engine active.','TRIGGER: Order intent from +62877****99.','AI: Classified intent "purchase" (94%).','ACTION: Order confirmation sent to customer.','WEBHOOK: Telegram admin notification dispatched.','STATUS: Done in 0.8s.']
      },
      {
        id: 'aireply', label: 'AI Reply',
        chat: [
          {s:'out', t:'Paket yang cocok untuk kampus apa ya?'},
          {s:'in', t:'Untuk kebutuhan kampus kak, kami sarankan paket Business karena memiliki dashboard monitoring, broadcast massal, dan integrasi Google Sheets yang lengkap.'}
        ],
        nodes: [
          {id:'trigger', icon:'ti-message', label:'Trigger', name:'Customer Message', desc:'WA Chat Inbound', active:true},
          {id:'ai', icon:'ti-robot', label:'AI Brain', name:'AI Reply Engine', desc:'Intent: edu_query (91%)', active:true},
          {id:'smart', icon:'ti-sparkles', label:'Generator', name:'Smart Response', desc:'Context-aware reply', active:true},
          {id:'sheet', icon:'ti-table', label:'Database', name:'Sheet Sync', desc:'Locked (upgrade)', active:false},
          {id:'followup', icon:'ti-send', label:'Campaign', name:'Follow Up', desc:'Auto-scheduled', active:true},
        ],
        conns: [true, true, false, true],
        stats: [{l:'AI Model', v:'v1', s:'Pro tier'},{l:'Confidence', v:'91%', s:'High'},{l:'Latency', v:'0.8s', s:'Fast'}],
        logs: ['BOOT: Pro AI engine online.','TRIGGER: Inbound from +62821****55.','AI: Intent "edu_recommendation" (91%).','GEN: Smart reply generated (context-aware).','ACTION: Reply dispatched to customer.','STATUS: Done in 0.8s.']
      }
    ]
  },
  business: {
    badge: 'Business Active',
    features: [
      {
        id: 'broadcast', label: 'Broadcast WA',
        chat: [
          {s:'sys', t:'Broadcast engine started — 1,000 contacts'},
          {s:'in', t:'Halo kak! Promo terbaru NexaBot AI sudah tersedia. Dapatkan diskon 30% hari ini!'},
          {s:'sys', t:'Status: 1,000 / 1,000 terkirim'}
        ],
        nodes: [
          {id:'dashboard', icon:'ti-layout-dashboard', label:'Source', name:'Dashboard Trigger', desc:'Campaign launched', active:true},
          {id:'engine', icon:'ti-rocket', label:'Engine', name:'Broadcast Engine', desc:'1,000 contacts', active:true},
          {id:'wamulti', icon:'ti-message-dots', label:'Delivery', name:'WA Multi-Send', desc:'Sending in progress', active:true},
          {id:'sheet', icon:'ti-table', label:'Database', name:'Delivery Log', desc:'All logged to sheet', active:true},
          {id:'admin', icon:'ti-bell', label:'Report', name:'Admin Report', desc:'Summary sent', active:true},
        ],
        conns: [true, true, true, true],
        showProgress: true,
        stats: [{l:'Sent', v:'1,000', s:'All delivered'},{l:'Rate', v:'100%', s:'Success'},{l:'Time', v:'0.3s', s:'Per message'}],
        logs: ['BOOT: Business broadcast engine online.','CAMPAIGN: 1,000 contacts loaded.','ENGINE: Batch processing started.','SHEETS: Delivery log syncing...','STATUS: All 1,000 messages delivered.']
      },
      {
        id: 'sheets', label: 'Google Sheets',
        chat: [
          {s:'out', t:'Saya tertarik dengan paket Business'},
          {s:'in', t:'Mantap kak! Data kamu sudah kami catat. Tim sales akan follow up dalam 30 menit.'},
          {s:'sys', t:'Lead saved to Google Sheets — Row 413'}
        ],
        nodes: [
          {id:'trigger', icon:'ti-message', label:'Trigger', name:'Customer Message', desc:'Intent: buy (98%)', active:true},
          {id:'ai', icon:'ti-robot', label:'AI Core', name:'AI Classifier', desc:'Business intent', active:true},
          {id:'sheet', icon:'ti-table', label:'Database', name:'Google Sheets API', desc:'Row inserted', active:true},
          {id:'admin', icon:'ti-bell', label:'Routing', name:'Lead Assignment', desc:'Assigned to Team A', active:true},
          {id:'followup', icon:'ti-send', label:'Campaign', name:'Follow Up', desc:'Scheduled 30 min', active:true},
        ],
        conns: [true, true, true, true],
        showSheet: true,
        stats: [{l:'Leads', v:'413', s:'Total saved'},{l:'Sync', v:'Real-time', s:'Active'},{l:'Latency', v:'0.3s', s:'Ultra fast'}],
        logs: ['BOOT: Business full-stack active.','TRIGGER: High-value lead from +62899****99.','AI: Purchase intent (98% confidence).','SHEETS_API: Row 413 inserted OK.','ROUTING: Lead assigned to Team A.','STATUS: Done in 0.3s.']
      },
      {
        id: 'multiadmin', label: 'Multi Admin',
        chat: [
          {s:'sys', t:'New lead — auto assigned to Team C'},
          {s:'sys', t:'Admin A: Lead baru masuk dari +62899****'},
          {s:'sys', t:'Admin B: Ditugaskan ke Anda — follow up sekarang'},
          {s:'in', t:'Halo kak! Saya dari tim NexaBot, ada yang bisa saya bantu?'}
        ],
        nodes: [
          {id:'trigger', icon:'ti-message', label:'Trigger', name:'Customer Message', desc:'WA Chat Inbound', active:true},
          {id:'ai', icon:'ti-robot', label:'AI Core', name:'AI Classifier', desc:'Context analyzed', active:true},
          {id:'router', icon:'ti-git-fork', label:'Router', name:'Admin Distributor', desc:'Load balanced', active:true},
          {id:'sheet', icon:'ti-table', label:'Database', name:'CRM Sync', desc:'Lead logged', active:true},
          {id:'admin', icon:'ti-users', label:'Multi-Admin', name:'Team Dispatch', desc:'3 admins active', active:true},
        ],
        conns: [true, true, true, true],
        stats: [{l:'Admins', v:'3', s:'Active now'},{l:'Queue', v:'0', s:'All handled'},{l:'Assign', v:'Auto', s:'Balanced'}],
        logs: ['BOOT: Multi-admin engine online.','TRIGGER: Inbound from +62899****99.','ROUTER: Load balancing — 3 admins.','DISPATCH: Assigned to Team C (Admin B).','CRM: Lead logged to dashboard.','STATUS: Done in 0.3s.']
      }
    ]
  }
};

let currentPkg = 'basic';
let currentFeat = null;
let progressInterval = null;

function setPkg(pkg) {
  currentPkg = pkg;
  document.querySelectorAll('.pkg-btn').forEach(b => b.classList.toggle('active', b.textContent.toLowerCase() === pkg));
  renderFeatures();
  const feats = DATA[pkg].features;
  runFeature(feats[0].id);
}

function renderFeatures() {
  const feats = DATA[currentPkg].features;
  const row = document.getElementById('feat-row');
  row.innerHTML = feats.map(f => `<button class="feat-btn" onclick="runFeature('${f.id}')" id="fb-${f.id}">${f.label}</button>`).join('');
}

function runFeature(featId) {
  currentFeat = featId;
  document.querySelectorAll('.feat-btn').forEach(b => b.classList.remove('active'));
  const fb = document.getElementById('fb-' + featId);
  if (fb) fb.classList.add('active');

  const pkg = DATA[currentPkg];
  const feat = pkg.features.find(f => f.id === featId);
  if (!feat) return;

  document.getElementById('flow-badge').textContent = pkg.badge;

  clearInterval(progressInterval);
  document.getElementById('progress-wrap').classList.remove('show');
  document.getElementById('sheet-table').classList.remove('show');
  document.getElementById('sheet-body').innerHTML = '';

  renderNodes(feat.nodes, feat.conns);
  renderChat(feat.chat);
  renderStats(feat.stats);
  renderLogs(feat.logs);

  if (feat.showProgress) {
    setTimeout(() => animateProgress(), 800);
  }
  if (feat.showSheet) {
    setTimeout(() => animateSheet(), 1200);
  }
}

function renderNodes(nodes, conns) {
  const list = document.getElementById('node-list');
  list.innerHTML = '';
  nodes.forEach((n, i) => {
    const div = document.createElement('div');
    div.className = 'flow-node' + (n.active ? ' active' : ' locked');
    div.innerHTML = `
      <div class="node-icon"><i class="ti ${n.icon}" aria-hidden="true"></i></div>
      <div style="flex:1;min-width:0">
        <div class="node-label">${n.label}</div>
        <div class="node-name">${n.name}</div>
        <div class="node-desc ${n.active ? 'active-desc' : ''}">${n.desc}</div>
      </div>
      ${!n.active ? '<div class="lock-icon"><i class="ti ti-lock" aria-hidden="true"></i></div>' : ''}
    `;
    list.appendChild(div);
    if (i < nodes.length - 1) {
      const conn = document.createElement('div');
      conn.className = 'connector' + (conns[i] ? ' lit' : '');
      conn.style.transitionDelay = (i * 0.15) + 's';
      list.appendChild(conn);
    }
  });
}

function renderChat(messages) {
  const area = document.getElementById('chat-area');
  area.innerHTML = '';
  messages.forEach((msg, i) => {
    setTimeout(() => {
      if (i > 0 && msg.s === 'in') {
        const t = document.createElement('div');
        t.className = 'typing';
        t.innerHTML = '<span></span><span></span><span></span>';
        area.appendChild(t);
        area.scrollTop = area.scrollHeight;
        setTimeout(() => {
          area.removeChild(t);
          addBubble(area, msg);
        }, 700);
      } else {
        addBubble(area, msg);
      }
    }, i * 900);
  });
}

function addBubble(area, msg) {
  const b = document.createElement('div');
  b.className = 'bubble ' + msg.s;
  b.textContent = msg.t;
  area.appendChild(b);
  area.scrollTop = area.scrollHeight;
}

function renderStats(stats) {
  const grid = document.getElementById('stats-grid');
  grid.innerHTML = stats.map(s => `
    <div class="stat-card">
      <div class="stat-label">${s.l}</div>
      <div class="stat-val">${s.v}</div>
      <div class="stat-sub">${s.s}</div>
    </div>
  `).join('');
}

function renderLogs(logs) {
  const feed = document.getElementById('log-feed');
  feed.innerHTML = '';
  logs.forEach((l, i) => {
    setTimeout(() => {
      const line = document.createElement('div');
      let cls = 'log-line';
      if (l.includes('TRIGGER')) cls += ' trigger';
      else if (l.includes('STATUS')) cls += ' status';
      else if (l.includes('BOOT')) cls += ' system';
      line.className = cls;
      line.textContent = '> ' + l;
      feed.appendChild(line);
      feed.scrollTop = feed.scrollHeight;
    }, i * 350);
  });
}

function animateProgress() {
  document.getElementById('progress-wrap').classList.add('show');
  const fill = document.getElementById('progress-fill');
  const count = document.getElementById('progress-count');
  let val = 0;
  fill.style.width = '0%';
  progressInterval = setInterval(() => {
    val = Math.min(val + Math.random() * 8, 100);
    fill.style.width = val + '%';
    count.textContent = Math.round(val * 10) + ' / 1000';
    if (val >= 100) clearInterval(progressInterval);
  }, 120);
}

function animateSheet() {
  const table = document.getElementById('sheet-table');
  const body = document.getElementById('sheet-body');
  table.classList.add('show');
  const rows = [
    ['Ahmad S.', '+62877****', 'Beli Pro', 'Lead'],
    ['Rina T.', '+62821****', 'Info harga', 'Prospek'],
  ];
  rows.forEach((r, i) => {
    setTimeout(() => {
      const tr = document.createElement('tr');
      if (i === rows.length - 1) tr.className = 'new-row';
      tr.innerHTML = r.map(c => `<td>${c}</td>`).join('');
      body.appendChild(tr);
    }, i * 500);
  });
}

renderFeatures();
runFeature(DATA[currentPkg].features[0].id);
</script>
