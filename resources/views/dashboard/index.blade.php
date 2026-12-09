<x-app-layout>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">

    <style>
        .ef-dashboard {
            --navy: #0b1d48;
            --accent: #3b82f6;
            --green: #16a34a;
            --amber: #d97706;
            --red: #dc2626;
            --purple: #7c3aed;
            --surface: rgba(9, 20, 48, .55);
            --surface2: rgba(120,160,255,.05);
            --surface3: rgba(120,160,255,.08);
            --border: rgba(120,160,255,.16);
            --border2: rgba(125,143,191,.45);
            --txt1: #e8f0ff;
            --txt2: #a9bce6;
            --txt3: #94a3b8;
            background: rgba(120,160,255,.08);
            color: var(--txt1);
            font-family: 'Inter', sans-serif;
            min-height: calc(100vh - 80px);
            margin: -10px -15px 0;
        }
        .ef-dashboard * { box-sizing: border-box; letter-spacing: 0; }
        .ef-fbar { background: var(--surface); border-bottom: 1px solid var(--border); padding: 0 24px; min-height: 48px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .ef-label { font-size: 10px; font-weight: 700; color: var(--txt3); text-transform: uppercase; }
        .ef-btn { padding: 6px 13px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; border: 1px solid var(--border); background: var(--surface); color: var(--txt2); outline: none; }
        .ef-btn:hover { border-color: var(--accent); color: var(--accent); }
        .ef-btn.active { background: var(--navy); color: #93c5fd; border-color: var(--navy); }
        .ef-sep { width: 1px; height: 20px; background: var(--border); margin: 0 4px; }
        .ef-date { font-size: 11px; border: 1px solid var(--border); border-radius: 6px; padding: 5px 9px; color: var(--txt1); background: var(--surface); outline: none; font-family: 'Inter', sans-serif; }
        .ef-apply { padding: 6px 13px; border-radius: 6px; font-size: 11px; font-weight: 700; cursor: pointer; border: none; background: #2563eb; color: #fff; outline: none; }
        .ef-tag { background: rgba(59,130,246,.14); border: 1px solid rgba(59,130,246,.38); color: #7cc8ff; font-size: 10px; font-weight: 700; padding: 4px 10px; border-radius: 20px; }
        .ef-content { padding: 18px 24px 26px; }
        .ef-tabs { display: flex; gap: 3px; margin-bottom: 18px; background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 4px; width: fit-content; max-width: 100%; overflow-x: auto; }
        .ef-tab, .ef-mtab { padding: 8px 15px; border-radius: 7px; font-size: 12px; font-weight: 500; cursor: pointer; color: var(--txt2); display: flex; align-items: center; gap: 5px; white-space: nowrap; border: 0; background: transparent; }
        .ef-tab.active, .ef-mtab.active { background: var(--navy); color: #93c5fd; font-weight: 600; }
        /* second-level tabs (Sales -> Secondary / Primary, Product -> Secondary / Primary) */
        .ef-subtabs { display: flex; gap: 6px; margin: -6px 0 18px; flex-wrap: wrap; }
        .ef-subtabs[hidden] { display: none; }
        .ef-subtabs .ef-tab { padding: 6px 14px; border-radius: 20px; border: 1px solid var(--border); background: var(--surface); }
        .ef-subtabs .ef-tab.active { background: rgba(59,130,246,.14); border-color: rgba(59,130,246,.38); color: #7cc8ff; }
        .ef-panel { display: none; }
        .ef-panel.active { display: block; }
        .ef-slabel { font-size: 10px; font-weight: 700; color: var(--txt3); letter-spacing: .1em; text-transform: uppercase; margin: 18px 0 12px; display: flex; align-items: center; gap: 10px; }
        .ef-slabel:first-child { margin-top: 0; }
        .ef-slabel::after { content: ''; flex: 1; height: 1px; background: var(--border); }
        .ef-kgrid, .ef-cgrid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
        .ef-g2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-bottom: 12px; }
        .ef-card { background: var(--surface); border: 1px solid var(--border); border-radius: 10px; transition: box-shadow .2s; }
        .ef-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,.08); }
        .ef-kcard { padding: 15px 17px; position: relative; overflow: hidden; }
        .ef-kcard::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 3px; background: var(--accent); }
        .ef-kcard.green::before { background: var(--green); }
        .ef-kcard.amber::before { background: var(--amber); }
        .ef-kcard.red::before { background: var(--red); }
        .ef-klabel { font-size: 10px; font-weight: 700; color: var(--txt3); text-transform: uppercase; margin-bottom: 7px; display: flex; align-items: center; gap: 5px; }
        .ef-kval { font-size: 24px; font-weight: 700; color: var(--txt1); line-height: 1; }
        .ef-ksub, .ef-note { font-size: 10px; color: var(--txt3); margin-top: 5px; font-weight: 500; }
        .ef-trend { font-size: 10px; margin-top: 7px; display: flex; align-items: center; gap: 3px; font-weight: 600; color: var(--green); }
        .ef-target-row { display: flex; gap: 8px; margin-top: 7px; }
        .ef-target-box { flex: 1; background: var(--surface3); border-radius: 5px; padding: 6px 7px; min-width: 0; }
        .ef-target-lbl { font-size: 9px; font-weight: 700; color: var(--txt3); text-transform: uppercase; }
        .ef-target-val { font-size: 13px; font-weight: 700; color: var(--txt1); margin-top: 1px; overflow-wrap: anywhere; }
        .ef-target-pct { font-size: 10px; font-weight: 700; margin-top: 7px; color: var(--amber); }
        .ef-ccard { overflow: hidden; }
        .ef-ctop { padding: 13px 13px 9px; display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; }
        .ef-cicon { width: 36px; height: 36px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0; }
        .ef-ctag { font-size: 9px; font-weight: 700; padding: 3px 7px; border-radius: 20px; text-transform: uppercase; }
        .ef-ctotal { font-size: 26px; font-weight: 700; color: var(--txt1); padding: 0 13px 2px; }
        .ef-clbl { font-size: 10px; color: var(--txt3); padding: 0 13px 9px; font-weight: 600; text-transform: uppercase; }
        .ef-csplit { display: flex; gap: 5px; margin: 0 13px 9px; }
        .ef-csb { flex: 1; border-radius: 6px; padding: 7px 8px; min-width: 0; }
        .ef-csb.active { background: rgba(18,209,142,.12); border: 1px solid rgba(18,209,142,.38); }
        .ef-csb.inactive { background: var(--surface3); border: 1px solid var(--border); }
        .ef-csnum { font-size: 14px; font-weight: 700; line-height: 1.1; color: var(--txt2); overflow-wrap: anywhere; }
        .ef-csb.active .ef-csnum { color: #4ade80; }
        .ef-cslbl { font-size: 9px; font-weight: 700; margin-top: 2px; color: var(--txt3); text-transform: uppercase; }
        .ef-csb.active .ef-cslbl { color: #16a34a; }
        .ef-cbar-wrap { padding: 0 13px 13px; }
        .ef-track { background: var(--surface3); border-radius: 3px; height: 4px; overflow: hidden; }
        .ef-fill { height: 4px; border-radius: 3px; background: var(--accent); }
        .ef-cpct { font-size: 9px; color: var(--txt3); margin-top: 3px; text-align: right; font-weight: 600; }
        .ef-chart { padding: 15px; min-width: 0; }
        .ef-chtitle { font-size: 12px; font-weight: 600; color: var(--txt1); margin-bottom: 9px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 4px; }
        .ef-badge { font-size: 9px; font-weight: 700; padding: 3px 8px; border-radius: 20px; color: #7cc8ff; background: rgba(59,130,246,.14); }
        .ef-badge.purple { color: #c4b5fd; background: rgba(168,85,247,.12); }
        .ef-badge.orange { color: #fdba74; background: rgba(249,115,22,.12); }
        .ef-legend { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 7px; }
        .ef-legitem { display: flex; align-items: center; gap: 4px; font-size: 10px; font-weight: 600; color: var(--txt2); }
        .ef-legsq { width: 9px; height: 9px; border-radius: 2px; flex-shrink: 0; }
        .ef-canvas { position: relative; height: 190px; }
        .ef-canvas.tall { height: 320px; }
        .ef-empty { display: none; align-items: center; justify-content: center; min-height: 120px; color: var(--txt3); font-size: 12px; font-weight: 600; background: var(--surface2); border: 1px dashed var(--border2); border-radius: 8px; }
        .ef-soon { min-height: 300px; display: flex; align-items: center; justify-content: center; flex-direction: column; gap: 8px; text-align: center; }
        .ef-soon i { font-size: 36px; color: var(--accent); }
        .ef-soon h3 { margin: 0; font-size: 18px; color: var(--txt1); font-weight: 700; }
        .ef-soon p { margin: 0; color: var(--txt3); font-size: 12px; font-weight: 600; }
        .ef-state { display: none; margin-bottom: 12px; padding: 10px 12px; border-radius: 8px; border: 1px solid var(--border); background: var(--surface); color: var(--txt2); font-size: 12px; font-weight: 600; }
        .ef-state.error { border-color: rgba(255,93,122,.38); color: #fca5a5; background: rgba(255,93,122,.12); }
        .ef-cat-wrap { display: flex; align-items: center; gap: 14px; margin-top: 4px; }
        .ef-cat-canvas { position: relative; width: 130px; height: 130px; flex-shrink: 0; }
        .ef-ekgrid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 14px; }
        .ef-ekcard { background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 16px; transition: box-shadow .2s; }
        .ef-ekcard:hover { box-shadow: 0 4px 16px rgba(0,0,0,.08); }
        .ef-ekiconwrap { width: 40px; height: 40px; border-radius: 9px; display: flex; align-items: center; justify-content: center; font-size: 20px; margin-bottom: 8px; }
        .ef-ekval { font-size: 28px; font-weight: 700; letter-spacing: 0; line-height: 1; }
        .ef-eklbl { font-size: 11px; color: var(--txt2); font-weight: 600; margin-top: 2px; }
        .ef-eksub { font-size: 10px; font-weight: 600; display: flex; align-items: center; gap: 3px; margin-top: 4px; }
        .ef-emp-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-bottom: 14px; }
        .ef-escard { background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 14px 16px; display: flex; align-items: center; gap: 12px; }
        .ef-esicon { width: 38px; height: 38px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0; }
        .ef-esval { font-size: 20px; font-weight: 700; color: var(--txt1); line-height: 1.1; }
        .ef-eslbl { font-size: 10px; color: var(--txt3); font-weight: 600; text-transform: uppercase; margin-top: 2px; }
        .ef-emp-chart-wrap { overflow-x: auto; padding-bottom: 6px; }
        .ef-emp-chart-inner { min-width: 100%; height: 360px; }
        @media (max-width: 1200px) { .ef-kgrid, .ef-cgrid, .ef-ekgrid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 900px) { .ef-g2 { grid-template-columns: 1fr; } .ef-dashboard { margin: 0; } }
        @media (max-width: 640px) {
            .ef-fbar, .ef-content { padding-left: 12px; padding-right: 12px; }
            .ef-kgrid, .ef-cgrid, .ef-ekgrid, .ef-emp-summary { grid-template-columns: 1fr; }
            .ef-sep { display: none; }
            .ef-cat-wrap { align-items: flex-start; flex-direction: column; }
        }

        /* ===== Secondary Sales redesign ===== */
        .ef-dashboard { --brand: #2f4b8c; --brand2: #3b82f6; --shadow: 0 1px 2px rgba(15,30,53,.04), 0 4px 14px rgba(15,30,53,.05); --shadow-h: 0 10px 28px rgba(47,75,140,.14); }
        @keyframes efUp { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
        @keyframes efGrow { from { width: 0; } }
        @keyframes efShimmer { 0% { background-position: -400px 0; } 100% { background-position: 400px 0; } }
        @keyframes efPulse { 0%,100% { box-shadow: 0 0 0 0 rgba(22,163,74,.35); } 50% { box-shadow: 0 0 0 6px rgba(22,163,74,0); } }
        .ef-panel.active .ef-reveal { animation: efUp .55s cubic-bezier(.2,.7,.2,1) both; animation-delay: var(--d, 0s); }
        .ef-card { border-radius: 14px; box-shadow: var(--shadow); transition: box-shadow .25s, transform .25s, border-color .25s; }
        .ef-card:hover { box-shadow: var(--shadow-h); transform: translateY(-2px); border-color: #c7d6f5; }
        .ef-tab, .ef-mtab { transition: background .2s, color .2s; }
        .ef-tab:not(.active):hover, .ef-mtab:not(.active):hover { background: var(--surface3); color: var(--txt1); }

        .ef-hero { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 14px; padding: 16px 20px; border-radius: 14px; color: #fff; background: linear-gradient(120deg, #1e3366 0%, var(--brand) 45%, #3b6fd8 100%); position: relative; overflow: hidden; }
        .ef-hero::after { content: ''; position: absolute; right: -60px; top: -80px; width: 260px; height: 260px; border-radius: 50%; background: radial-gradient(circle, rgba(255,255,255,.18), transparent 65%); }
        .ef-hero h2 { margin: 0; font-size: 17px; font-weight: 700; color: #fff; }
        .ef-hero p { margin: 3px 0 0; font-size: 11px; color: #c7d6f5; font-weight: 500; }
        .ef-hero-stat { display: flex; gap: 18px; position: relative; z-index: 1; }
        .ef-hero-stat div { text-align: right; }
        .ef-hero-stat b { display: block; font-size: 16px; font-weight: 700; }
        .ef-hero-stat span { font-size: 9px; text-transform: uppercase; letter-spacing: .08em; color: #c7d6f5; font-weight: 700; }

        .ef-kcard { padding: 16px 18px; }
        .ef-kcard::before { display: none; }
        .ef-kcard::after { content: ''; position: absolute; right: -30px; bottom: -30px; width: 110px; height: 110px; border-radius: 50%; background: var(--tone-bg, rgba(59,130,246,.14)); opacity: .7; transition: transform .4s; }
        .ef-kcard:hover::after { transform: scale(1.25); }
        .ef-kcard > * { position: relative; z-index: 1; }
        .ef-kcard { --tone: #2563eb; --tone-bg: rgba(59,130,246,.14); }
        .ef-kcard.green { --tone: #16a34a; --tone-bg: rgba(18,209,142,.12); }
        .ef-kcard.amber { --tone: #d97706; --tone-bg: rgba(255,181,71,.10); }
        .ef-kcard.red, .ef-kcard.purple { --tone: #7c3aed; --tone-bg: rgba(139,92,246,.14); }
        .ef-khead { display: flex; align-items: center; gap: 9px; margin-bottom: 12px; }
        .ef-kicon { width: 34px; height: 34px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px; color: var(--tone); background: var(--tone-bg); flex-shrink: 0; }
        .ef-khead .ef-klabel { margin: 0; }
        .ef-kval { font-size: 28px; font-variant-numeric: tabular-nums; }
        .ef-trend { color: var(--tone); }
        .ef-target-box { background: var(--surface2); border: 1px solid var(--border); border-radius: 8px; padding: 7px 9px; }
        .ef-target-val { font-size: 15px; }
        .ef-ach { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
        .ef-ring { width: 74px; height: 74px; flex-shrink: 0; position: relative; }
        .ef-ring svg { transform: rotate(-90deg); }
        .ef-ring circle { fill: none; stroke-width: 7; }
        .ef-ring .bg { stroke: var(--surface3); }
        .ef-ring .fg { stroke: var(--tone); stroke-linecap: round; transition: stroke-dashoffset 1.2s cubic-bezier(.2,.7,.2,1), stroke .3s; }
        .ef-ring i { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 20px; color: var(--tone); }
        .ef-pill { display: inline-flex; align-items: center; gap: 4px; font-size: 10px; font-weight: 700; padding: 3px 8px; border-radius: 20px; margin-top: 8px; }
        .ef-pill.ok { background: rgba(18,209,142,.12); color: #4ade80; }
        .ef-pill.warn { background: rgba(255,181,71,.10); color: #ffb547; }
        .ef-pill.ok i { animation: efPulse 2s infinite; border-radius: 50%; }

        .ef-ccard { --tone: #2563eb; }
        .ef-ctotal { font-variant-numeric: tabular-nums; }
        .ef-fill { animation: efGrow 1.1s cubic-bezier(.2,.7,.2,1) both; animation-delay: .25s; }
        .ef-track { height: 6px; border-radius: 6px; }
        .ef-fill { height: 6px; border-radius: 6px; }

        .ef-chart { padding: 16px 18px; }
        .ef-chtitle { font-size: 13px; margin-bottom: 12px; }
        .ef-chtitle small { display: block; font-size: 10px; font-weight: 500; color: var(--txt3); margin-top: 2px; }
        .ef-chicon { width: 28px; height: 28px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; background: rgba(59,130,246,.14); color: #2563eb; font-size: 15px; margin-right: 8px; flex-shrink: 0; }
        .ef-chtitle > .ef-tleft { display: flex; align-items: center; }
        .ef-stack { display: grid; gap: 12px; grid-template-rows: auto auto; }
        .ef-g2 > .ef-card, .ef-stack > .ef-card { min-width: 0; }

        .ef-lb { display: flex; flex-direction: column; gap: 4px; }
        .ef-lbrow { display: flex; align-items: center; gap: 11px; padding: 8px 10px; border-radius: 10px; transition: background .2s; animation: efUp .45s cubic-bezier(.2,.7,.2,1) both; animation-delay: calc(var(--i) * 55ms + .15s); }
        .ef-lbrow:hover { background: var(--surface2); }
        .ef-rank { width: 26px; height: 26px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; color: var(--txt2); background: var(--surface3); flex-shrink: 0; }
        .ef-rank.r1 { background: linear-gradient(135deg,#fde68a,#f59e0b); color: #78350f; }
        .ef-rank.r2 { background: linear-gradient(135deg,rgba(120,160,255,.16),#94a3b8); color: #1e293b; }
        .ef-rank.r3 { background: linear-gradient(135deg,#fed7aa,#ea580c); color: #fff; }
        .ef-lbmain { flex: 1; min-width: 0; }
        .ef-lbhead { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; }
        .ef-lbname { font-size: 12px; font-weight: 600; color: var(--txt1); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ef-lbval { font-size: 12px; font-weight: 700; color: var(--brand); white-space: nowrap; font-variant-numeric: tabular-nums; }
        .ef-lbmeta { display: flex; align-items: center; gap: 6px; margin: 3px 0 5px; flex-wrap: wrap; font-size: 10px; color: var(--txt3); font-weight: 500; }
        .ef-st { display: inline-flex; align-items: center; gap: 3px; padding: 1px 7px 1px 5px; border-radius: 20px; font-size: 10px; font-weight: 600; background: var(--st-bg, rgba(59,130,246,.14)); color: var(--st-fg, #7cc8ff); }
        .ef-st i { font-size: 11px; }
        .ef-lbshare { margin-left: auto; font-weight: 700; color: var(--txt2); }
        .ef-lbtrack { height: 5px; border-radius: 5px; background: var(--surface3); overflow: hidden; }
        .ef-lbfill { height: 100%; width: var(--w); border-radius: 5px; background: linear-gradient(90deg, #93c5fd, #2563eb); animation: efGrow 1s cubic-bezier(.2,.7,.2,1) both; animation-delay: calc(var(--i) * 55ms + .3s); }
        .ef-hero.green { background: linear-gradient(120deg, #0b3b2a 0%, #166534 45%, #22a35a 100%); }
        .ef-hero.green p, .ef-hero.green .ef-hero-stat span { color: rgba(18,209,142,.38); }
        .ef-badge.green { color: #4ade80; background: rgba(18,209,142,.12); }
        .ef-tcard { display: flex; flex-direction: column; }
        .ef-tsum { margin-bottom: 14px; }
        .ef-tsum-sub { font-size: 10px; font-weight: 600; color: var(--txt3); margin-top: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ef-tcard .ef-canvas { flex: 1 1 auto; height: auto; min-height: 190px; }
        .ef-tcard .ef-canvas canvas { position: absolute; inset: 0; }
        @media (max-width: 640px) { .ef-tsum-grid { grid-template-columns: 1fr; } }
        .ef-tsum-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
        .ef-tsum-item { background: var(--surface2); border: 1px solid var(--border); border-radius: 10px; padding: 10px 12px; min-width: 0; }
        .ef-tsum-label { font-size: 10px; font-weight: 700; color: var(--txt3); text-transform: uppercase; white-space: nowrap; }
        .ef-tsum-val { font-size: 18px; font-weight: 700; color: var(--txt1); margin-top: 4px; line-height: 1.2; font-variant-numeric: tabular-nums; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ef-tsum-item.ach .ef-tsum-val { color: #4ade80; }
        .ef-tsum-bar { height: 6px; border-radius: 6px; background: var(--surface3); margin-top: 12px; overflow: hidden; }
        .ef-tsum-fill { height: 100%; width: 0; border-radius: 6px; background: linear-gradient(90deg, #86efac, #16a34a); transition: width 1s cubic-bezier(.2,.7,.2,1); }
        .ef-tsum-note { font-size: 10px; font-weight: 600; color: var(--txt3); margin-top: 6px; }
        .ef-lb.green .ef-lbfill { background: linear-gradient(90deg, #86efac, #16a34a); }
        .ef-lb.green .ef-lbval { color: #4ade80; }
        .ef-hero.purple { background: linear-gradient(120deg, #2e1065 0%, #5b21b6 45%, #8b5cf6 100%); }
        .ef-hero.purple p, .ef-hero.purple .ef-hero-stat span { color: rgba(139,92,246,.38); }
        .ef-lb.purple .ef-lbfill { background: linear-gradient(90deg, #c4b5fd, #7c3aed); }
        .ef-lb.purple .ef-lbval { color: #c4b5fd; }
        .ef-lb.orange .ef-lbfill { background: linear-gradient(90deg, #fed7aa, #ea580c); }
        .ef-lb.orange .ef-lbval { color: #fdba74; }
        .ef-lb.orange .ef-rank { background: rgba(249,115,22,.12); color: #fdba74; }
        .ef-lb.scroll { max-height: 470px; overflow-y: auto; padding-right: 4px; scrollbar-width: thin; scrollbar-color: rgba(125,143,191,.45) transparent; }
        .ef-psearch { position: relative; margin: -2px 0 12px; }
        .ef-psearch > i { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); color: var(--txt3); font-size: 15px; pointer-events: none; }
        .ef-psearch input { width: 100%; height: 36px; border: 1px solid var(--border); border-radius: 9px; padding: 0 34px; font: 500 12px 'Inter', sans-serif; color: var(--txt1); background: var(--surface2); outline: none; transition: border-color .2s, background .2s, box-shadow .2s; }
        .ef-psearch input::-webkit-search-cancel-button { display: none; }
        .ef-psearch input:focus { border-color: #a78bfa; background: var(--surface); box-shadow: 0 0 0 3px rgba(139,92,246,.22); }
        .ef-psearch button { position: absolute; right: 6px; top: 50%; transform: translateY(-50%); width: 24px; height: 24px; border: 0; border-radius: 6px; background: transparent; color: var(--txt3); cursor: pointer; display: flex; align-items: center; justify-content: center; }
        .ef-psearch button:hover { background: var(--surface3); color: var(--txt1); }
        .ef-psres { max-height: 470px; overflow-y: auto; scrollbar-width: thin; }
        .ef-psres .ef-ptdrophead { margin: 0 0 4px; top: 0; border-radius: 8px 8px 0 0; }
        .ef-psmsg { padding: 26px 10px; text-align: center; font-size: 12px; color: var(--txt3); }
        .ef-psitem { display: flex; align-items: center; gap: 10px; width: 100%; padding: 9px 10px; border: 0; border-radius: 10px; background: transparent; text-align: left; cursor: pointer; font-family: inherit; transition: background .2s; }
        .ef-psitem:hover, .ef-psitem:focus-visible { background: var(--surface2); outline: none; }
        .ef-psitem .ef-lbmain { flex: 1; min-width: 0; }
        .ef-psitem .ef-lbmeta { margin-bottom: 0; }
        .ef-psitem > .ti-chevron-right { color: var(--txt3); }
        .ef-pdback { display: inline-flex; align-items: center; gap: 4px; border: 0; background: var(--surface3); color: var(--txt2); font: 600 11px 'Inter', sans-serif; padding: 5px 10px; border-radius: 7px; cursor: pointer; margin-bottom: 10px; }
        .ef-pdback:hover { color: var(--txt1); }
        .ef-pdname { font-size: 15px; font-weight: 700; color: var(--txt1); line-height: 1.3; }
        .ef-pdhead .ef-lbmeta { margin: 6px 0 14px; }
        .ef-pdgrid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
        .ef-pdstat { border: 1px solid var(--border); border-radius: 10px; padding: 9px 10px; min-width: 0; }
        .ef-pdstat span { display: block; font-size: 9.5px; font-weight: 700; color: var(--txt3); text-transform: uppercase; letter-spacing: .05em; }
        .ef-pdstat b { display: block; font-size: 14px; font-weight: 700; color: var(--txt1); margin-top: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-variant-numeric: tabular-nums; }
        .ef-pdstat.hl { background: rgba(139,92,246,.14); border-color: rgba(139,92,246,.38); }
        .ef-pdstat.hl b { color: #c4b5fd; }
        .ef-pdsec { font-size: 10px; font-weight: 700; color: var(--txt3); text-transform: uppercase; letter-spacing: .06em; margin: 16px 0 8px; }
        .ef-pdbars { display: flex; align-items: flex-end; gap: 6px; height: 110px; padding: 0 2px; }
        .ef-pdbar { flex: 1; min-width: 0; height: 100%; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; gap: 4px; }
        .ef-pdbar i { display: block; width: 100%; max-width: 34px; min-height: 2px; border-radius: 5px 5px 2px 2px; background: linear-gradient(180deg, #a78bfa, #7c3aed); }
        .ef-pdbar.zero i { background: var(--surface3); }
        .ef-pdbar small { font-size: 9px; color: var(--txt3); white-space: nowrap; }
        .ef-ptcard { margin-bottom: 12px; }
        .ef-pthead { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .ef-ptpick { position: relative; width: 340px; max-width: 100%; }
        .ef-ptpick .ef-psearch { margin: 0; }
        .ef-stctl .ef-ptpick { width: 300px; }
        /* ===== All-states bar chart (secondary / primary) ===== */
        .ef-stctl { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; justify-content: flex-end; }
        .ef-stnav { width: 30px; height: 30px; border-radius: 9px; border: 1px solid var(--border); background: var(--surface); color: var(--txt2); display: inline-flex; align-items: center; justify-content: center; cursor: pointer; transition: border-color .2s, color .2s, background .2s, opacity .2s; }
        .ef-stnav i { font-size: 16px; }
        .ef-stnav:hover:not(:disabled) { border-color: var(--tone); color: var(--tone); background: var(--tone-bg); }
        .ef-stnav:disabled { opacity: .35; cursor: default; }
        .ef-ststats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
        .ef-ststats:empty { display: none; }
        .ef-ststat { position: relative; padding: 11px 14px; border-radius: 12px; background: var(--surface2); border: 1px solid var(--border); min-width: 0; animation: efStUp .5s cubic-bezier(.2,.8,.2,1) both; animation-delay: calc(var(--i, 0) * 70ms); }
        .ef-ststat > span { display: flex; align-items: center; gap: 5px; font-size: 10px; font-weight: 700; color: var(--txt3); text-transform: uppercase; letter-spacing: .04em; }
        .ef-ststat > span i { font-size: 13px; }
        .ef-ststat b { display: block; font-size: 18px; font-weight: 700; color: var(--txt1); margin-top: 4px; line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-variant-numeric: tabular-nums; }
        .ef-ststat small { display: block; font-size: 11px; color: var(--txt3); margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ef-ststat.hl { background: var(--tone-bg); border-color: transparent; }
        .ef-ststat.hl b, .ef-ststat.hl > span { color: var(--tone); }
        .ef-stmeter { height: 5px; border-radius: 5px; background: var(--surface3); margin-top: 7px; overflow: hidden; }
        .ef-stmeter i { display: block; height: 100%; width: 0; background: var(--tone); border-radius: 5px; transition: width .9s cubic-bezier(.2,.8,.2,1); }
        .ef-stwrap { position: relative; }
        .ef-stwrap::before, .ef-stwrap::after { content: ""; position: absolute; top: 0; bottom: 12px; width: 44px; pointer-events: none; z-index: 2; opacity: 0; transition: opacity .25s; }
        .ef-stwrap::before { left: 0; background: linear-gradient(90deg, var(--surface), transparent); }
        .ef-stwrap::after { right: 0; background: linear-gradient(-90deg, var(--surface), transparent); }
        .ef-stwrap.more-left::before, .ef-stwrap.more-right::after { opacity: 1; }
        .ef-stscroll { overflow-x: auto; overflow-y: hidden; padding-bottom: 8px; scrollbar-width: thin; scrollbar-color: rgba(125,143,191,.45) transparent; }
        .ef-stscroll::-webkit-scrollbar { height: 8px; }
        .ef-stscroll::-webkit-scrollbar-thumb { background: rgba(125,143,191,.45); border-radius: 8px; }
        .ef-stscroll::-webkit-scrollbar-thumb:hover { background: var(--tone); }
        .ef-stinner { position: relative; height: 340px; min-width: 100%; }
        @keyframes efStUp { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }
        @media (max-width: 900px) { .ef-ststats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (prefers-reduced-motion: reduce) { .ef-ststat { animation: none; } .ef-stmeter i { transition: none; } }
        /* search box with a browse-all dropdown toggle (state picker) */
        .ef-psearch.has-toggle input { padding-right: 60px; cursor: pointer; }
        .ef-psearch.has-toggle input:focus { cursor: text; }
        .ef-psearch.has-toggle .ef-ptclear { right: 32px; }
        .ef-psearch .ef-pttoggle i { font-size: 16px; transition: transform .2s ease; }
        .ef-psearch .ef-pttoggle[aria-expanded="true"] i { transform: rotate(180deg); }
        .ef-ptdrophead { position: sticky; top: -4px; z-index: 1; margin: -4px -4px 2px; padding: 8px 12px 6px; background: var(--surface); border-bottom: 1px solid var(--border); font-size: 10px; font-weight: 700; color: var(--txt3); text-transform: uppercase; letter-spacing: .04em; }
        .ef-ptopt.sel b::after { content: "✓"; margin-left: 6px; color: #0891b2; }
        .ef-ptdrop { position: absolute; z-index: 30; top: calc(100% + 4px); left: 0; right: 0; max-height: 300px; overflow-y: auto; background: var(--surface); border: 1px solid var(--border); border-radius: 10px; box-shadow: var(--shadow-h); padding: 4px; }
        .ef-ptopt { display: block; width: 100%; text-align: left; border: 0; background: transparent; padding: 7px 9px; border-radius: 7px; cursor: pointer; font-family: inherit; }
        .ef-ptopt:hover, .ef-ptopt.on { background: var(--surface2); }
        .ef-ptopt b { display: block; font-size: 12px; font-weight: 600; color: var(--txt1); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ef-ptopt small { display: block; font-size: 10px; color: var(--txt3); margin-top: 1px; }
        .ef-ptsum { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 10px; }
        .ef-ptsum:empty { display: none; }
        .ef-ptsum .ef-pdstat { flex: 1 1 120px; }
        @media (max-width: 640px) { .ef-pdgrid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        .ef-lbcode { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 9.5px; color: var(--txt2); background: var(--surface3); padding: 1px 5px; border-radius: 4px; }
        .ef-kval-text { font-size: 18px !important; line-height: 1.25 !important; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ef-donut { position: relative; width: 190px; height: 190px; flex-shrink: 0; }
        .ef-donut canvas { width: 190px !important; height: 190px !important; }
        .ef-donut-c { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; pointer-events: none; }
        .ef-donut-c b { font-size: 16px; font-weight: 700; color: var(--txt1); }
        .ef-donut-c span { font-size: 9px; font-weight: 700; color: var(--txt3); text-transform: uppercase; letter-spacing: .08em; }
        .ef-seglist { flex: 1; width: 100%; min-width: 0; max-height: 260px; overflow-y: auto; scrollbar-width: thin; }
        .ef-segrow { padding: 6px 8px; border-radius: 8px; cursor: default; transition: background .2s; animation: efUp .4s both; animation-delay: calc(var(--i) * 45ms + .1s); }
        .ef-segrow:hover, .ef-segrow.hl { background: var(--surface2); }
        .ef-segtop { display: flex; align-items: center; justify-content: space-between; gap: 8px; font-size: 11px; }
        .ef-segname { display: flex; align-items: center; gap: 6px; min-width: 0; color: var(--txt2); font-weight: 600; }
        .ef-segname span:last-child { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ef-segval { font-weight: 700; color: var(--txt1); white-space: nowrap; font-variant-numeric: tabular-nums; }
        .ef-segval small { color: var(--txt3); font-weight: 600; margin-left: 4px; }
        .ef-segbar { height: 4px; border-radius: 4px; background: var(--surface3); margin-top: 4px; overflow: hidden; }
        .ef-segbar div { height: 100%; border-radius: 4px; animation: efGrow .9s cubic-bezier(.2,.7,.2,1) both; animation-delay: calc(var(--i) * 45ms + .25s); }
        /* Segment-wise sales card */
        .ef-seg-card { display: flex; flex-direction: column; }
        .ef-seg-card .ef-cat-wrap { flex: 1; gap: 22px; padding: 4px 4px 0; }
        .ef-seg-card .ef-donut, .ef-seg-card .ef-donut canvas { width: 200px !important; height: 200px !important; }
        .ef-seg-card .ef-donut-c b { font-size: 18px; }
        .ef-seg-card .ef-seglist { max-height: 300px; }
        .ef-seg-card .ef-segrow { padding: 9px 10px; }
        .ef-seg-card .ef-segtop { font-size: 12px; }
        .ef-seg-card .ef-segbar { height: 6px; margin-top: 7px; }
        .ef-segmeta { display: flex; flex-wrap: wrap; gap: 4px 10px; margin-top: 6px; font-size: 10px; color: var(--txt3); font-weight: 600; }
        .ef-segmeta b { color: var(--txt2); font-weight: 700; }
        .ef-segmeta .warn { color: #ffb547; }
        .ef-seginsights { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin-top: 16px; }
        .ef-seginsight { padding: 10px 12px; border-radius: 10px; background: var(--surface2); border: 1px solid var(--border); min-width: 0; }
        .ef-seginsight span { display: block; font-size: 9.5px; font-weight: 700; color: var(--txt3); text-transform: uppercase; letter-spacing: .05em; }
        .ef-seginsight b { display: block; margin-top: 4px; font-size: 14px; font-weight: 700; color: var(--txt1); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-variant-numeric: tabular-nums; }
        .ef-seginsight small { display: block; margin-top: 2px; font-size: 10px; color: var(--txt3); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ef-seginsight.warn { background: rgba(255,181,71,.10); border-color: #fde68a; }
        .ef-seginsight.warn b { color: #ffb547; }
        @media (max-width: 600px) { .ef-seginsights { grid-template-columns: 1fr; } }
        /* Top 10 SKU card */
        .ef-sku-card { display: flex; flex-direction: column; }
        .ef-sku-card .ef-canvas { flex: 1; min-height: 340px; }
        .ef-sku-card .ef-legend { gap: 6px; margin-bottom: 10px; }
        .ef-sku-card .ef-legitem { font-size: 10px; padding: 3px 9px; }
        .ef-skufoot { display: flex; justify-content: space-between; gap: 10px; margin-top: 10px; padding-top: 10px; border-top: 1px dashed var(--border); font-size: 10.5px; color: var(--txt3); font-weight: 600; }
        .ef-skufoot b { color: var(--txt1); }
        .ef-legend-click .ef-legitem { cursor: pointer; padding: 2px 7px; border-radius: 20px; border: 1px solid var(--border); background: var(--surface); transition: opacity .2s, background .2s; user-select: none; }
        .ef-legend-click .ef-legitem:hover { background: var(--surface2); }
        .ef-legend-click .ef-legitem.off { opacity: .4; text-decoration: line-through; }
        .ef-kcard.red-t { --tone: #dc2626; --tone-bg: rgba(255,93,122,.12); }
        .ef-mini { height: 6px; border-radius: 6px; background: var(--surface3); overflow: hidden; margin-top: 10px; }
        .ef-mini > div { height: 100%; width: 0; border-radius: 6px; background: linear-gradient(90deg, color-mix(in srgb, var(--tone) 45%, #fff), var(--tone)); transition: width 1.1s cubic-bezier(.2,.7,.2,1); }
        .ef-sortbar { display: inline-flex; gap: 4px; background: var(--surface3); padding: 3px; border-radius: 8px; }
        .ef-chip { border: 0; background: transparent; font-size: 10px; font-weight: 600; color: var(--txt2); padding: 4px 10px; border-radius: 6px; cursor: pointer; transition: background .2s, color .2s; }
        .ef-chip:hover { color: var(--txt1); }
        .ef-chip.active { background: var(--surface); color: var(--brand); box-shadow: 0 1px 3px rgba(15,30,53,.12); }
        .ef-pct { font-size: 10px; font-weight: 700; padding: 1px 7px; border-radius: 20px; }
        .ef-lbsub { font-size: 10px; color: var(--txt3); font-weight: 500; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .ef-attn { margin-top: 12px; padding: 10px 12px; border-radius: 10px; background: rgba(255,93,122,.12); border: 1px solid rgba(255,93,122,.38); font-size: 11px; color: #fca5a5; font-weight: 500; display: none; }
        .ef-attn b { font-weight: 700; }
        .ef-attn .names { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 6px; }
        .ef-attn .names span { background: var(--surface); border: 1px solid rgba(255,93,122,.38); border-radius: 20px; padding: 1px 8px; font-size: 10px; font-weight: 600; }
        .ef-emp-summary .ef-kcard .ef-kval { font-size: 24px; }
        .ef-npd { display: inline-flex; align-items: center; gap: 3px; font-size: 9px; font-weight: 700; letter-spacing: .04em; padding: 2px 7px; border-radius: 20px; color: #fff; background: linear-gradient(90deg, #db2777, #7c3aed); text-transform: uppercase; }
        .ef-slabel .ef-npd { text-transform: none; letter-spacing: 0; font-weight: 600; }
        .ef-npdgrid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-bottom: 12px; }
        .ef-npdtile { --tone: #db2777; --tone-bg: rgba(236,72,153,.12); padding: 14px 16px; display: flex; align-items: center; gap: 12px; position: relative; overflow: hidden; }
        .ef-npdtile::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 3px; background: linear-gradient(#db2777, #7c3aed); }
        .ef-npdtile:nth-child(2) { --tone: #0891b2; --tone-bg: rgba(34,211,238,.12); }
        .ef-npdtile:nth-child(2)::before { background: linear-gradient(#06b6d4, #67e8f9); }
        .ef-npdtile:nth-child(3) { --tone: #7c3aed; --tone-bg: rgba(139,92,246,.14); }
        .ef-npdtile:nth-child(3)::before { background: linear-gradient(#a78bfa, #c4b5fd); }
        .ef-npdval { font-size: 20px; font-weight: 700; color: var(--txt1); line-height: 1.1; font-variant-numeric: tabular-nums; }
        .ef-npdlbl { font-size: 10px; font-weight: 700; color: var(--txt3); text-transform: uppercase; margin-top: 3px; }
        .ef-npdshare { margin-left: auto; text-align: right; min-width: 92px; }
        .ef-npdshare b { display: block; font-size: 15px; color: var(--tone); font-weight: 700; }
        .ef-npdshare span { font-size: 9.5px; color: var(--txt3); font-weight: 600; }
        .ef-npdshare .ef-mini { margin-top: 5px; }
        @media (max-width: 1000px) { .ef-npdgrid { grid-template-columns: 1fr; } }
        .ef-visit-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin-bottom: 12px; }
        .ef-vstat { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 10px; background: var(--surface2); border: 1px solid var(--border); position: relative; }
        .ef-vstat b { display: block; font-size: 20px; font-weight: 700; color: var(--txt1); line-height: 1.1; font-variant-numeric: tabular-nums; }
        .ef-vstat span:not(.ef-kicon) { font-size: 10px; font-weight: 700; color: var(--txt3); text-transform: uppercase; }
        .ef-vstat em { margin-left: auto; font-style: normal; font-size: 10px; font-weight: 700; color: var(--tone); background: var(--tone-bg); padding: 3px 8px; border-radius: 20px; white-space: nowrap; }
        .ef-vstat em:empty { display: none; }
        @media (max-width: 900px) { .ef-visit-stats { grid-template-columns: 1fr; } }
        /* ---- Employees tab: team tasks (Duke task module) ---- */
        .ef-tkgrid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
        .ef-tkgrid .ef-vstat { align-items: flex-start; padding: 12px 14px; }
        .ef-tkgrid .ef-vstat .ef-kicon { background: var(--tone-bg); color: var(--tone); }
        .ef-tkgrid .ef-vstat b { color: var(--txt1); }
        .ef-tkgrid .ef-vstat small { display: block; margin-top: 4px; font-size: 10.5px; font-weight: 500; color: var(--txt3); text-transform: none; line-height: 1.35; }
        .ef-tkgrid .ef-vstat small b { display: inline; font-size: inherit; color: var(--tone); }
        @media (max-width: 1200px) { .ef-tkgrid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 640px) { .ef-tkgrid { grid-template-columns: 1fr; } }
        .ef-tklink { display: inline-flex; align-items: center; gap: 5px; font-size: 11px; font-weight: 600; color: #22d3ee; padding: 5px 10px; border-radius: 8px; border: 1px solid rgba(34,211,238,.35); background: rgba(34,211,238,.08); text-decoration: none; transition: background .2s, border-color .2s; }
        .ef-tklink:hover { background: rgba(34,211,238,.16); border-color: rgba(34,211,238,.6); color: #67e8f9; text-decoration: none; }
        .ef-tkinner { min-width: 100%; height: 340px; }
        /* ---- Complaints tab ---- */
        .ef-cmvia { margin-top: 12px; border-top: 1px dashed rgba(120,160,255,.16); padding-top: 10px; display: none; }
        .ef-cmvia .h { font-size: 10px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--txt3); margin-bottom: 6px; }
        .ef-cmvia .r { display: grid; grid-template-columns: minmax(0, 1fr) 120px 44px; gap: 10px; align-items: center; padding: 5px 6px; border-radius: 8px; font-size: 11px; }
        .ef-cmvia .r:hover { background: var(--surface2); }
        .ef-cmvia .r span { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: var(--txt1); font-weight: 600; }
        .ef-cmvia .r i { display: block; height: 5px; border-radius: 4px; background: rgba(120,160,255,.12); overflow: hidden; }
        .ef-cmvia .r i b { display: block; height: 100%; border-radius: 4px; background: linear-gradient(90deg, #c4b5fd, #a855f7); }
        .ef-cmvia .r em { font-style: normal; text-align: right; font-weight: 700; color: var(--txt2); font-variant-numeric: tabular-nums; }
        .ef-cmlist { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
        @media (max-width: 900px) { .ef-cmlist { grid-template-columns: 1fr; } }
        .ef-cmrow { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 3px 12px; padding: 10px 12px; border-radius: 10px; background: var(--surface2); border: 1px solid var(--border); border-left: 3px solid var(--sc, #ffb547); color: inherit; text-decoration: none; transition: border-color .2s, transform .2s; }
        a.ef-cmrow:hover { border-color: rgba(120,160,255,.35); border-left-color: var(--sc, #ffb547); transform: translateY(-1px); text-decoration: none; color: inherit; }
        .ef-cmrow .t { font-size: 12px; font-weight: 700; color: var(--txt1); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ef-cmrow .t em { font-style: normal; font-size: 9.5px; font-weight: 700; padding: 1px 7px; border-radius: 20px; margin-left: 6px; color: var(--sc, #ffb547); background: color-mix(in srgb, var(--sc, #ffb547) 16%, transparent); vertical-align: 1px; }
        .ef-cmrow .m { grid-column: 1; font-size: 10.5px; color: var(--txt3); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ef-cmrow .age { grid-row: 1 / span 3; grid-column: 2; align-self: center; text-align: right; font-size: 12px; font-weight: 700; color: var(--sc, #ffb547); }
        .ef-cmrow .age small { display: block; font-size: 9.5px; font-weight: 600; color: var(--txt3); }
        .ef-evctl { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 12px; padding: 8px 10px; background: var(--surface2); border: 1px solid var(--border); border-radius: 10px; }
        .ef-evctl .lbl { font-size: 10px; font-weight: 700; color: var(--txt3); text-transform: uppercase; letter-spacing: .04em; }
        .ef-evctl .grow { flex: 1; }
        .ef-evctl .ef-date.on { border-color: var(--brand); box-shadow: 0 0 0 2px rgba(79,70,229,.12); }
        .ef-evscroll { overflow-x: auto; overflow-y: hidden; padding-bottom: 6px; scrollbar-width: thin; }
        .ef-evscroll::-webkit-scrollbar { height: 8px; }
        .ef-evscroll::-webkit-scrollbar-thumb { background: rgba(99,102,241,.45); border-radius: 8px; }
        .ef-evinner { position: relative; height: 340px; min-width: 100%; }
        #evCard { position: relative; }
        #evCard.ev-busy .ef-evscroll { opacity: .45; transition: opacity .2s; }
        .ef-evidle { margin-top: 12px; padding: 10px 12px; border-radius: 10px; background: rgba(255,181,71,.10); border: 1px solid #fde68a; font-size: 11px; color: #ffb547; font-weight: 500; display: none; }
        .ef-evidle .names { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 6px; }
        .ef-evidle .names span { background: var(--surface); border: 1px solid #fde68a; border-radius: 20px; padding: 1px 8px; font-size: 10px; font-weight: 600; }
        .ef-stchips { display: flex; gap: 6px; flex-wrap: wrap; margin: -4px 0 10px; }
        .ef-stchips .ef-st { padding: 3px 9px 3px 7px; }
        .ef-stchips .ef-st b { font-weight: 700; margin-left: 2px; }

        .ef-dashboard.is-loading .ef-panel.active .ef-kval,
        .ef-dashboard.is-loading .ef-panel.active .ef-target-val { color: transparent; border-radius: 6px; background: linear-gradient(90deg, var(--surface3) 0, rgba(120,160,255,.16) 40%, var(--surface3) 80%); background-size: 800px 100%; animation: efShimmer 1.2s linear infinite; }
        .ef-loadbar { position: fixed; left: 0; top: 0; height: 3px; width: 0; z-index: 9999; background: linear-gradient(90deg, #60a5fa, var(--brand)); transition: width .4s, opacity .4s; opacity: 0; }
        .ef-dashboard.is-loading .ef-loadbar { width: 70%; opacity: 1; transition: width 2.5s cubic-bezier(.1,.6,.2,1); }

        @media (max-width: 640px) { .ef-hero-stat { width: 100%; justify-content: space-between; } .ef-hero-stat div { text-align: left; } }
        @media (prefers-reduced-motion: reduce) { .ef-dashboard *, .ef-dashboard *::before, .ef-dashboard *::after { animation: none !important; transition: none !important; } }

        /* ===================== Premium layout v3 ===================== */
        .ef-dashboard { --ink: #071634; --ink2: #0d1c40; --glow: #3b82f6; --ease: cubic-bezier(.22,1,.36,1);
            --shadow: 0 1px 2px rgba(11,19,36,.04), 0 10px 26px -14px rgba(11,19,36,.14);
            --shadow-h: 0 22px 44px -18px rgba(37,99,235,.30), 0 2px 6px rgba(11,19,36,.05);
            background: radial-gradient(1100px 420px at 8% -12%, rgba(59,130,246,.09), transparent 60%), radial-gradient(900px 380px at 100% -5%, rgba(99,102,241,.07), transparent 60%), transparent; }
        .ef-content { padding: 20px 26px 34px; }
        @keyframes efFadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }
        @keyframes efPanelIn { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: none; } }
        @keyframes efSpin { to { transform: rotate(360deg); } }
        @keyframes efShine { 0%, 62% { transform: translateX(-120%); } 100% { transform: translateX(120%); } }
        @keyframes efDot { 0%,100% { box-shadow: 0 0 0 0 color-mix(in srgb, var(--glow) 60%, transparent); } 50% { box-shadow: 0 0 0 6px transparent; } }
        @keyframes efReveal { from { clip-path: inset(0 100% 0 0); } to { clip-path: inset(0 0 0 0); } }
        @keyframes efFloat { 0%,100% { transform: translate(0,0); } 50% { transform: translate(-18px, 12px); } }

        /* ---- top bar: main tabs (left) + filters (right) ---- */
        .ef-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; }
        .ef-tabs { position: relative; margin: 0; gap: 4px; padding: 5px; border-radius: 14px; border-color: rgba(120,160,255,.24); box-shadow: var(--shadow); }
        .ef-ink { position: absolute; left: 0; top: 5px; bottom: 5px; width: 0; border-radius: 10px; background: var(--ink); box-shadow: 0 8px 18px -8px rgba(11,19,36,.65); transition: transform .5s var(--ease), width .5s var(--ease); z-index: 0; pointer-events: none; }
        .ef-tabs:not(.has-ink) .ef-ink, .ef-seg:not(.has-ink) .ef-ink { opacity: 0; }
        .ef-mtab { position: relative; z-index: 1; padding: 9px 17px; border-radius: 10px; font-size: 12.5px; font-weight: 600; color: var(--txt2); transition: color .35s var(--ease), background .2s; }
        .ef-mtab i { font-size: 16px; transition: color .35s, transform .35s var(--ease); }
        .ef-tabs.has-ink .ef-mtab.active { background: transparent; }
        .ef-mtab.active { color: #fff; }
        .ef-mtab.active i { color: #60a5fa; transform: scale(1.08); }
        .ef-mtab:not(.active):hover { background: var(--surface3); color: var(--txt1); }

        .ef-filters { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .ef-seg { position: relative; display: flex; gap: 2px; padding: 4px; background: var(--surface); border: 1px solid rgba(120,160,255,.24); border-radius: 12px; box-shadow: var(--shadow); }
        .ef-seg .ef-ink { top: 4px; bottom: 4px; border-radius: 9px; background: linear-gradient(135deg, #2563eb, #4f46e5); box-shadow: 0 8px 16px -8px rgba(37,99,235,.8); }
        .ef-seg .ef-btn { position: relative; z-index: 1; border: 0; background: transparent; padding: 7px 14px; border-radius: 9px; font-size: 11.5px; color: var(--txt2); transition: color .35s var(--ease); }
        .ef-seg .ef-btn:hover { color: var(--txt1); border: 0; }
        .ef-seg .ef-btn.active { background: transparent; color: #fff; border: 0; }
        .ef-seg:not(.has-ink) .ef-btn.active { background: #2563eb; }
        .ef-zone { position: relative; display: flex; align-items: center; gap: 7px; height: 40px; padding: 0 30px 0 12px; background: var(--surface); border: 1px solid rgba(120,160,255,.24); border-radius: 12px; box-shadow: var(--shadow); transition: border-color .2s, box-shadow .2s; }
        .ef-zone:hover, .ef-zone:focus-within { border-color: #93c5fd; box-shadow: 0 0 0 4px rgba(59,130,246,.12); }
        .ef-zone > i { color: var(--txt3); font-size: 15px; pointer-events: none; }
        .ef-zone > .chev { position: absolute; right: 10px; font-size: 14px; transition: transform .25s; }
        .ef-zone:focus-within > .chev { transform: rotate(180deg); color: #2563eb; }
        .ef-zone select { appearance: none; -webkit-appearance: none; border: 0; background: transparent; height: 100%; padding: 0; outline: none; cursor: pointer; font: 600 12px 'Inter', sans-serif; color: var(--txt1); max-width: 190px; }

        /* ---- greeting row ---- */
        .ef-greet { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; animation: efFadeIn .6s var(--ease) both; }
        .ef-greet-l { display: flex; align-items: center; gap: 13px; min-width: 0; }
        .ef-avatar { position: relative; width: 44px; height: 44px; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 700; color: #fff; background: linear-gradient(135deg, #1e3a8a, #3b82f6 60%, #818cf8); box-shadow: 0 0 0 3px var(--surface-solid), 0 0 0 4px rgba(59,130,246,.24), 0 10px 20px -10px rgba(37,99,235,.7); }
        .ef-avatar::after { content: ''; position: absolute; right: 0; bottom: 1px; width: 11px; height: 11px; border-radius: 50%; background: #22c55e; border: 2px solid var(--surface-solid); }
        .ef-hello { font-size: 12px; color: var(--txt3); font-weight: 500; line-height: 1.2; }
        .ef-hello b { display: block; font-size: 19px; color: var(--txt1); font-weight: 700; margin-top: 2px; }
        .ef-greet-sub { font-size: 11px; color: var(--txt3); font-weight: 500; margin-top: 3px; display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
        .ef-role { font-size: 10px; font-weight: 700; color: #7cc8ff; background: rgba(59,130,246,.14); border: 1px solid rgba(59,130,246,.24); padding: 1px 8px; border-radius: 20px; text-transform: capitalize; }
        .ef-greet-r { display: flex; align-items: center; gap: 10px; }
        .ef-updated { display: inline-flex; align-items: center; gap: 7px; font-size: 11px; color: var(--txt3); font-weight: 500; }
        .ef-updated b { color: var(--txt2); font-weight: 600; }
        .ef-live { width: 7px; height: 7px; border-radius: 50%; background: #22c55e; animation: efPulse 2s infinite; }
        .ef-iconbtn { width: 36px; height: 36px; border-radius: 11px; border: 1px solid rgba(120,160,255,.24); background: var(--surface); color: var(--txt2); display: inline-flex; align-items: center; justify-content: center; font-size: 16px; cursor: pointer; box-shadow: var(--shadow); transition: color .2s, border-color .2s, transform .2s; }
        .ef-iconbtn:hover { color: #2563eb; border-color: #93c5fd; transform: translateY(-1px); }
        .ef-iconbtn.spin i { animation: efSpin .8s linear infinite; }

        /* ---- sub bar: sub-tabs (left) + period chip / custom dates (right) ---- */
        .ef-subbar { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-bottom: 18px; min-height: 40px; }
        .ef-subtabs { margin: 0; gap: 8px; }
        .ef-subtabs:not([hidden]) .ef-tab { animation: efFadeIn .45s var(--ease) both; }
        .ef-subtabs .ef-tab:nth-child(2) { animation-delay: .06s; }
        .ef-subtabs .ef-tab { padding: 9px 16px; border-radius: 11px; border: 1px solid rgba(120,160,255,.24); background: var(--surface); color: var(--txt2); font-size: 12px; font-weight: 600; box-shadow: var(--shadow); transition: background .3s var(--ease), color .3s, border-color .3s, box-shadow .3s, transform .3s var(--ease); }
        .ef-subtabs .ef-tab i { font-size: 15px; transition: color .3s; }
        .ef-subtabs .ef-tab:not(.active):hover { background: var(--surface); color: var(--txt1); border-color: var(--border2); transform: translateY(-2px); }
        .ef-subtabs .ef-tab.active { background: var(--ink); border-color: var(--ink); color: #fff; box-shadow: 0 10px 20px -10px rgba(11,19,36,.7); }
        .ef-subtabs .ef-tab.active i { color: #60a5fa; }
        .ef-subbar-r { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-left: auto; }
        .ef-ptag { display: inline-flex; align-items: center; gap: 7px; height: 38px; padding: 0 13px; background: var(--surface); border: 1px solid rgba(120,160,255,.24); border-radius: 11px; box-shadow: var(--shadow); font-size: 11.5px; font-weight: 600; color: var(--txt2); white-space: nowrap; }
        .ef-ptag i { color: #2563eb; font-size: 15px; }
        #efCustomDates { animation: efFadeIn .35s var(--ease) both; }
        #efFyWrap { animation: efFadeIn .35s var(--ease) both; }
        #efFyWrap select { font-weight: 600; }
        #efCustomDates .ef-date { height: 38px; border-radius: 11px; border-color: rgba(120,160,255,.24); padding: 0 10px; font-weight: 600; box-shadow: var(--shadow); }
        #efCustomDates .ef-date:focus { border-color: #93c5fd; box-shadow: 0 0 0 4px rgba(59,130,246,.12); }
        .ef-apply { height: 38px; padding: 0 16px; border-radius: 11px; background: linear-gradient(135deg, #2563eb, #4f46e5); box-shadow: 0 8px 16px -8px rgba(37,99,235,.8); transition: transform .2s, box-shadow .2s; }
        .ef-apply:hover { transform: translateY(-1px); box-shadow: 0 12px 20px -8px rgba(37,99,235,.8); }

        /* ---- panels ---- */
        .ef-panel.active { animation: efPanelIn .55s var(--ease) both; }
        .ef-panel.active .ef-reveal { animation: none; }
        .ef-panel.active .ef-reveal:not(.in) { opacity: 0; transform: translateY(18px); }
        .ef-panel.active .ef-reveal.in:not(.done) { animation: efUp .75s var(--ease) both; animation-delay: var(--d, 0s); }
        .ef-dashboard.no-io .ef-panel.active .ef-reveal:not(.in) { opacity: 1; transform: none; }

        /* ---- dark hero ---- */
        .ef-hero, .ef-hero.green, .ef-hero.purple, .ef-hero.cyan {
            display: grid; grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr); gap: 18px; align-items: stretch;
            padding: 22px 24px; margin-bottom: 20px; border-radius: 20px; color: #fff; border: 1px solid rgba(255,255,255,.06);
            background: radial-gradient(620px 280px at 12% 125%, color-mix(in srgb, var(--glow) 38%, transparent), transparent 70%),
                        radial-gradient(520px 300px at 105% -25%, color-mix(in srgb, var(--glow) 24%, transparent), transparent 70%),
                        linear-gradient(135deg, #071634 0%, #0c2252 55%, #081a40 100%);
            box-shadow: 0 28px 50px -28px rgba(11,19,36,.75);
        }
        .ef-hero.green { --glow: #22c55e; }
        .ef-hero.purple { --glow: #a855f7; }
        .ef-hero.cyan { --glow: #06b6d4; }
        .ef-hero::after { right: 0; top: 0; inset: 0; width: auto; height: auto; border-radius: 0; pointer-events: none;
            background-image: linear-gradient(rgba(255,255,255,.035) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.035) 1px, transparent 1px);
            background-size: 30px 30px; -webkit-mask-image: radial-gradient(ellipse 70% 90% at 75% 0%, #000, transparent 75%); mask-image: radial-gradient(ellipse 70% 90% at 75% 0%, #000, transparent 75%); }
        .ef-hero::before { content: ''; position: absolute; inset: 0; pointer-events: none; background: linear-gradient(105deg, transparent 38%, rgba(255,255,255,.07) 50%, transparent 62%); animation: efShine 8s ease-in-out infinite 1.2s; }
        .ef-hero-orb { position: absolute; width: 220px; height: 220px; border-radius: 50%; right: 34%; bottom: -120px; background: radial-gradient(circle, color-mix(in srgb, var(--glow) 40%, transparent), transparent 70%); filter: blur(10px); animation: efFloat 9s ease-in-out infinite; pointer-events: none; }
        .ef-hero-main { position: relative; z-index: 1; display: flex; flex-direction: column; min-width: 0; }
        .ef-eyebrow { display: flex; align-items: center; gap: 8px; font-size: 10px; font-weight: 700; letter-spacing: .16em; text-transform: uppercase; color: color-mix(in srgb, var(--glow) 55%, #fff); }
        .ef-eyebrow .dot { width: 7px; height: 7px; border-radius: 50%; background: var(--glow); animation: efDot 2.2s infinite; }
        .ef-hero-big { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-top: 12px; }
        .ef-hero-big b { font-size: 40px; font-weight: 700; line-height: 1; color: #fff; letter-spacing: -.02em; font-variant-numeric: tabular-nums; text-shadow: 0 6px 24px color-mix(in srgb, var(--glow) 45%, transparent); }
        .ef-hero-chip { display: inline-flex; align-items: center; gap: 5px; padding: 5px 10px; border-radius: 20px; font-size: 10.5px; font-weight: 700; color: color-mix(in srgb, var(--glow) 45%, #fff); background: color-mix(in srgb, var(--glow) 16%, transparent); border: 1px solid color-mix(in srgb, var(--glow) 35%, transparent); }
        .ef-hero p, .ef-hero.green p, .ef-hero.purple p { margin: 9px 0 0; font-size: 11.5px; color: #94a3b8; font-weight: 500; }
        .ef-spark { display: block; width: 100%; height: 74px; margin-top: auto; padding-top: 12px; color: var(--glow); overflow: visible; filter: drop-shadow(0 8px 14px color-mix(in srgb, var(--glow) 45%, transparent)); }
        .ef-spark.play { animation: efReveal 1.6s cubic-bezier(.65,0,.35,1) both .15s; }
        .ef-hero-stat { position: relative; z-index: 1; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .ef-hero-stat div.ef-htile { text-align: left; }
        .ef-htile { position: relative; overflow: hidden; min-width: 0; padding: 14px 15px; border-radius: 14px; background: rgba(255,255,255,.045); border: 1px solid rgba(255,255,255,.08); -webkit-backdrop-filter: blur(6px); backdrop-filter: blur(6px); transition: transform .35s var(--ease), background .35s, border-color .35s; }
        .ef-htile::after { content: ''; position: absolute; width: 120px; height: 120px; right: -50px; top: -50px; border-radius: 50%; background: radial-gradient(circle, color-mix(in srgb, var(--glow) 30%, transparent), transparent 70%); opacity: 0; transition: opacity .35s; }
        .ef-htile:hover { transform: translateY(-3px); background: rgba(255,255,255,.075); border-color: color-mix(in srgb, var(--glow) 45%, transparent); }
        .ef-htile:hover::after { opacity: 1; }
        .ef-hero-stat .ef-htile span.lbl, .ef-hero.green .ef-hero-stat span.lbl, .ef-hero.purple .ef-hero-stat span.lbl { display: block; padding-right: 32px; font-size: 9.5px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: #94a3b8; }
        .ef-hero-stat .ef-htile b { display: block; margin-top: 8px; font-size: 22px; font-weight: 700; color: #fff; line-height: 1.1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-variant-numeric: tabular-nums; }
        .ef-htile small { display: block; margin-top: 4px; font-size: 10px; color: #7d8fbf; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ef-htile .ic { position: absolute; right: 12px; top: 12px; width: 28px; height: 28px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 15px; color: color-mix(in srgb, var(--glow) 50%, #fff); background: color-mix(in srgb, var(--glow) 16%, transparent); z-index: 1; }
        /* growth vs same period last year (primary hero pill) */
        .ef-growth { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; color: rgba(120,160,255,.16); background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.14); white-space: nowrap; cursor: default; font-variant-numeric: tabular-nums; transition: transform .3s var(--ease); }
        .ef-growth:hover { transform: translateY(-1px); }
        .ef-growth[hidden] { display: none; }
        .ef-growth i { font-size: 15px; }
        .ef-growth b.gp { font-size: 12.5px !important; font-weight: 700; color: inherit !important; text-shadow: none !important; letter-spacing: 0 !important; line-height: 1 !important; background: none !important; animation: none !important; }
        .ef-growth .ly { color: #94a3b8; font-weight: 500; }
        .ef-growth.up { color: #4ade80; background: rgba(34,197,94,.13); border-color: rgba(74,222,128,.35); }
        .ef-growth.down { color: #f87171; background: rgba(239,68,68,.13); border-color: rgba(248,113,113,.35); }
        .ef-dashboard.is-loading .ef-panel.active .ef-hero b { color: transparent; border-radius: 6px; background: linear-gradient(90deg, rgba(255,255,255,.06) 0, rgba(255,255,255,.16) 40%, rgba(255,255,255,.06) 80%); background-size: 800px 100%; animation: efShimmer 1.2s linear infinite; text-shadow: none; }

        /* ---- cards ---- */
        .ef-card { border-radius: 16px; border-color: rgba(120,160,255,.16); transition: box-shadow .35s var(--ease), transform .35s var(--ease), border-color .35s; }
        .ef-card:hover { transform: translateY(-3px); border-color: rgba(34,211,238,.38); background-image: radial-gradient(460px circle at var(--mx, 50%) var(--my, 0), rgba(59,130,246,.07), transparent 45%); }
        .ef-kicon { border-radius: 12px; box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--tone) 14%, transparent); transition: transform .35s var(--ease); }
        .ef-card:hover .ef-kicon, .ef-card:hover .ef-chicon { transform: scale(1.08) rotate(-4deg); }
        .ef-chicon { border-radius: 10px; transition: transform .35s var(--ease); }
        .ef-kval { font-size: 30px; letter-spacing: -.01em; }
        .ef-slabel { margin: 28px 0 14px; font-size: 11px; color: var(--txt2); letter-spacing: .14em; }
        .ef-slabel::before { content: ''; width: 16px; height: 3px; border-radius: 3px; background: linear-gradient(90deg, #2563eb, #818cf8); flex-shrink: 0; }
        .ef-slabel::after { background: linear-gradient(90deg, rgba(120,160,255,.16), transparent); }
        .ef-chip.active { box-shadow: 0 2px 8px -2px rgba(11,19,36,.18); }
        .ef-loadbar { height: 3px; background: linear-gradient(90deg, #60a5fa, #6366f1, #a855f7); box-shadow: 0 0 12px rgba(99,102,241,.6); }

        @media (max-width: 1100px) {
            .ef-hero, .ef-hero.green, .ef-hero.purple, .ef-hero.cyan { grid-template-columns: 1fr; }
            .ef-hero-big b { font-size: 34px; }
        }
        @media (max-width: 640px) {
            .ef-content { padding: 14px 12px 24px; }
            .ef-top, .ef-filters { width: 100%; }
            .ef-tabs { width: 100%; }
            .ef-hero, .ef-hero.green, .ef-hero.purple, .ef-hero.cyan { padding: 18px; }
            .ef-hero-big b { font-size: 28px; }
            .ef-hero-stat .ef-htile b { font-size: 18px; }
        }
        @media (prefers-reduced-motion: reduce) { .ef-dashboard .ef-reveal { opacity: 1 !important; transform: none !important; } }

        /* ===================== KPI cards v3 ===================== */
        .ef-kgrid, .ef-emp-summary { gap: 14px; }
        .ef-kcard { display: flex; flex-direction: column; padding: 18px 20px 16px; min-height: 178px; isolation: isolate; }
        .ef-kcard::before { display: block; content: ''; position: absolute; left: 0; right: 0; top: 0; height: 3px; width: auto; bottom: auto; z-index: 2;
            background: linear-gradient(90deg, var(--tone), color-mix(in srgb, var(--tone) 35%, #fff)); transform-origin: left; transform: scaleX(.22); transition: transform .6s var(--ease); }
        .ef-kcard:hover::before { transform: scaleX(1); }
        .ef-kcard::after { right: -40px; top: -60px; bottom: auto; width: 190px; height: 190px; opacity: .9; z-index: 0;
            background: radial-gradient(circle, color-mix(in srgb, var(--tone) 13%, transparent), transparent 68%); transition: transform .6s var(--ease), opacity .4s; }
        .ef-kcard:hover::after { transform: scale(1.35); opacity: 1; }
        .ef-kcard:hover { border-color: color-mix(in srgb, var(--tone) 30%, rgba(120,160,255,.16)); box-shadow: 0 24px 44px -22px color-mix(in srgb, var(--tone) 55%, transparent), 0 2px 6px rgba(11,19,36,.04); }
        .ef-khead { gap: 11px; margin-bottom: 16px; }
        .ef-kcard .ef-kicon { width: 40px; height: 40px; border-radius: 12px; font-size: 19px; color: #fff;
            background: linear-gradient(135deg, color-mix(in srgb, var(--tone) 70%, #fff), var(--tone));
            box-shadow: 0 10px 18px -8px color-mix(in srgb, var(--tone) 80%, transparent), inset 0 1px 0 rgba(255,255,255,.35); }
        .ef-kcard .ef-klabel { font-size: 10.5px; color: var(--txt2); letter-spacing: .08em; }
        .ef-kcard .ef-kval { font-size: 32px; font-weight: 700; letter-spacing: -.02em; line-height: 1.05; }
        .ef-kcard .ef-ksub { font-size: 11px; margin-top: 7px; color: var(--txt3); }
        .ef-kcard .ef-trend { margin-top: auto; padding-top: 12px; border-top: 1px dashed rgba(120,160,255,.16); font-size: 11px; gap: 7px; }
        .ef-kcard .ef-ksub + .ef-trend, .ef-kcard .ef-ach + .ef-trend { margin-top: auto; }
        .ef-kcard > .ef-ksub:last-child, .ef-kcard > .ef-mini:last-child { margin-bottom: 2px; }
        .ef-kcard .ef-trend > i { width: 22px; height: 22px; border-radius: 7px; display: inline-flex; align-items: center; justify-content: center; font-size: 13px; background: var(--tone-bg); flex-shrink: 0; }
        .ef-kcard .ef-trend::after { content: ''; flex: 1; }
        .ef-kcard .ef-khead + .ef-kval, .ef-kcard .ef-khead + .ef-ach { margin-top: 2px; }
        .ef-kcard .ef-khead + .ef-kval ~ .ef-trend, .ef-kcard .ef-ach ~ .ef-trend { margin-top: auto; }
        .ef-kcard .ef-kval + .ef-ksub { margin-bottom: 14px; }
        /* achievement / target boxes */
        .ef-target-row { gap: 10px; margin-top: 0; }
        .ef-target-box { padding: 10px 12px; border-radius: 12px; background: rgba(120,160,255,.05); border: 1px solid rgba(120,160,255,.12); transition: border-color .3s, transform .3s var(--ease); }
        .ef-target-box:first-child { background: color-mix(in srgb, var(--tone) 14%, transparent); border-color: color-mix(in srgb, var(--tone) 38%, transparent); }
        .ef-target-box:first-child .ef-target-val { color: color-mix(in srgb, var(--tone) 80%, #e8f0ff); }
        .ef-kcard:hover .ef-target-box { transform: translateY(-1px); }
        .ef-target-lbl { font-size: 9.5px; letter-spacing: .08em; display: flex; align-items: center; gap: 5px; }
        .ef-target-box:first-child .ef-target-lbl::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: var(--tone); }
        .ef-target-val { font-size: 17px; margin-top: 4px; letter-spacing: -.01em; font-variant-numeric: tabular-nums; }
        .ef-kprog { position: relative; height: 7px; margin: 14px 0 2px; border-radius: 7px; background: rgba(120,160,255,.10); overflow: hidden; }
        .ef-kprog > div { height: 100%; border-radius: 7px; background: linear-gradient(90deg, color-mix(in srgb, var(--tone) 45%, #fff), var(--tone)); animation: efGrow 1.2s var(--ease) both .2s; position: relative; overflow: hidden; }
        .ef-kprog > div::after { content: ''; position: absolute; inset: 0; background: linear-gradient(90deg, transparent, rgba(255,255,255,.55), transparent); transform: translateX(-100%); animation: efShine 2.8s ease-in-out infinite 1.4s; }
        .ef-kprog-l { display: flex; justify-content: space-between; font-size: 10px; font-weight: 600; color: var(--txt3); margin-top: 5px; }
        .ef-kprog-l b { color: var(--txt1); font-weight: 700; }
        .ef-kcard [data-kpi="targetGap"], .ef-kcard [data-pr-kpi="targetGap"] { margin-top: auto; }
        .ef-kcard .ef-pill { margin-top: 10px; padding: 5px 10px; font-size: 10.5px; border-radius: 9px; }
        .ef-pill.warn { background: rgba(249,115,22,.12); color: #fdba74; box-shadow: inset 0 0 0 1px #fed7aa; }
        .ef-pill.ok { background: rgba(18,209,142,.12); color: #4ade80; box-shadow: inset 0 0 0 1px rgba(18,209,142,.38); }
        /* progress ring */
        .ef-ach { align-items: center; }
        .ef-ring { width: 84px; height: 84px; }
        .ef-ring svg { width: 84px; height: 84px; overflow: visible; }
        .ef-ring .bg { stroke: color-mix(in srgb, var(--tone) 12%, rgba(120,160,255,.08)); }
        .ef-ring .fg { filter: drop-shadow(0 3px 5px color-mix(in srgb, var(--tone) 55%, transparent)); }
        .ef-ring i { inset: 17px; border-radius: 50%; font-size: 21px; background: var(--tone-bg); box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--tone) 15%, transparent); transition: transform .5s var(--ease); }
        .ef-kcard:hover .ef-ring i { transform: scale(1.1) rotate(-8deg); }
        .ef-kcard .ef-mini { height: 7px; margin-top: auto; }
        .ef-kcard .ef-ksub + .ef-mini { margin-top: 14px; }
        @media (max-width: 640px) { .ef-kcard { min-height: 0; } .ef-kcard .ef-kval { font-size: 28px; } }

        /* ===================== Chart cards v3 ===================== */
        .ef-chart { padding: 18px 20px 18px; display: flex; flex-direction: column; }
        .ef-chtitle { margin: -2px 0 16px; padding-bottom: 14px; border-bottom: 1px dashed rgba(120,160,255,.16); font-size: 13.5px; font-weight: 700; gap: 8px; }
        .ef-chtitle > .ef-tleft { min-width: 0; }
        .ef-chtitle small { font-size: 10.5px; margin-top: 3px; }
        .ef-chicon { width: 36px; height: 36px; border-radius: 11px; font-size: 17px; margin-right: 11px; box-shadow: inset 0 0 0 1px rgba(15,23,42,.05), 0 6px 14px -8px rgba(15,23,42,.25); }
        .ef-badge { display: inline-flex; align-items: center; gap: 5px; padding: 5px 10px; font-size: 10px; border-radius: 20px; white-space: nowrap; box-shadow: inset 0 0 0 1px color-mix(in srgb, currentColor 18%, transparent); }
        .ef-badge::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; opacity: .7; }
        .ef-legend { gap: 6px; margin-bottom: 12px; }
        .ef-legend .ef-legitem { padding: 4px 10px 4px 8px; border-radius: 20px; background: rgba(120,160,255,.05); border: 1px solid rgba(120,160,255,.12); font-size: 10.5px; color: var(--txt2); transition: background .2s, border-color .2s; }
        .ef-legend .ef-legitem:hover { background: var(--surface); border-color: var(--border2); }
        .ef-legsq { width: 9px; height: 9px; border-radius: 3px; }
        .ef-legend .ef-legitem[data-ev-scrollhint] { background: transparent; border-color: transparent; }
        .ef-canvas { height: 220px; }
        .ef-canvas.tall { height: 340px; }
        .ef-chart > .ef-canvas:last-child, .ef-chart > .ef-canvas.tall { margin-top: auto; }
        .ef-empty { min-height: 160px; flex-direction: column; gap: 8px; border-radius: 14px; border: 1.5px dashed rgba(120,160,255,.22); background: repeating-linear-gradient(135deg, rgba(120,160,255,.05) 0 10px, rgba(120,160,255,.03) 10px 20px); color: var(--txt3); }
        .ef-empty::before { content: ''; width: 40px; height: 40px; border-radius: 12px; box-shadow: 0 8px 16px -10px rgba(15,23,42,.35), inset 0 0 0 1px rgba(120,160,255,.16);
            background: linear-gradient(rgba(125,143,191,.45), rgba(125,143,191,.45)) 10px 24px / 5px 8px no-repeat, linear-gradient(#94a3b8, #94a3b8) 18px 16px / 5px 16px no-repeat, linear-gradient(rgba(125,143,191,.45), rgba(125,143,191,.45)) 26px 20px / 5px 12px no-repeat, var(--surface-solid); }
        /* stacked cards next to a long list grow to fill the row, chart takes the spare height */
        .ef-stack { display: flex; flex-direction: column; gap: 14px; }
        .ef-stack > .ef-card { flex: 1 1 0; }
        .ef-g2 { gap: 14px; margin-bottom: 14px; }
        /* leaderboard rows */
        .ef-lb { gap: 6px; }
        .ef-lbrow { padding: 10px 12px; border-radius: 12px; border: 1px solid transparent; transition: background .25s, border-color .25s, box-shadow .25s; }
        .ef-lbrow:hover { background: var(--surface); border-color: rgba(120,160,255,.16); box-shadow: 0 10px 22px -16px rgba(15,23,42,.35); }
        .ef-rank { width: 30px; height: 30px; border-radius: 10px; font-size: 12px; box-shadow: inset 0 0 0 1px rgba(15,23,42,.06); }
        .ef-rank.r1, .ef-rank.r2, .ef-rank.r3 { box-shadow: 0 6px 12px -6px rgba(15,23,42,.4); }
        .ef-lbname { font-size: 12.5px; }
        .ef-lbval { font-size: 12.5px; }
        .ef-lbtrack { height: 6px; }
        .ef-stchips { margin: -2px 0 12px; }
        /* KPI money values must not wrap inside the small target boxes */
        .ef-target-val { font-size: 15px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ef-chip { padding: 5px 11px; border-radius: 7px; font-size: 10.5px; }
        /* Employees hero: secondary / primary split (compact, keeps the hero height) */
        .ef-split { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin-top: 12px; max-width: 620px; }
        .ef-splt { position: relative; min-width: 0; display: grid; grid-template-columns: auto 1fr; align-items: baseline; column-gap: 10px; row-gap: 5px; padding: 9px 12px 10px; border-radius: 12px; background: rgba(255,255,255,.045); border: 1px solid rgba(255,255,255,.08); }
        .ef-splt .k { display: inline-flex; align-items: center; gap: 6px; font-size: 9.5px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: #94a3b8; }
        .ef-splt .k i { width: 7px; height: 7px; border-radius: 50%; background: var(--c); box-shadow: 0 0 0 3px color-mix(in srgb, var(--c) 25%, transparent); }
        .ef-hero .ef-splt b { justify-self: end; font-size: 16px; font-weight: 700; color: #fff; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .ef-splt .t { grid-column: 1 / -1; font-size: 10.5px; color: #94a3b8; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ef-splt .t em { font-style: normal; font-weight: 700; color: var(--pc, rgba(125,143,191,.45)); }
        .ef-splt .bar { grid-column: 1 / -1; height: 4px; border-radius: 4px; background: rgba(255,255,255,.08); overflow: hidden; }
        .ef-splt .bar i { display: block; height: 100%; width: 0; border-radius: 4px; background: linear-gradient(90deg, color-mix(in srgb, var(--c) 55%, #fff), var(--c)); transition: width 1s var(--ease); }
        .ef-splt.sec { --c: #22d3ee; }
        .ef-splt.pri { --c: #4ade80; }
        .ef-spark.ef-spark-sm { height: 52px; }
        @media (max-width: 640px) { .ef-split { grid-template-columns: 1fr; } }
        /* Team order summary: secondary / primary split at the bottom of each card */
        .ef-ksplit { margin-top: auto; padding-top: 12px; border-top: 1px dashed rgba(120,160,255,.16); display: grid; grid-template-columns: 1fr 1fr; gap: 6px 14px; }
        .ef-ksrow { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; min-width: 0; }
        .ef-ksrow .k { display: inline-flex; align-items: center; gap: 6px; font-size: 10.5px; font-weight: 600; color: var(--txt3); white-space: nowrap; }
        .ef-ksrow .k i, .ef-ksbar i { display: inline-block; border-radius: 50%; }
        .ef-ksrow .k i { width: 7px; height: 7px; }
        .ef-ksrow b { font-size: 13.5px; font-weight: 700; color: var(--txt1); white-space: nowrap; font-variant-numeric: tabular-nums; }
        .ef-ksplit i.s { background: #0891b2; }
        .ef-ksplit i.p { background: #16a34a; }
        .ef-ksbar { grid-column: 1 / -1; display: flex; gap: 2px; height: 5px; border-radius: 5px; overflow: hidden; background: rgba(120,160,255,.10); }
        .ef-ksbar i { border-radius: 0; height: 100%; width: 0; transition: width 1s var(--ease); }
        .ef-empctl { display: inline-flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .ef-sortbar { padding: 3px; border-radius: 10px; background: rgba(120,160,255,.08); box-shadow: inset 0 0 0 1px rgba(120,160,255,.10); }

        /* ===================== Duke theme (dark navy / cyan, same as the Duke shell) ===================== */
        .ef-dashboard {
            --surface: rgba(9, 20, 48, .55);
            --surface-solid: #081a40;
            --surface2: rgba(120, 160, 255, .05);
            --surface3: rgba(120, 160, 255, .09);
            --input: rgba(8, 20, 50, .66);
            --border: rgba(120, 160, 255, .16);
            --border2: rgba(120, 160, 255, .28);
            --txt1: #e8f0ff;
            --txt2: #a9bce6;
            --txt3: #7d8fbf;
            --accent: #22d3ee;
            --brand: #22d3ee;
            --brand2: #3b82f6;
            --navy: #0b1d48;
            --glow: #22d3ee;
            --shadow: 0 30px 80px -40px rgba(0, 0, 0, .85);
            --shadow-h: 0 30px 80px -40px rgba(0, 0, 0, .85), 0 0 18px rgba(34, 211, 238, .18);
            margin: 0;
            background: transparent;
            color: var(--txt1);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        .ef-dashboard .ef-content { max-width: 1560px; margin: 0 auto; }
        .ef-hero-big b, .ef-kval, .ef-ekval, .ef-esval, .ef-npdval, .ef-tsum-val, .ef-ststat b, .ef-vstat b,
        .ef-hello b, .ef-ctotal, .ef-hero-stat .ef-htile b, .ef-donut-c b, .ef-pdname { font-family: 'Sora', 'Inter', sans-serif; }

        /* cards: glass panels like the Duke shell */
        .ef-card, .ef-ekcard, .ef-escard {
            background-color: var(--surface);
            border: 1px solid rgba(120, 160, 255, .22);
            -webkit-backdrop-filter: blur(16px); backdrop-filter: blur(16px);
            box-shadow: var(--shadow);
        }
        .ef-card:hover, .ef-ekcard:hover, .ef-escard:hover {
            border-color: rgba(34, 211, 238, .45);
            box-shadow: var(--shadow-h);
            background-image: radial-gradient(460px circle at var(--mx, 50%) var(--my, 0), rgba(34, 211, 238, .07), transparent 45%);
        }
        .ef-kcard:hover { border-color: color-mix(in srgb, var(--tone) 45%, transparent); }
        .ef-kcard { --tone: #22d3ee; --tone-bg: rgba(34, 211, 238, .12); }
        .ef-kcard.green { --tone: #12d18e; --tone-bg: rgba(18, 209, 142, .12); }
        .ef-kcard.amber { --tone: #ffb547; --tone-bg: rgba(255, 181, 71, .12); }
        .ef-kcard.red, .ef-kcard.purple { --tone: #a78bfa; --tone-bg: rgba(139, 92, 246, .14); }
        .ef-kcard.red-t { --tone: #ff5d7a; --tone-bg: rgba(255, 93, 122, .12); }
        .ef-kcard .ef-kicon { color: #061125; }
        .ef-chtitle { color: #fff; border-bottom-color: rgba(90, 130, 220, .2); }
        .ef-kcard .ef-trend, .ef-ksplit { border-top-color: rgba(90, 130, 220, .2); }
        .ef-skufoot { border-top-color: rgba(90, 130, 220, .2); }
        .ef-chicon { box-shadow: inset 0 0 0 1px rgba(120, 160, 255, .18); }

        /* section labels */
        .ef-slabel { font-family: 'Sora', 'Inter', sans-serif; font-size: 9.5px; font-weight: 800; letter-spacing: 2.2px; color: var(--txt3); }
        .ef-slabel::before { background: linear-gradient(90deg, #22d3ee, #3b82f6); box-shadow: 0 0 8px rgba(34, 211, 238, .6); }
        .ef-slabel::after { background: linear-gradient(90deg, rgba(120, 160, 255, .25), transparent); }

        /* main tabs, period segment, zone, chips, inputs */
        .ef-tabs, .ef-seg, .ef-zone, .ef-ptag, .ef-iconbtn, .ef-subtabs .ef-tab, .ef-date, #efCustomDates .ef-date, .ef-stnav {
            background: var(--input);
            border: 1px solid rgba(120, 160, 255, .25);
            color: #a9bce6;
            box-shadow: none;
        }
        .ef-ink, .ef-seg .ef-ink { background: linear-gradient(135deg, #22d3ee, #3b82f6); box-shadow: 0 0 16px rgba(34, 211, 238, .35); }
        .ef-mtab { color: #a9bce6; }
        .ef-mtab.active, .ef-tab.active { color: #061125; }
        .ef-mtab.active i { color: #061125; }
        .ef-tabs:not(.has-ink) .ef-mtab.active, .ef-tab.active { background: linear-gradient(135deg, #22d3ee, #3b82f6); }
        .ef-mtab:not(.active):hover, .ef-tab:not(.active):hover { background: rgba(34, 211, 238, .08); color: #e8f0ff; }
        .ef-seg .ef-btn { color: #a9bce6; }
        .ef-seg .ef-btn:hover { color: #e8f0ff; }
        .ef-seg .ef-btn.active { color: #061125; }
        .ef-seg:not(.has-ink) .ef-btn.active { background: linear-gradient(135deg, #22d3ee, #3b82f6); }
        .ef-btn { background: var(--input); border-color: rgba(120, 160, 255, .25); color: #a9bce6; }
        .ef-subtabs .ef-tab.active { background: rgba(34, 211, 238, .12); border-color: rgba(34, 211, 238, .45); color: #22d3ee; box-shadow: 0 0 16px rgba(34, 211, 238, .18); }
        .ef-subtabs .ef-tab.active i { color: #22d3ee; }
        .ef-subtabs .ef-tab:not(.active):hover { background: rgba(34, 211, 238, .08); border-color: rgba(34, 211, 238, .35); color: #e8f0ff; }
        .ef-zone:hover, .ef-zone:focus-within, .ef-iconbtn:hover, #efCustomDates .ef-date:focus, .ef-psearch input:focus {
            border-color: rgba(34, 211, 238, .45); box-shadow: 0 0 16px rgba(34, 211, 238, .22); color: #22d3ee;
        }
        .ef-zone select { color: #cbd9ff; }
        .ef-zone select option, #efFy option { background: #081a40; color: #e8f0ff; }
        .ef-zone:focus-within > .chev, .ef-ptag i { color: #22d3ee; }
        .ef-date { color-scheme: dark; color: #cbd9ff; }
        .ef-apply { background: linear-gradient(135deg, #22d3ee, #3b82f6); color: #061125; box-shadow: 0 0 16px rgba(34, 211, 238, .3); }
        .ef-apply:hover { box-shadow: 0 0 22px rgba(34, 211, 238, .45); }
        .ef-chip { color: #a9bce6; }
        .ef-chip:hover { color: #e8f0ff; }
        .ef-chip.active { background: rgba(34, 211, 238, .14); color: #22d3ee; box-shadow: inset 0 0 0 1px rgba(34, 211, 238, .35); }
        .ef-sortbar { background: rgba(120, 160, 255, .08); box-shadow: inset 0 0 0 1px rgba(120, 160, 255, .14); }
        .ef-stnav:hover:not(:disabled) { border-color: rgba(34, 211, 238, .45); color: #22d3ee; background: rgba(34, 211, 238, .08); }
        .ef-psearch input { background: var(--input); border-color: rgba(120, 160, 255, .25); color: #e8f0ff; }
        .ef-psearch input::placeholder { color: #7d8fbf; }
        .ef-ptdrop, .ef-ptdrophead { background: #0b1d48; border-color: rgba(120, 160, 255, .25); }
        .ef-ptdrop { box-shadow: 0 24px 60px -20px rgba(0, 0, 0, .9); }
        .ef-ptopt:hover, .ef-ptopt.on, .ef-psitem:hover, .ef-psitem:focus-visible, .ef-segrow:hover, .ef-segrow.hl { background: rgba(34, 211, 238, .08); }
        .ef-ptopt.sel b::after { color: #22d3ee; }

        /* greeting row */
        .ef-avatar { color: #061125; background: linear-gradient(135deg, #22d3ee, #3b82f6); box-shadow: 0 0 0 3px #050e24, 0 0 0 4px rgba(34, 211, 238, .45), 0 0 18px rgba(34, 211, 238, .35); }
        .ef-avatar::after { background: #12d18e; border-color: #050e24; }
        .ef-hello b { color: #fff; }
        .ef-role { color: #22d3ee; background: rgba(34, 211, 238, .08); border-color: rgba(34, 211, 238, .35); }
        .ef-live { background: #22d3ee; box-shadow: 0 0 8px #22d3ee; }

        /* hero */
        .ef-hero, .ef-hero.green, .ef-hero.purple, .ef-hero.cyan { border: 1px solid rgba(120, 160, 255, .25); box-shadow: 0 30px 80px -40px rgba(0, 0, 0, .85); }
        .ef-hero.green { --glow: #12d18e; }

        /* leaderboards / ranks */
        .ef-lbrow:hover { background: rgba(34, 211, 238, .06); border-color: rgba(34, 211, 238, .25); box-shadow: none; }
        .ef-lbval { color: #22d3ee; }
        .ef-lbfill { background: linear-gradient(90deg, #7cc8ff, #22d3ee); box-shadow: 0 0 8px rgba(34, 211, 238, .35); }
        .ef-rank { color: #a9bce6; background: rgba(120, 160, 255, .1); box-shadow: inset 0 0 0 1px rgba(120, 160, 255, .18); }
        .ef-rank.r1 { background: linear-gradient(135deg, #fde68a, #f59e0b); color: #3a2604; }
        .ef-rank.r2 { background: linear-gradient(135deg, #e2e8f0, #94a3b8); color: #0b1d48; }
        .ef-rank.r3 { background: linear-gradient(135deg, #fed7aa, #ea580c); color: #fff; }
        .ef-lbcode { color: #a9bce6; background: rgba(120, 160, 255, .1); }

        /* empty / state boxes: "No data" */
        .ef-empty { background: repeating-linear-gradient(135deg, rgba(120, 160, 255, .04) 0 10px, rgba(120, 160, 255, .02) 10px 20px); border-color: rgba(120, 160, 255, .22); color: #7d8fbf; }
        .ef-empty::before { box-shadow: 0 0 16px rgba(34, 211, 238, .15), inset 0 0 0 1px rgba(120, 160, 255, .25);
            background: linear-gradient(#3b5b9a, #3b5b9a) 10px 24px / 5px 8px no-repeat, linear-gradient(#22d3ee, #22d3ee) 18px 16px / 5px 16px no-repeat, linear-gradient(#3b5b9a, #3b5b9a) 26px 20px / 5px 12px no-repeat, #081a40; }
        .ef-state { background: var(--surface); border-color: rgba(120, 160, 255, .22); color: #a9bce6; }
        .ef-state.error { background: rgba(255, 93, 122, .1); border-color: rgba(255, 93, 122, .38); color: #ff9db0; }
        .ef-attn .names span, .ef-evidle .names span { background: rgba(5, 14, 36, .6); }

        /* misc */
        .ef-dashboard.is-loading .ef-panel.active .ef-kval,
        .ef-dashboard.is-loading .ef-panel.active .ef-target-val { background: linear-gradient(90deg, rgba(120, 160, 255, .08) 0, rgba(120, 160, 255, .18) 40%, rgba(120, 160, 255, .08) 80%); background-size: 800px 100%; }
        .ef-loadbar { background: linear-gradient(90deg, #22d3ee, #3b82f6, #7cc8ff); box-shadow: 0 0 12px rgba(34, 211, 238, .6); }
        .ef-stscroll::-webkit-scrollbar-thumb, .ef-evscroll::-webkit-scrollbar-thumb { background: rgba(120, 160, 255, .3); }
        .ef-dashboard ::-webkit-scrollbar-track { background: transparent; }
    </style>

    <div class="ef-dashboard" data-secondary-url="{{ route('dashboard.secondary-sales') }}" data-product-url="{{ route('dashboard.products') }}" data-primary-products-url="{{ route('dashboard.primary-products') }}" data-dist-search-url="{{ route('dashboard.distributors.search') }}" data-seg-search-url="{{ route('dashboard.segments.search') }}" data-state-search-url="{{ route('dashboard.secondary-states.search') }}" data-pstate-search-url="{{ route('dashboard.primary-states.search') }}" data-pstate-trend-url="{{ route('dashboard.primary-states.trend') }}" data-state-trend-url="{{ route('dashboard.secondary-states.trend') }}" data-seg-trend-url="{{ route('dashboard.segments.trend') }}" data-dist-trend-url="{{ route('dashboard.distributors.trend') }}" data-product-search-url="{{ route('dashboard.products.search') }}" data-product-states-url="{{ route('dashboard.products.states') }}" data-primary-url="{{ route('dashboard.primary-sales') }}" data-employees-url="{{ route('dashboard.employees') }}" data-emp-visits-url="{{ route('dashboard.employee-visits') }}" data-emp-tasks-url="{{ route('dashboard.employee-tasks') }}" data-complaints-url="{{ route('dashboard.complaints') }}" data-emp-search-url="{{ route('dashboard.employees.search') }}" data-emp-trend-url="{{ route('dashboard.employees.trend') }}">
        <div class="ef-loadbar"></div>
        @php
            $efUser = auth()->user();
            $efName = trim((string) ($efUser->name ?? '')) ?: 'there';
            $efParts = preg_split('/\s+/', $efName) ?: [$efName];
            $efFirst = \Illuminate\Support\Str::title($efParts[0]);
            $efInitials = collect($efParts)->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
            $efRole = ($efUser && method_exists($efUser, 'getRoleNames')) ? $efUser->getRoleNames()->first() : null;
        @endphp
        <div class="ef-content">
            <div class="ef-top">
                <div class="ef-tabs" id="efMainTabs" role="tablist">
                    <span class="ef-ink" aria-hidden="true"></span>
                    <button type="button" class="ef-mtab active" data-group="employees" data-tab="employees"><i class="ti ti-users"></i>Employees</button>
                    <button type="button" class="ef-mtab" data-group="sales"><i class="ti ti-chart-line"></i>Sales</button>
                    <button type="button" class="ef-mtab" data-group="product"><i class="ti ti-package"></i>Product</button>
                    <button type="button" class="ef-mtab" data-group="complaints" data-tab="complaints"><i class="ti ti-message-report"></i>Complaints</button>
                    <!-- <button type="button" class="ef-tab" data-tab="heatmap"><i class="ti ti-map"></i>Customer Map</button> -->
                </div>
                <div class="ef-filters">
                    <div class="ef-seg" id="efPeriodSeg">
                        <span class="ef-ink" aria-hidden="true"></span>
                        <button type="button" class="ef-btn active" data-filter="MTD">MTD</button>
                        <button type="button" class="ef-btn" data-filter="YTD">YTD (Apr-Mar)</button>
                        <button type="button" class="ef-btn" data-filter="CUSTOM">Custom</button>
                    </div>
                    @php
                        $efCurrentFy = now()->month >= 4 ? now()->year : now()->year - 1;
                    @endphp
                    {{-- financial year of the YTD filter (current FY = Apr to today, older FYs = full Apr - Mar) --}}
                    <label class="ef-zone ef-fy" id="efFyWrap" title="Financial year" style="display:none">
                        <i class="ti ti-calendar-event"></i>
                        <select id="efFy" aria-label="Financial year">
                            @for ($fy = $efCurrentFy; $fy >= $efCurrentFy - 4; $fy--)
                                <option value="{{ $fy }}">FY {{ substr($fy, -2) }}-{{ substr($fy + 1, -2) }}{{ $fy === $efCurrentFy ? ' (current)' : '' }}</option>
                            @endfor
                        </select>
                        <i class="ti ti-chevron-down chev"></i>
                    </label>
                    <label class="ef-zone" title="Zone">
                        <i class="ti ti-map-2"></i>
                        <select id="efZone" aria-label="Zone">
                            <option value="">All Zones</option>
                            @foreach(($dashboardZones ?? collect()) as $zone)
                                <option value="{{ $zone->id }}">{{ $zone->division_name }}</option>
                            @endforeach
                        </select>
                        <i class="ti ti-chevron-down chev"></i>
                    </label>
                </div>
            </div>

            <div class="ef-greet">
                <div class="ef-greet-l">
                    <span class="ef-avatar">{{ $efInitials ?: 'U' }}</span>
                    <div>
                        <div class="ef-hello"><span id="efHello">Welcome back</span>,<b>{{ $efFirst }}</b></div>
                        <div class="ef-greet-sub">@if($efRole)<span class="ef-role">{{ $efRole }}</span>@endif<span id="efToday">{{ now()->format('l, d M Y') }}</span></div>
                    </div>
                </div>
                <div class="ef-greet-r">
                    <span class="ef-updated"><span class="ef-live"></span>Updated <b id="efUpdated">just now</b></span>
                    <button type="button" class="ef-iconbtn" id="efRefresh" title="Refresh data" aria-label="Refresh data"><i class="ti ti-refresh"></i></button>
                </div>
            </div>

            <div class="ef-subbar">
                <div class="ef-subtabs" data-group="sales" hidden>
                    <button type="button" class="ef-tab active" data-tab="primary"><i class="ti ti-chart-bar"></i>Primary Sales</button>
                    <button type="button" class="ef-tab" data-tab="secondary"><i class="ti ti-trending-up"></i>Secondary Sales</button>
                </div>
                <div class="ef-subtabs" data-group="product" hidden>
                    <button type="button" class="ef-tab active" data-tab="productPrimary" data-panel="product"><i class="ti ti-package-import"></i>Primary Product</button>
                    <button type="button" class="ef-tab" data-tab="product" data-panel="product"><i class="ti ti-package"></i>Secondary Product</button>
                </div>
                <div class="ef-subbar-r">
                    <div id="efCustomDates" style="display:none;align-items:center;gap:6px;flex-wrap:wrap;">
                        <input type="date" id="efFrom" class="ef-date" value="{{ now()->startOfMonth()->format('Y-m-d') }}">
                        <span style="font-size:11px;color:var(--txt3);">to</span>
                        <input type="date" id="efTo" class="ef-date" value="{{ now()->format('Y-m-d') }}">
                        <button type="button" class="ef-apply" id="efApply">Apply</button>
                    </div>
                    <span class="ef-ptag"><i class="ti ti-calendar-event"></i><span id="efPeriodTag">MTD</span></span>
                </div>
            </div>

            <div id="efLoading" class="ef-state">Loading dashboard data...</div>
            <div id="efError" class="ef-state error"></div>

            <div id="ef-secondary" class="ef-panel">
                <div class="ef-hero ef-reveal">
                    <span class="ef-hero-orb"></span>
                    <div class="ef-hero-main">
                        <div class="ef-eyebrow"><span class="dot"></span>Duke &middot; Secondary Sales</div>
                        <div class="ef-hero-big"><b data-hero="sales">-</b><span class="ef-hero-chip"><i class="ti ti-calendar"></i><span data-badge>-</span></span></div>
                        <p>Secondary customer performance</p>
                        <svg class="ef-spark" viewBox="0 0 600 80" preserveAspectRatio="none" aria-hidden="true"></svg>
                    </div>
                    <div class="ef-hero-stat">
                        <div class="ef-htile"><span class="lbl">Achievement</span><i class="ti ti-target-arrow ic"></i><b data-mirror='[data-kpi="overallAchievementPercent"]'>-</b><small>of secondary target</small></div>
                        <div class="ef-htile"><span class="lbl">Active customers</span><i class="ti ti-user-check ic"></i><b data-mirror='[data-kpi="activeCustomers"]'>-</b><small>ordered in last 12 months</small></div>
                        <div class="ef-htile"><span class="lbl">Top 10 orders</span><i class="ti ti-shopping-cart ic"></i><b data-hero="orders">-</b><small>from top 10 customers</small></div>
                        <div class="ef-htile"><span class="lbl">States (Top 10)</span><i class="ti ti-map-pin ic"></i><b data-hero="states">-</b><small>covered by top customers</small></div>
                    </div>
                </div>

                <div class="ef-slabel">Key Metrics</div>
                <div class="ef-kgrid">
                    <div class="ef-card ef-kcard ef-reveal" style="--d:.05s">
                        <div class="ef-khead"><span class="ef-kicon"><i class="ti ti-users"></i></span><span class="ef-klabel">Total Registrations</span></div>
                        <div class="ef-kval" data-kpi="totalRegistrations">-</div>
                        <div class="ef-ksub">All secondary customer types</div>
                        <div class="ef-trend"><i class="ti ti-database"></i>Total registered base</div>
                    </div>
                    <div class="ef-card ef-kcard green ef-reveal" style="--d:.12s">
                        <div class="ef-khead"><span class="ef-kicon"><i class="ti ti-user-check"></i></span><span class="ef-klabel">Active Customers</span></div>
                        <div class="ef-kval" data-kpi="activeCustomers">-</div>
                        <div class="ef-ksub">At least 1 order in last 12 months</div>
                        <div class="ef-trend"><i class="ti ti-activity"></i><span data-kpi="activeShare">Rolling activity rule</span></div>
                    </div>
                    <div class="ef-card ef-kcard amber ef-reveal" style="--d:.19s">
                        <div class="ef-khead"><span class="ef-kicon"><i class="ti ti-coin-rupee"></i></span><span class="ef-klabel">Secondary Sales</span></div>
                        <div class="ef-target-row">
                            <div class="ef-target-box">
                                <div class="ef-target-lbl">Achievement</div>
                                <div class="ef-target-val" data-kpi="secondarySalesAchievement">-</div>
                            </div>
                            <div class="ef-target-box">
                                <div class="ef-target-lbl">Target</div>
                                <div class="ef-target-val" data-kpi="secondarySalesTarget">-</div>
                            </div>
                        </div>
                        <div data-kpi="targetGap"></div>
                    </div>
                    <div class="ef-card ef-kcard purple ef-reveal" style="--d:.26s" data-kpi="achCard">
                        <div class="ef-khead"><span class="ef-kicon"><i class="ti ti-target-arrow"></i></span><span class="ef-klabel">Overall Achievement</span></div>
                        <div class="ef-ach">
                            <div>
                                <div class="ef-kval" data-kpi="overallAchievementPercent">-</div>
                                <div class="ef-ksub" data-kpi="targetSub">vs target</div>
                            </div>
                            <div class="ef-ring">
                                <svg width="74" height="74" viewBox="0 0 74 74"><circle class="bg" cx="37" cy="37" r="31"/><circle class="fg" data-kpi="ring" cx="37" cy="37" r="31" stroke-dasharray="194.8" stroke-dashoffset="194.8"/></svg>
                                <i class="ti ti-trophy"></i>
                            </div>
                        </div>
                        <div class="ef-trend"><i class="ti ti-refresh"></i>Target recalculates by period</div>
                    </div>
                </div>

                <div class="ef-slabel">Customer Registration Breakdown</div>
                <div class="ef-cgrid" id="efBreakdown"></div>
                <div class="ef-note"><i class="ti ti-info-circle"></i> Registration totals are lifetime totals; active status is rolling 12 months because the business rule is activity-based.</div>

                <div class="ef-slabel">Performance Charts</div>
                <div class="ef-g2">
                    <div class="ef-card ef-chart ef-reveal" style="--d:.05s">
                        <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(255,181,71,.16);color:#d97706;"><i class="ti ti-crown"></i></span><span>Top 10 customers<small>Ranked by sales order value, with state</small></span></span><span class="ef-badge" data-badge></span></div>
                        <div class="ef-stchips" id="sTopStates"></div>
                        <div class="ef-empty" data-empty="sTop">No customer sales found for this period</div>
                        <div class="ef-lb" id="sTop"></div>
                    </div>
                    <div class="ef-stack">
                        <div class="ef-card ef-chart ef-tcard ef-reveal" style="--d:.12s">
                            <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon"><i class="ti ti-target"></i></span><span>Sales vs target<small>Month-wise achievement against target</small></span></span><span class="ef-badge" data-badge></span></div>
                            <div class="ef-legend"><span class="ef-legitem"><span class="ef-legsq" style="background:linear-gradient(#3b82f6,#7cc8ff);"></span>Achievement</span><span class="ef-legitem"><span class="ef-legsq" style="background:rgba(120,160,255,.16);border:1px solid rgba(125,143,191,.45);"></span>Target</span></div>
                            <div class="ef-empty" data-empty="sTarget">No sales or target found for this period</div>
                            <div class="ef-canvas"><canvas id="sTarget"></canvas></div>
                        </div>
                        <div class="ef-card ef-chart ef-tcard ef-reveal" style="--d:.19s">
                            <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(34,211,238,.12);color:#0891b2;"><i class="ti ti-chart-line"></i></span><span>Total sales trend<small>Secondary order value over the period</small></span></span><span class="ef-badge" data-badge></span></div>
                            <div class="ef-empty" data-empty="sTrend">No sales trend found for this period</div>
                            <div class="ef-canvas"><canvas id="sTrend"></canvas></div>
                        </div>
                    </div>
                </div>
                <div class="ef-g2">
                    <div class="ef-card ef-chart ef-reveal" style="--d:.05s">
                        <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(139,92,246,.14);color:#7c3aed;"><i class="ti ti-calendar-stats"></i></span><span>Year-on-year growth<small>Monthly sales across financial years</small></span></span><span class="ef-badge purple">FY comparison</span></div>
                        <div class="ef-legend" id="sYoyLegend"></div>
                        <div class="ef-empty" data-empty="sYoy">No year-on-year sales found</div>
                        <div class="ef-canvas tall"><canvas id="sYoy"></canvas></div>
                    </div>
                    <div class="ef-card ef-chart ef-reveal" style="--d:.12s">
                        <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(18,209,142,.12);color:#16a34a;"><i class="ti ti-map-2"></i></span><span>Zone-wise sales<small>Sorted by achievement, % of target shown</small></span></span><span class="ef-badge" data-badge></span></div>
                        <div class="ef-legend"><span class="ef-legitem"><span class="ef-legsq" style="background:linear-gradient(90deg,#86efac,#16a34a);"></span>Achievement</span><span class="ef-legitem"><span class="ef-legsq" style="background:rgba(120,160,255,.16);border:1px solid rgba(125,143,191,.45);"></span>Target</span></div>
                        <div class="ef-empty" data-empty="sRegion">No zone-wise sales found for this period</div>
                        <div class="ef-canvas tall"><canvas id="sRegion"></canvas></div>
                    </div>
                </div>
                <div class="ef-card ef-chart ef-reveal ef-stcard" id="sStatesCard" style="--d:.05s;margin-top:12px;--tone:#0891b2;--tone-bg:rgba(34,211,238,.12);">
                    <div class="ef-chtitle">
                        <span class="ef-tleft"><span class="ef-chicon" style="background:rgba(34,211,238,.12);color:#0891b2;"><i class="ti ti-map-2"></i></span><span>All states &ndash; secondary sales<small>Sale by state &middot; click a bar to open its trend below</small></span></span>
                        <span class="ef-stctl">
                            <span class="ef-sortbar"><button type="button" class="ef-chip active" data-st-sort="value">Top sale</button><button type="button" class="ef-chip" data-st-sort="name">A&ndash;Z</button></span>
                            <button type="button" class="ef-stnav" data-st-nav="-1" title="Scroll left" aria-label="Scroll states left" disabled><i class="ti ti-chevron-left"></i></button>
                            <button type="button" class="ef-stnav" data-st-nav="1" title="Scroll right" aria-label="Scroll states right" disabled><i class="ti ti-chevron-right"></i></button>
                            <span class="ef-badge" data-badge></span>
                        </span>
                    </div>
                    <div class="ef-ststats" data-st-stats></div>
                    <div class="ef-legend" data-st-legend></div>
                    <div class="ef-empty" data-empty="sStates">No state-wise secondary sales found for this period</div>
                    <div class="ef-stwrap"><div class="ef-stscroll"><div class="ef-stinner"><canvas id="sStates"></canvas></div></div></div>
                </div>
                <div class="ef-card ef-chart ef-reveal ef-ptcard" id="stTrendCard" style="--d:.05s;margin-top:12px">
                    <div class="ef-chtitle ef-pthead">
                        <span class="ef-tleft"><span class="ef-chicon" style="background:rgba(34,211,238,.12);color:#0891b2;"><i class="ti ti-map-pin"></i></span><span><span id="stTrendTitle">State-wise secondary sales</span><small id="stTrendSub">Search a state to see its secondary sale trend</small></span></span>
                        <div class="ef-ptpick">
                            <div class="ef-psearch has-toggle">
                                <i class="ti ti-search"></i>
                                <input type="search" id="stTrendSearch" placeholder="Select or search state…" autocomplete="off" aria-label="Select or search state for secondary sales trend" role="combobox" aria-expanded="false" aria-controls="stTrendDrop">
                                <button type="button" id="stTrendClear" class="ef-ptclear" title="Clear" hidden><i class="ti ti-x"></i></button>
                                <button type="button" id="stTrendToggle" class="ef-pttoggle" title="Show all states" aria-label="Show all states" aria-expanded="false"><i class="ti ti-chevron-down"></i></button>
                            </div>
                            <div class="ef-ptdrop" id="stTrendDrop" role="listbox" hidden></div>
                        </div>
                    </div>
                    <div class="ef-ptsum" id="stTrendSum"></div>
                    <div class="ef-empty" id="stTrendEmpty" style="display:flex">Search a state above – the trend follows the MTD / YTD / date and zone filters</div>
                    <div class="ef-canvas tall" id="stTrendBox" style="display:none"><canvas id="stTrend"></canvas></div>
                </div>
            </div>

            <div id="ef-primary" class="ef-panel ef-tone-green">
                <div class="ef-hero green ef-reveal">
                    <span class="ef-hero-orb"></span>
                    <div class="ef-hero-main">
                        <div class="ef-eyebrow"><span class="dot"></span>Duke &middot; Primary Sales</div>
                        <div class="ef-hero-big"><b data-pr-hero="sales">-</b><span class="ef-hero-chip"><i class="ti ti-calendar"></i><span data-badge>-</span></span><span class="ef-growth" data-pr-hero="growth" hidden></span></div>
                        <p>Dealer invoicing &amp; branch performance &middot; net sales</p>
                        <svg class="ef-spark" viewBox="0 0 600 80" preserveAspectRatio="none" aria-hidden="true"></svg>
                    </div>
                    <div class="ef-hero-stat">
                        <div class="ef-htile"><span class="lbl">Achievement</span><i class="ti ti-target-arrow ic"></i><b data-mirror='[data-pr-kpi="percent"]'>-</b><small>of primary target</small></div>
                        <div class="ef-htile"><span class="lbl">Invoices</span><i class="ti ti-file-invoice ic"></i><b data-pr-hero="invoices">-</b><small>unique invoice numbers</small></div>
                        <div class="ef-htile"><span class="lbl">Quantity</span><i class="ti ti-packages ic"></i><b data-mirror='[data-pr-kpi="qty"]'>-</b><small>units invoiced (Nos)</small></div>
                        <div class="ef-htile"><span class="lbl">States (Top 10)</span><i class="ti ti-map-pin ic"></i><b data-pr-hero="states">-</b><small>covered by top dealers</small></div>
                    </div>
                </div>

                <div class="ef-slabel">Key Metrics</div>
                <div class="ef-kgrid">
                    <div class="ef-card ef-kcard green ef-reveal" style="--d:.05s">
                        <div class="ef-khead"><span class="ef-kicon"><i class="ti ti-coin-rupee"></i></span><span class="ef-klabel">Primary Sales</span></div>
                        <div class="ef-target-row">
                            <div class="ef-target-box">
                                <div class="ef-target-lbl">Achievement</div>
                                <div class="ef-target-val" data-pr-kpi="achievement">-</div>
                            </div>
                            <div class="ef-target-box">
                                <div class="ef-target-lbl">Target</div>
                                <div class="ef-target-val" data-pr-kpi="target">-</div>
                            </div>
                        </div>
                        <div data-pr-kpi="targetGap"></div>
                    </div>
                    <div class="ef-card ef-kcard ef-reveal" style="--d:.12s" data-pr-kpi="achCard">
                        <div class="ef-khead"><span class="ef-kicon"><i class="ti ti-target-arrow"></i></span><span class="ef-klabel">Overall Achievement</span></div>
                        <div class="ef-ach">
                            <div>
                                <div class="ef-kval" data-pr-kpi="percent">-</div>
                                <div class="ef-ksub" data-pr-kpi="targetSub">vs target</div>
                            </div>
                            <div class="ef-ring">
                                <svg width="74" height="74" viewBox="0 0 74 74"><circle class="bg" cx="37" cy="37" r="31"/><circle class="fg" data-pr-kpi="ring" cx="37" cy="37" r="31" stroke-dasharray="194.8" stroke-dashoffset="194.8"/></svg>
                                <i class="ti ti-trophy"></i>
                            </div>
                        </div>
                        <div class="ef-trend"><i class="ti ti-refresh"></i>Target recalculates by period</div>
                    </div>
                    <div class="ef-card ef-kcard amber ef-reveal" style="--d:.19s">
                        <div class="ef-khead"><span class="ef-kicon"><i class="ti ti-file-invoice"></i></span><span class="ef-klabel">Total Invoices</span></div>
                        <div class="ef-kval" data-pr-kpi="invoices">-</div>
                        <div class="ef-ksub">Unique invoice numbers in period</div>
                        <div class="ef-trend"><i class="ti ti-receipt"></i><span data-pr-kpi="avgInvoice">Avg invoice value</span></div>
                    </div>
                    <div class="ef-card ef-kcard purple ef-reveal" style="--d:.26s">
                        <div class="ef-khead"><span class="ef-kicon"><i class="ti ti-packages"></i></span><span class="ef-klabel">Total Quantity</span></div>
                        <div class="ef-kval" data-pr-kpi="qty">-</div>
                        <div class="ef-ksub">Units invoiced (Nos)</div>
                        <div class="ef-trend"><i class="ti ti-box"></i><span data-pr-kpi="avgQty">Per invoice</span></div>
                    </div>
                </div>

                <div class="ef-slabel">Performance Charts</div>
                <div class="ef-g2">
                    <div class="ef-card ef-chart ef-reveal" style="--d:.05s">
                        <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(255,181,71,.16);color:#d97706;"><i class="ti ti-crown"></i></span><span>Top 10 dealers<small>Ranked by net invoice value, with state</small></span></span><span class="ef-badge green" data-badge></span></div>
                        <div class="ef-stchips" id="prTopStates"></div>
                        <div class="ef-empty" data-empty="prTop">No dealer sales found for this period</div>
                        <div class="ef-lb green" id="prTop"></div>
                    </div>
                    <div class="ef-stack">
                        <div class="ef-card ef-chart ef-tcard ef-reveal" style="--d:.12s">
                            <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(18,209,142,.12);color:#16a34a;"><i class="ti ti-target"></i></span><span>Sales vs target<small>Month-wise achievement against target</small></span></span><span class="ef-badge green" data-badge></span></div>
                            <div class="ef-tsum" id="prTargetSum">
                                <div class="ef-tsum-grid">
                                    <div class="ef-tsum-item"><div class="ef-tsum-label">Total target</div><div class="ef-tsum-val" data-pr-tsum="target">-</div></div>
                                    <div class="ef-tsum-item ach"><div class="ef-tsum-label">Total achievement</div><div class="ef-tsum-val" data-pr-tsum="achievement">-</div></div>
                                    <div class="ef-tsum-item"><div class="ef-tsum-label">Achieved</div><div class="ef-tsum-val" data-pr-tsum="percent">-</div></div>
                                </div>
                                <div class="ef-tsum-bar"><div class="ef-tsum-fill" data-pr-tsum="fill"></div></div>
                                <div class="ef-tsum-note" data-pr-tsum="note"></div>
                            </div>
                            <div class="ef-legend"><span class="ef-legitem"><span class="ef-legsq" style="background:linear-gradient(#4ade80,#4ade80);"></span>Achievement</span><span class="ef-legitem"><span class="ef-legsq" style="background:rgba(120,160,255,.16);border:1px solid rgba(125,143,191,.45);"></span>Target</span></div>
                            <div class="ef-empty" data-empty="prTarget">No primary sales or target found for this period</div>
                            <div class="ef-canvas"><canvas id="prTarget"></canvas></div>
                        </div>
                        <div class="ef-card ef-chart ef-tcard ef-reveal" style="--d:.19s">
                            <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(16,185,129,.12);color:#059669;"><i class="ti ti-chart-line"></i></span><span>Total sales trend<small>Primary net value over the period</small></span></span><span class="ef-badge green" data-badge></span></div>
                            <div class="ef-tsum" id="prTrendSum">
                                <div class="ef-tsum-grid">
                                    <div class="ef-tsum-item ach"><div class="ef-tsum-label">Total sales</div><div class="ef-tsum-val" data-pr-trsum="total">-</div><div class="ef-tsum-sub" data-pr-trsum="months"></div></div>
                                    <div class="ef-tsum-item"><div class="ef-tsum-label">Monthly average</div><div class="ef-tsum-val" data-pr-trsum="avg">-</div><div class="ef-tsum-sub">Per month in period</div></div>
                                    <div class="ef-tsum-item"><div class="ef-tsum-label">Best month</div><div class="ef-tsum-val" data-pr-trsum="best">-</div><div class="ef-tsum-sub" data-pr-trsum="bestLabel"></div></div>
                                </div>
                            </div>
                            <div class="ef-empty" data-empty="prTrend">No primary sales trend found for this period</div>
                            <div class="ef-canvas"><canvas id="prTrend"></canvas></div>
                        </div>
                    </div>
                </div>
                <div class="ef-g2">
                    <div class="ef-card ef-chart ef-reveal" style="--d:.05s">
                        <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(139,92,246,.14);color:#7c3aed;"><i class="ti ti-calendar-stats"></i></span><span>Year-on-year growth<small>Monthly sales across financial years</small></span></span><span class="ef-badge purple">FY comparison</span></div>
                        <div class="ef-legend" id="prYoyLegend"></div>
                        <div class="ef-empty" data-empty="prYoy">No primary year-on-year sales found</div>
                        <div class="ef-canvas tall"><canvas id="prYoy"></canvas></div>
                    </div>
                    <div class="ef-card ef-chart ef-reveal" style="--d:.12s">
                        <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon"><i class="ti ti-map-2"></i></span><span>Zone-wise sales<small>Sorted by achievement, % of target shown</small></span></span><span class="ef-badge" data-badge></span></div>
                        <div class="ef-legend"><span class="ef-legitem"><span class="ef-legsq" style="background:linear-gradient(90deg,#93c5fd,#2563eb);"></span>Achievement</span><span class="ef-legitem"><span class="ef-legsq" style="background:rgba(120,160,255,.16);border:1px solid rgba(125,143,191,.45);"></span>Target</span></div>
                        <div class="ef-empty" data-empty="prRegion">No primary zone-wise sales found for this period</div>
                        <div class="ef-canvas tall"><canvas id="prRegion"></canvas></div>
                    </div>
                </div>
                <div class="ef-card ef-chart ef-reveal ef-stcard" id="prStatesCard" style="--d:.05s;margin-top:12px;--tone:#ea580c;--tone-bg:rgba(249,115,22,.12);">
                    <div class="ef-chtitle">
                        <span class="ef-tleft"><span class="ef-chicon" style="background:rgba(249,115,22,.12);color:#ea580c;"><i class="ti ti-map-2"></i></span><span>All states &ndash; primary sales<small>Sale by state &middot; click a bar to open its trend below</small></span></span>
                        <span class="ef-stctl">
                            <span class="ef-sortbar"><button type="button" class="ef-chip active" data-st-sort="value">Top sale</button><button type="button" class="ef-chip" data-st-sort="name">A&ndash;Z</button></span>
                            <button type="button" class="ef-stnav" data-st-nav="-1" title="Scroll left" aria-label="Scroll states left" disabled><i class="ti ti-chevron-left"></i></button>
                            <button type="button" class="ef-stnav" data-st-nav="1" title="Scroll right" aria-label="Scroll states right" disabled><i class="ti ti-chevron-right"></i></button>
                            <span class="ef-badge" data-badge></span>
                        </span>
                    </div>
                    <div class="ef-ststats" data-st-stats></div>
                    <div class="ef-legend" data-st-legend></div>
                    <div class="ef-empty" data-empty="prStates">No state-wise primary sales found for this period</div>
                    <div class="ef-stwrap"><div class="ef-stscroll"><div class="ef-stinner"><canvas id="prStates"></canvas></div></div></div>
                </div>
                <div class="ef-card ef-chart ef-reveal ef-ptcard" id="pstTrendCard" style="--d:.05s;margin-top:12px">
                    <div class="ef-chtitle ef-pthead">
                        <span class="ef-tleft"><span class="ef-chicon" style="background:rgba(249,115,22,.12);color:#ea580c;"><i class="ti ti-map-pin"></i></span><span><span id="pstTrendTitle">State-wise primary sales</span><small id="pstTrendSub">Select a state to see its primary sale trend</small></span></span>
                        <div class="ef-ptpick">
                            <div class="ef-psearch has-toggle">
                                <i class="ti ti-search"></i>
                                <input type="search" id="pstTrendSearch" placeholder="Select or search state…" autocomplete="off" aria-label="Select or search state for primary sales trend" role="combobox" aria-expanded="false" aria-controls="pstTrendDrop">
                                <button type="button" id="pstTrendClear" class="ef-ptclear" title="Clear" hidden><i class="ti ti-x"></i></button>
                                <button type="button" id="pstTrendToggle" class="ef-pttoggle" title="Show all states" aria-label="Show all states" aria-expanded="false"><i class="ti ti-chevron-down"></i></button>
                            </div>
                            <div class="ef-ptdrop" id="pstTrendDrop" role="listbox" hidden></div>
                        </div>
                    </div>
                    <div class="ef-ptsum" id="pstTrendSum"></div>
                    <div class="ef-empty" id="pstTrendEmpty" style="display:flex">Select a state above – the trend follows the MTD / YTD / date and zone filters</div>
                    <div class="ef-canvas tall" id="pstTrendBox" style="display:none"><canvas id="pstTrend"></canvas></div>
                </div>
                <div class="ef-card ef-chart ef-reveal ef-ptcard" id="dTrendCard" style="--d:.05s;margin-top:12px">
                    <div class="ef-chtitle ef-pthead">
                        <span class="ef-tleft"><span class="ef-chicon" style="background:rgba(18,209,142,.12);color:#16a34a;"><i class="ti ti-building-warehouse"></i></span><span><span id="dTrendTitle">Distributor trend</span><small id="dTrendSub">Search a distributor to see their primary sale trend</small></span></span>
                        <div class="ef-ptpick">
                            <div class="ef-psearch">
                                <i class="ti ti-search"></i>
                                <input type="search" id="dTrendSearch" placeholder="Search distributor by name or dealer code…" autocomplete="off" aria-label="Search distributor for trend" role="combobox" aria-expanded="false" aria-controls="dTrendDrop">
                                <button type="button" id="dTrendClear" title="Clear" hidden><i class="ti ti-x"></i></button>
                            </div>
                            <div class="ef-ptdrop" id="dTrendDrop" role="listbox" hidden></div>
                        </div>
                    </div>
                    <div class="ef-ptsum" id="dTrendSum"></div>
                    <div class="ef-empty" id="dTrendEmpty" style="display:flex">Search a distributor above – the trend follows the MTD / YTD / date filter</div>
                    <div class="ef-canvas tall" id="dTrendBox" style="display:none"><canvas id="dTrend"></canvas></div>
                </div>
            </div>

            <div id="ef-product" class="ef-panel">
                <div class="ef-hero purple ef-reveal">
                    <span class="ef-hero-orb"></span>
                    <div class="ef-hero-main">
                        <div class="ef-eyebrow"><span class="dot"></span>Duke &middot; Product Analytics</div>
                        <div class="ef-hero-big"><b data-pd-hero="sales">-</b><span class="ef-hero-chip"><i class="ti ti-calendar"></i><span data-badge>-</span></span></div>
                        <p>SKU, segment &amp; movement insights from <span data-pd-src>secondary orders</span></p>
                        <svg class="ef-spark" viewBox="0 0 600 80" preserveAspectRatio="none" aria-hidden="true"></svg>
                    </div>
                    <div class="ef-hero-stat">
                        <div class="ef-htile"><span class="lbl">Units sold</span><i class="ti ti-packages ic"></i><b data-pd-hero="qty">-</b><small>total quantity (Nos)</small></div>
                        <div class="ef-htile"><span class="lbl">SKUs sold</span><i class="ti ti-barcode ic"></i><b data-pd-hero="sold">-</b><small>distinct SKUs moving</small></div>
                        <div class="ef-htile"><span class="lbl">NPD sales</span><i class="ti ti-sparkles ic"></i><b data-mirror='[data-pd-npd="sales"]'>-</b><small>new products, last 12 months</small></div>
                        <div class="ef-htile"><span class="lbl">Top segment</span><i class="ti ti-category ic"></i><b data-mirror='[data-pd-kpi="topSegment"]'>-</b><small>by product sales</small></div>
                    </div>
                </div>

                <div class="ef-slabel">Key Metrics</div>
                <div class="ef-kgrid">
                    <div class="ef-card ef-kcard purple ef-reveal" style="--d:.05s">
                        <div class="ef-khead"><span class="ef-kicon"><i class="ti ti-coin-rupee"></i></span><span class="ef-klabel">Product Sales</span></div>
                        <div class="ef-kval" data-pd-kpi="sales">-</div>
                        <div class="ef-ksub" data-pd-src-sales>Order value across all SKUs</div>
                        <div class="ef-trend"><i class="ti ti-receipt"></i><span data-pd-kpi="avgPrice">Avg value per unit</span></div>
                    </div>
                    <div class="ef-card ef-kcard ef-reveal" style="--d:.12s">
                        <div class="ef-khead"><span class="ef-kicon"><i class="ti ti-packages"></i></span><span class="ef-klabel">Units Sold</span></div>
                        <div class="ef-kval" data-pd-kpi="qty">-</div>
                        <div class="ef-ksub" data-pd-src-qty>Total ordered quantity (Nos)</div>
                        <div class="ef-trend"><i class="ti ti-box"></i><span data-pd-kpi="avgQty">Per SKU</span></div>
                    </div>
                    <div class="ef-card ef-kcard green ef-reveal" style="--d:.19s">
                        <div class="ef-khead"><span class="ef-kicon"><i class="ti ti-barcode"></i></span><span class="ef-klabel">SKU Coverage</span></div>
                        <div class="ef-ach">
                            <div>
                                <div class="ef-kval" data-pd-kpi="sold">-</div>
                                <div class="ef-ksub" data-pd-kpi="catalogSub">of active catalogue</div>
                            </div>
                            <div class="ef-ring">
                                <svg width="74" height="74" viewBox="0 0 74 74"><circle class="bg" cx="37" cy="37" r="31"/><circle class="fg" data-pd-kpi="ring" cx="37" cy="37" r="31" stroke-dasharray="194.8" stroke-dashoffset="194.8"/></svg>
                                <i class="ti ti-barcode"></i>
                            </div>
                        </div>
                        <div class="ef-trend"><i class="ti ti-chart-pie"></i><span data-pd-kpi="coverage">Catalogue moving</span></div>
                    </div>
                    <div class="ef-card ef-kcard amber ef-reveal" style="--d:.26s">
                        <div class="ef-khead"><span class="ef-kicon"><i class="ti ti-category"></i></span><span class="ef-klabel">Top Segment</span></div>
                        <div class="ef-kval ef-kval-text" data-pd-kpi="topSegment">-</div>
                        <div class="ef-ksub" data-pd-kpi="topSegmentSub">Share of product sales</div>
                        <div class="ef-trend"><i class="ti ti-layers-subtract"></i><span data-pd-kpi="segments">Segments</span></div>
                    </div>
                </div>

                <div class="ef-slabel">NPD Performance <span class="ef-npd" style="margin-left:2px;">New products launched in last 12 months</span></div>
                <div class="ef-npdgrid">
                    <div class="ef-card ef-npdtile ef-reveal" style="--d:.05s">
                        <span class="ef-kicon"><i class="ti ti-sparkles"></i></span>
                        <div><div class="ef-npdval" data-pd-npd="sales">-</div><div class="ef-npdlbl">NPD Sales</div></div>
                        <div class="ef-npdshare"><b data-pd-npd="salesShare">-</b><span>of product sales</span><div class="ef-mini"><div data-pd-npd="salesBar"></div></div></div>
                    </div>
                    <div class="ef-card ef-npdtile ef-reveal" style="--d:.12s">
                        <span class="ef-kicon"><i class="ti ti-packages"></i></span>
                        <div><div class="ef-npdval" data-pd-npd="qty">-</div><div class="ef-npdlbl">NPD Units Sold</div></div>
                        <div class="ef-npdshare"><b data-pd-npd="qtyShare">-</b><span>of units sold</span><div class="ef-mini"><div data-pd-npd="qtyBar"></div></div></div>
                    </div>
                    <div class="ef-card ef-npdtile ef-reveal" style="--d:.19s">
                        <span class="ef-kicon"><i class="ti ti-rocket"></i></span>
                        <div><div class="ef-npdval" data-pd-npd="skus">-</div><div class="ef-npdlbl">NPD SKUs Sold</div></div>
                        <div class="ef-npdshare"><b data-pd-npd="skuShare">-</b><span data-pd-npd="skuSub">of NPD catalogue</span><div class="ef-mini"><div data-pd-npd="skuBar"></div></div></div>
                    </div>
                </div>
                <div class="ef-g2">
                    <div class="ef-card ef-chart ef-reveal" style="--d:.05s">
                        <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(236,72,153,.12);color:#db2777;"><i class="ti ti-trending-up"></i></span><span><span data-npd-title="top">Top 10 NPD Sale &ndash; Value wise</span><small data-npd-sub="top">Best selling new products for selected period &amp; zone</small></span></span><span class="ef-sortbar"><button type="button" class="ef-chip active" data-npd-chart="top" data-metric="value"><i class="ti ti-currency-rupee"></i> Value</button><button type="button" class="ef-chip" data-npd-chart="top" data-metric="qty"><i class="ti ti-packages"></i> Quantity</button></span></div>
                        <div class="ef-empty" data-empty="pNpd_top">No NPD sales found for this period</div>
                        <div class="ef-canvas tall"><canvas id="pNpd_top"></canvas></div>
                    </div>
                    <div class="ef-card ef-chart ef-reveal" style="--d:.12s">
                        <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(249,115,22,.12);color:#ea580c;"><i class="ti ti-trending-down"></i></span><span><span data-npd-title="bottom">Bottom 10 NPD Sale &ndash; Value wise</span><small data-npd-sub="bottom">Weakest selling new products (with at least one sale)</small></span></span><span class="ef-sortbar"><button type="button" class="ef-chip active" data-npd-chart="bottom" data-metric="value"><i class="ti ti-currency-rupee"></i> Value</button><button type="button" class="ef-chip" data-npd-chart="bottom" data-metric="qty"><i class="ti ti-packages"></i> Quantity</button></span></div>
                        <div class="ef-empty" data-empty="pNpd_bottom">No NPD sales found for this period</div>
                        <div class="ef-canvas tall"><canvas id="pNpd_bottom"></canvas></div>
                    </div>
                </div>

                <div class="ef-slabel">Product Performance</div>
                <div class="ef-g2">
                    <div class="ef-card ef-chart ef-reveal" style="--d:.05s">
                        <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(139,92,246,.14);color:#7c3aed;"><i class="ti ti-rocket"></i></span><span>Top products<small data-pd-topsub>Top 23 by order value, with segment &amp; units</small></span></span><span class="ef-sortbar"><button type="button" class="ef-chip active" data-pd-metric="value"><i class="ti ti-currency-rupee"></i> Value</button><button type="button" class="ef-chip" data-pd-metric="qty"><i class="ti ti-packages"></i> Quantity</button></span></div>
                        <div class="ef-psearch">
                            <i class="ti ti-search"></i>
                            <input type="search" id="pTopSearch" placeholder="Search any product by name, code or part no…" autocomplete="off" aria-label="Search product">
                            <button type="button" id="pTopSearchClear" title="Clear search" hidden><i class="ti ti-x"></i></button>
                        </div>
                        <div class="ef-psres" id="pTopResults" hidden></div>
                        <div id="pTopWrap">
                        <div class="ef-empty" data-empty="pTop">No product sales found for this period</div>
                        <div class="ef-lb purple scroll" id="pTop"></div>
                        </div>
                    </div>
                    <div class="ef-card ef-chart ef-reveal" style="--d:.12s">
                        <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(249,115,22,.12);color:#ea580c;"><i class="ti ti-hourglass-low"></i></span><span>Slow moving products<small>Lowest order value among SKUs that sold</small></span></span><span class="ef-badge orange" data-badge></span></div>
                        <div class="ef-empty" data-empty="pSlow">No slow moving product data found</div>
                        <div class="ef-lb orange scroll" id="pSlow"></div>
                    </div>
                </div>
                <div class="ef-g2">
                    <div class="ef-card ef-chart ef-seg-card ef-reveal" style="--d:.05s">
                        <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(34,211,238,.12);color:#0891b2;"><i class="ti ti-chart-donut-3"></i></span><span><span id="pSegTitle">Segment-wise sales</span><small id="pSegSub">Category share of order value, units &amp; SKUs</small></span></span><span class="ef-sortbar" id="pSegKinds" style="display:none"><button type="button" class="ef-chip active" data-seg-kind="segment"><i class="ti ti-category"></i> Segment wise</button><button type="button" class="ef-chip" data-seg-kind="type"><i class="ti ti-tags"></i> Type wise</button></span><span class="ef-badge purple" data-badge id="pSegBadge"></span></div>
                        <div class="ef-empty" data-empty="pSegment">No segment sales found</div>
                        <div class="ef-cat-wrap" id="pSegmentWrap">
                            <div class="ef-donut"><canvas id="pSegment"></canvas><div class="ef-donut-c"><b data-pd-kpi="segTotal">-</b><span>Total</span></div></div>
                            <div class="ef-seglist" id="pSegmentLegend"></div>
                        </div>
                        <div class="ef-seginsights" id="pSegInsights"></div>
                    </div>
                    <div class="ef-card ef-chart ef-sku-card ef-reveal" style="--d:.12s">
                        <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(99,102,241,.14);color:#4f46e5;"><i class="ti ti-chart-bar" id="pSkuIcon"></i></span><span><span id="pSkuTitle">Top 10 SKUs</span><small id="pSkuSub">Best selling SKUs by order value</small></span></span><span class="ef-badge purple" data-badge></span></div>
                        <div id="pSkuLegend" class="ef-legend ef-legend-click"></div>
                        <div class="ef-empty" data-empty="pSku">No SKU sales found</div>
                        <div class="ef-canvas tall"><canvas id="pSku"></canvas></div>
                        <div class="ef-skufoot" id="pSkuFoot"></div>
                    </div>
                </div>

                <div class="ef-card ef-chart ef-reveal ef-ptcard" style="--d:.05s">
                    <div class="ef-chtitle ef-pthead">
                        <span class="ef-tleft"><span class="ef-chicon" style="background:rgba(139,92,246,.14);color:#7c3aed;"><i class="ti ti-chart-line"></i></span><span><span id="pTrendTitle">Product trend</span><small id="pTrendSub">Search a product to see its value trend</small></span></span>
                        <div class="ef-ptpick">
                            <div class="ef-psearch">
                                <i class="ti ti-search"></i>
                                <input type="search" id="pTrendSearch" placeholder="Search product by name or code…" autocomplete="off" aria-label="Search product for trend" role="combobox" aria-expanded="false" aria-controls="pTrendDrop">
                                <button type="button" id="pTrendClear" title="Clear" hidden><i class="ti ti-x"></i></button>
                            </div>
                            <div class="ef-ptdrop" id="pTrendDrop" role="listbox" hidden></div>
                        </div>
                    </div>
                    <div class="ef-ptsum" id="pTrendSum"></div>
                    <div class="ef-empty" id="pTrendEmpty" style="display:flex">Search a product above – its trend follows the MTD / YTD / date filter</div>
                    <div class="ef-canvas tall" id="pTrendBox" style="display:none"><canvas id="pTrend"></canvas></div>
                </div>

                <div class="ef-card ef-chart ef-reveal ef-stcard" id="pStatesCard" style="--d:.05s;--tone:#7c3aed;--tone-bg:rgba(139,92,246,.14);">
                    <div class="ef-chtitle ef-pthead">
                        <span class="ef-tleft"><span class="ef-chicon" style="background:rgba(139,92,246,.14);color:#7c3aed;"><i class="ti ti-map-2"></i></span><span><span id="pStatesTitle">Product sale by state</span><small id="pStatesSub">Search a product to see its sale in every state</small></span></span>
                        <span class="ef-stctl">
                            <div class="ef-ptpick">
                                <div class="ef-psearch">
                                    <i class="ti ti-search"></i>
                                    <input type="search" id="pStatesPickSearch" placeholder="Search product by name or code…" autocomplete="off" aria-label="Search product for state-wise sale" role="combobox" aria-expanded="false" aria-controls="pStatesPickDrop">
                                    <button type="button" id="pStatesPickClear" title="Clear" hidden><i class="ti ti-x"></i></button>
                                </div>
                                <div class="ef-ptdrop" id="pStatesPickDrop" role="listbox" hidden></div>
                            </div>
                            <span class="ef-sortbar"><button type="button" class="ef-chip active" data-st-sort="value">Top sale</button><button type="button" class="ef-chip" data-st-sort="name">A&ndash;Z</button></span>
                            <button type="button" class="ef-stnav" data-st-nav="-1" title="Scroll left" aria-label="Scroll states left" disabled><i class="ti ti-chevron-left"></i></button>
                            <button type="button" class="ef-stnav" data-st-nav="1" title="Scroll right" aria-label="Scroll states right" disabled><i class="ti ti-chevron-right"></i></button>
                        </span>
                    </div>
                    <div class="ef-ststats" data-st-stats></div>
                    <div class="ef-legend" data-st-legend></div>
                    <div class="ef-empty" data-empty="pStates" style="display:flex">Search a product above &ndash; its state-wise sale follows the MTD / YTD / date and zone filters</div>
                    <div class="ef-stwrap" style="display:none"><div class="ef-stscroll"><div class="ef-stinner"><canvas id="pStates"></canvas></div></div></div>
                </div>

                <div class="ef-card ef-chart ef-reveal ef-ptcard" id="segTrendCard" style="--d:.05s;display:none">
                    <div class="ef-chtitle ef-pthead">
                        <span class="ef-tleft"><span class="ef-chicon" style="background:rgba(34,211,238,.12);color:#0891b2;"><i class="ti ti-chart-line"></i></span><span><span id="segTrendTitle">Segment / type trend</span><small id="segTrendSub">Search a product group (segment) or item group (type)</small></span></span>
                        <div class="ef-ptpick">
                            <div class="ef-psearch">
                                <i class="ti ti-search"></i>
                                <input type="search" id="segTrendSearch" placeholder="Search segment or type…" autocomplete="off" aria-label="Search segment or type for trend" role="combobox" aria-expanded="false" aria-controls="segTrendDrop">
                                <button type="button" id="segTrendClear" title="Clear" hidden><i class="ti ti-x"></i></button>
                            </div>
                            <div class="ef-ptdrop" id="segTrendDrop" role="listbox" hidden></div>
                        </div>
                    </div>
                    <div class="ef-ptsum" id="segTrendSum"></div>
                    <div class="ef-empty" id="segTrendEmpty" style="display:flex">Search a segment or type above – the trend follows the MTD / YTD / date filter</div>
                    <div class="ef-canvas tall" id="segTrendBox" style="display:none"><canvas id="segTrend"></canvas></div>
                </div>
            </div>

            <div id="ef-employees" class="ef-panel active">
                <div class="ef-hero cyan ef-reveal">
                    <span class="ef-hero-orb"></span>
                    <div class="ef-hero-main">
                        <div class="ef-eyebrow"><span class="dot"></span>Duke &middot; Team Performance</div>
                        <div class="ef-hero-big"><b data-emp-hero="value">-</b><span class="ef-hero-chip"><i class="ti ti-calendar"></i><span data-badge>-</span></span></div>
                        <p>Team sales (secondary + primary) &middot; field attendance today &amp; target achievement</p>
                        <div class="ef-split">
                            <div class="ef-splt sec" data-emp-split="secondary"><span class="k"><i></i>Secondary</span><b data-v>-</b><span class="t" data-t>-</span><span class="bar"><i data-bar></i></span></div>
                            <div class="ef-splt pri" data-emp-split="primary"><span class="k"><i></i>Primary</span><b data-v>-</b><span class="t" data-t>-</span><span class="bar"><i data-bar></i></span></div>
                        </div>
                        <svg class="ef-spark ef-spark-sm" viewBox="0 0 600 80" preserveAspectRatio="none" aria-hidden="true"></svg>
                    </div>
                    <div class="ef-hero-stat">
                        <div class="ef-htile"><span class="lbl">On market today</span><i class="ti ti-map-pin ic"></i><b data-emp-hero="market">-</b><small>punched in, in the field</small></div>
                        <div class="ef-htile"><span class="lbl">On target (90%+)</span><i class="ti ti-award ic"></i><b data-emp-hero="onTarget">-</b><small data-emp-hero="onTargetSub">employees with a target</small></div>
                        <div class="ef-htile"><span class="lbl">Total employees</span><i class="ti ti-users ic"></i><b data-mirror='[data-emp-kpi="totalEmployees"]'>-</b><small>active strength</small></div>
                        <div class="ef-htile"><span class="lbl">On leave today</span><i class="ti ti-calendar-off ic"></i><b data-mirror='[data-emp-kpi="todayOnLeave"]'>-</b><small>of active strength</small></div>
                    </div>
                </div>

                <div class="ef-slabel">Today's Snapshot</div>
                <div class="ef-kgrid">
                    <div class="ef-card ef-kcard ef-reveal" style="--d:.05s">
                        <div class="ef-khead"><span class="ef-kicon"><i class="ti ti-users"></i></span><span class="ef-klabel">Total Employees</span></div>
                        <div class="ef-kval" data-emp-kpi="totalEmployees">-</div>
                        <div class="ef-ksub">All active users in selected zone</div>
                        <div class="ef-trend"><i class="ti ti-building"></i>Active strength</div>
                    </div>
                    <div class="ef-card ef-kcard green ef-reveal" style="--d:.12s">
                        <div class="ef-khead"><span class="ef-kicon"><i class="ti ti-map-pin"></i></span><span class="ef-klabel">Today on Market</span></div>
                        <div class="ef-ach">
                            <div>
                                <div class="ef-kval" data-emp-kpi="todayOnMarket">-</div>
                                <div class="ef-ksub" data-emp-kpi="marketSub">of active strength</div>
                            </div>
                            <div class="ef-ring">
                                <svg width="74" height="74" viewBox="0 0 74 74"><circle class="bg" cx="37" cy="37" r="31"/><circle class="fg" data-emp-kpi="ring" cx="37" cy="37" r="31" stroke-dasharray="194.8" stroke-dashoffset="194.8"/></svg>
                                <i class="ti ti-walk"></i>
                            </div>
                        </div>
                        <div class="ef-trend"><i class="ti ti-circle-check"></i>Punched in, field presence</div>
                    </div>
                    <div class="ef-card ef-kcard amber ef-reveal" style="--d:.19s">
                        <div class="ef-khead"><span class="ef-kicon"><i class="ti ti-calendar-off"></i></span><span class="ef-klabel">Today on Leave</span></div>
                        <div class="ef-kval" data-emp-kpi="todayOnLeave">-</div>
                        <div class="ef-ksub" data-emp-kpi="leaveSub">of active strength</div>
                        <div class="ef-mini"><div data-emp-kpi="leaveBar"></div></div>
                    </div>
                    <div class="ef-card ef-kcard red-t ef-reveal" style="--d:.26s">
                        <div class="ef-khead"><span class="ef-kicon"><i class="ti ti-clock-exclamation"></i></span><span class="ef-klabel">MIS Punch</span></div>
                        <div class="ef-kval" data-emp-kpi="misPunch">-</div>
                        <div class="ef-ksub" data-emp-kpi="misSub">Not punched in today</div>
                        <div class="ef-mini"><div data-emp-kpi="misBar"></div></div>
                    </div>
                </div>

                <div class="ef-slabel">Team Order Summary</div>
                <div class="ef-emp-summary">
                    <div class="ef-card ef-kcard ef-reveal" style="--d:.05s">
                        <div class="ef-khead"><span class="ef-kicon"><i class="ti ti-shopping-cart"></i></span><span class="ef-klabel">Total Order Qty (Nos)</span></div>
                        <div class="ef-kval" data-emp-summary="totalOrderQty">-</div>
                        <div class="ef-ksub">Secondary + primary units</div>
                        <div class="ef-ksplit" data-emp-ksplit="qty">
                            <div class="ef-ksrow"><span class="k"><i class="s"></i>Secondary</span><b data-s>-</b></div>
                            <div class="ef-ksrow"><span class="k"><i class="p"></i>Primary</span><b data-p>-</b></div>
                            <div class="ef-ksbar"><i class="s" data-sbar></i><i class="p" data-pbar></i></div>
                        </div>
                    </div>
                    <div class="ef-card ef-kcard green ef-reveal" style="--d:.12s">
                        <div class="ef-khead"><span class="ef-kicon"><i class="ti ti-coin-rupee"></i></span><span class="ef-klabel">Total Order Value</span></div>
                        <div class="ef-kval" data-emp-summary="totalOrderValue">-</div>
                        <div class="ef-ksub">Secondary + primary value</div>
                        <div class="ef-ksplit" data-emp-ksplit="value">
                            <div class="ef-ksrow"><span class="k"><i class="s"></i>Secondary</span><b data-s>-</b></div>
                            <div class="ef-ksrow"><span class="k"><i class="p"></i>Primary</span><b data-p>-</b></div>
                            <div class="ef-ksbar"><i class="s" data-sbar></i><i class="p" data-pbar></i></div>
                        </div>
                    </div>
                    <div class="ef-card ef-kcard purple ef-reveal" style="--d:.19s">
                        <div class="ef-khead"><span class="ef-kicon"><i class="ti ti-user-check"></i></span><span class="ef-klabel">Unique Active Customers</span></div>
                        <div class="ef-kval" data-emp-summary="uniqueActiveCustomers">-</div>
                        <div class="ef-ksub">Customers ordered via team + distributors billed</div>
                        <div class="ef-ksplit" data-emp-ksplit="customers">
                            <div class="ef-ksrow"><span class="k"><i class="s"></i>Secondary</span><b data-s>-</b></div>
                            <div class="ef-ksrow"><span class="k"><i class="p"></i>Primary</span><b data-p>-</b></div>
                            <div class="ef-ksbar"><i class="s" data-sbar></i><i class="p" data-pbar></i></div>
                        </div>
                    </div>
                </div>

                <div class="ef-slabel">Field Visits</div>
                <div class="ef-card ef-chart ef-reveal" style="--d:.05s;margin-bottom:12px;">
                    <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(99,102,241,.14);color:#4f46e5;"><i class="ti ti-route"></i></span><span>Total Visits Done<small data-visit-sub>Check-ins by the team</small></span></span>
                        {{-- chips are built from the customer types found in Duke's data --}}
                        <span class="ef-sortbar" id="visitTypeChips" style="flex-wrap:wrap;">
                            <button type="button" class="ef-chip active" data-visit-type="ALL">All</button>
                        </span>
                    </div>
                    <div class="ef-visit-stats">
                        <div class="ef-vstat" style="--tone:#4f46e5;--tone-bg:rgba(99,102,241,.14);"><span class="ef-kicon"><i class="ti ti-map-pin-check"></i></span><div><b data-visit="visits">-</b><span>Total Visits</span></div></div>
                        <div class="ef-vstat" style="--tone:#0891b2;--tone-bg:rgba(34,211,238,.12);"><span class="ef-kicon"><i class="ti ti-users"></i></span><div><b data-visit="unique">-</b><span>Unique Customers Visited</span></div><em data-visit="repeat"></em></div>
                        <div class="ef-vstat" style="--tone:#db2777;--tone-bg:rgba(236,72,153,.12);"><span class="ef-kicon"><i class="ti ti-user-plus"></i></span><div><b data-visit="new">-</b><span>New Customers Registered</span></div></div>
                    </div>
                    <div class="ef-legend"><span class="ef-legitem"><span class="ef-legsq" style="background:linear-gradient(#a5b4fc,#4f46e5);"></span>Total visits</span><span class="ef-legitem"><span class="ef-legsq" style="background:#0891b2;border-radius:50%;"></span>Unique customers visited</span><span class="ef-legitem"><span class="ef-legsq" style="background:#db2777;border-radius:50%;"></span>New customers registered</span></div>
                    <div class="ef-empty" data-empty="empVisits">No visits found for this period</div>
                    <div class="ef-canvas tall"><canvas id="empVisits"></canvas></div>
                    <div class="ef-note" style="margin-top:8px;"><i class="ti ti-info-circle"></i> Visits = all check-ins by the team. Types = Duke customer types. New customers registered = customers created by the team in the selected period, counted on their registration date.</div>
                </div>

                <div class="ef-card ef-chart ef-reveal" id="evCard" style="--d:.08s;margin-bottom:12px;">
                    <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(34,211,238,.12);color:#0891b2;"><i class="ti ti-users-group"></i></span><span>Employee-wise Visits<small data-ev-sub>Visits by each employee</small></span></span>
                        {{-- chips are built from the customer types found in Duke's data --}}
                        <span class="ef-sortbar" id="evTypeChips" style="flex-wrap:wrap;">
                            <button type="button" class="ef-chip active" data-ev-type="ALL">All</button>
                        </span>
                    </div>
                    <div class="ef-evctl">
                        <span class="lbl"><i class="ti ti-calendar"></i> Date</span>
                        <span class="ef-sortbar">
                            <button type="button" class="ef-chip active" data-ev-range="today">Today</button>
                            <button type="button" class="ef-chip" data-ev-range="yesterday">Yesterday</button>
                            <button type="button" class="ef-chip" data-ev-range="period">Selected period</button>
                        </span>
                        <input type="date" id="evFrom" class="ef-date" title="From date" max="{{ now()->format('Y-m-d') }}" value="{{ now()->format('Y-m-d') }}">
                        <span style="font-size:11px;color:var(--txt3);">to</span>
                        <input type="date" id="evTo" class="ef-date" title="To date (keep same as From for a single day)" max="{{ now()->format('Y-m-d') }}" value="{{ now()->format('Y-m-d') }}">
                        <span class="grow"></span>
                        <span class="lbl">Sort</span>
                        <span class="ef-sortbar">
                            <button type="button" class="ef-chip active" data-ev-sort="visits">Visits</button>
                            <button type="button" class="ef-chip" data-ev-sort="new">New customers</button>
                            <button type="button" class="ef-chip" data-ev-sort="name">A - Z</button>
                        </span>
                    </div>
                    <div class="ef-visit-stats">
                        <div class="ef-vstat" style="--tone:#0891b2;--tone-bg:rgba(34,211,238,.12);"><span class="ef-kicon"><i class="ti ti-user-check"></i></span><div><b data-ev="active">-</b><span>Employees on visits</span></div><em data-ev="activeShare"></em></div>
                        <div class="ef-vstat" style="--tone:#4f46e5;--tone-bg:rgba(99,102,241,.14);"><span class="ef-kicon"><i class="ti ti-map-pin-check"></i></span><div><b data-ev="visits">-</b><span>Total Visits</span></div><em data-ev="avg"></em></div>
                        <div class="ef-vstat" style="--tone:#db2777;--tone-bg:rgba(236,72,153,.12);"><span class="ef-kicon"><i class="ti ti-user-plus"></i></span><div><b data-ev="new">-</b><span>New Customers Registered</span></div></div>
                    </div>
                    <div class="ef-legend"><span class="ef-legitem"><span class="ef-legsq" style="background:linear-gradient(#a5b4fc,#4f46e5);"></span>Total visits</span><span class="ef-legitem"><span class="ef-legsq" style="background:#0891b2;border-radius:50%;"></span>Unique customers visited</span><span class="ef-legitem"><span class="ef-legsq" style="background:#db2777;border-radius:50%;"></span>New customers registered</span><span class="ef-legitem" data-ev-scrollhint style="margin-left:auto;color:var(--txt3);"><i class="ti ti-arrows-horizontal"></i> Scroll sideways to see everyone</span></div>
                    <div class="ef-empty" data-empty="empVisitsEmp">No visits found for this date</div>
                    <div class="ef-evscroll"><div class="ef-evinner"><canvas id="empVisitsEmp"></canvas></div></div>
                    <div class="ef-evidle" id="evIdle"></div>
                </div>

                <div class="ef-slabel">Tasks</div>
                {{-- Duke task module (tasks + task_assignments), same statuses as the Tasks page --}}
                <div class="ef-card ef-chart ef-reveal" id="tkCard" style="--d:.05s;margin-bottom:12px;">
                    <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(34,211,238,.12);color:#22d3ee;"><i class="ti ti-checklist"></i></span><span>Team Tasks<small>Open work right now &middot; assigned &amp; completed in the selected period</small></span></span>
                        <span class="ef-empctl">@can('tasks_access')<a class="ef-tklink" href="{{ url('tasks') }}"><i class="ti ti-external-link"></i>Open Tasks</a>@endcan<span class="ef-badge" data-badge></span></span>
                    </div>
                    <div class="ef-tkgrid">
                        <div class="ef-vstat" style="--tone:#3b82f6;--tone-bg:rgba(59,130,246,.14);"><span class="ef-kicon"><i class="ti ti-progress"></i></span><div><b data-tk="open">0</b><span>Open now</span><small data-tk-sub="open"></small></div></div>
                        <div class="ef-vstat" style="--tone:#ff5d7a;--tone-bg:rgba(255,93,122,.14);"><span class="ef-kicon"><i class="ti ti-alarm"></i></span><div><b data-tk="overdue">0</b><span>Overdue</span><small data-tk-sub="overdue"></small></div></div>
                        <div class="ef-vstat" style="--tone:#ffb547;--tone-bg:rgba(255,181,71,.14);"><span class="ef-kicon"><i class="ti ti-calendar-due"></i></span><div><b data-tk="due_today">0</b><span>Due today</span><small data-tk-sub="due_today">Open, due today</small></div></div>
                        <div class="ef-vstat" style="--tone:#a855f7;--tone-bg:rgba(168,85,247,.14);"><span class="ef-kicon"><i class="ti ti-user-check"></i></span><div><b data-tk="pending_approval">0</b><span>Pending approval</span><small data-tk-sub="pending_approval">Waiting for the task creator</small></div></div>
                        <div class="ef-vstat" style="--tone:#22d3ee;--tone-bg:rgba(34,211,238,.12);"><span class="ef-kicon"><i class="ti ti-clipboard-plus"></i></span><div><b data-tk="assigned">0</b><span>Assigned</span><small data-tk-sub="assigned"></small></div></div>
                        <div class="ef-vstat" style="--tone:#12d18e;--tone-bg:rgba(18,209,142,.12);"><span class="ef-kicon"><i class="ti ti-circle-check"></i></span><div><b data-tk="completed">0</b><span>Completed</span><small data-tk-sub="completed"></small></div></div>
                        <div class="ef-vstat" style="--tone:#12d18e;--tone-bg:rgba(18,209,142,.12);"><span class="ef-kicon"><i class="ti ti-clock-check"></i></span><div><b data-tk="on_time">0%</b><span>On-time completion</span><small data-tk-sub="on_time"></small></div></div>
                        <div class="ef-vstat" style="--tone:#ff5d7a;--tone-bg:rgba(255,93,122,.14);"><span class="ef-kicon"><i class="ti ti-users"></i></span><div><b data-tk="employees_overdue">0</b><span>Employees with overdue</span><small data-tk-sub="employees_overdue"></small></div></div>
                    </div>
                </div>
                <div class="ef-card ef-chart ef-reveal" style="--d:.05s;margin-bottom:12px;">
                    <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(59,130,246,.14);color:#3b82f6;"><i class="ti ti-users-group"></i></span><span>Employee-wise tasks<small>Open work right now &amp; tasks completed in the selected period</small></span></span>
                        <span class="ef-sortbar"><button type="button" class="ef-chip active" data-tk-sort="overdue">Overdue</button><button type="button" class="ef-chip" data-tk-sort="open">Open</button><button type="button" class="ef-chip" data-tk-sort="completed">Completed</button><button type="button" class="ef-chip" data-tk-sort="name">A - Z</button></span>
                    </div>
                    <div class="ef-legend"><span class="ef-legitem"><span class="ef-legsq" style="background:#ff5d7a;"></span>Overdue</span><span class="ef-legitem"><span class="ef-legsq" style="background:#3b82f6;"></span>Open (not overdue)</span><span class="ef-legitem"><span class="ef-legsq" style="background:#a855f7;"></span>Pending approval</span><span class="ef-legitem"><span class="ef-legsq" style="background:#12d18e;"></span>Completed in period</span></div>
                    <div class="ef-empty" data-empty="tkEmp">No tasks assigned to the team</div>
                    <div class="ef-emp-chart-wrap" id="tkEmpWrap"><div class="ef-tkinner"><canvas id="tkEmp"></canvas></div></div>
                </div>

                <div class="ef-slabel">Performance</div>
                <div class="ef-g2">
                    <div class="ef-card ef-chart ef-reveal" style="--d:.05s">
                        <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(255,181,71,.16);color:#d97706;"><i class="ti ti-award"></i></span><span>Top 10 performers<small data-emp-top-sub>Secondary sales · ranked by % of target</small></span></span><span class="ef-empctl"><span class="ef-sortbar"><button type="button" class="ef-chip active" data-emp-top-src="secondary">Secondary</button><button type="button" class="ef-chip" data-emp-top-src="primary">Primary</button></span><span class="ef-badge" data-badge></span></span></div>
                        <div class="ef-empty" data-empty="empTop">No employee achievement found for this period</div>
                        <div class="ef-lb" id="empTop"></div>
                    </div>
                    <div class="ef-card ef-chart ef-reveal" style="--d:.12s">
                        <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(34,211,238,.12);color:#0891b2;"><i class="ti ti-chart-donut-3"></i></span><span>Achievement distribution<small data-emp-dist-sub>Employees grouped by % of secondary target achieved</small></span></span><span class="ef-empctl"><span class="ef-sortbar"><button type="button" class="ef-chip active" data-emp-dist-src="secondary">Secondary</button><button type="button" class="ef-chip" data-emp-dist-src="primary">Primary</button></span><span class="ef-badge" data-badge></span></span></div>
                        <div class="ef-empty" data-empty="empDist">No employee targets found for this period</div>
                        <div class="ef-cat-wrap" id="empDistWrap">
                            <div class="ef-donut"><canvas id="empDist"></canvas><div class="ef-donut-c"><b data-emp-kpi="distTotal">-</b><span>Employees</span></div></div>
                            <div class="ef-seglist" id="empDistLegend"></div>
                        </div>
                        <div class="ef-attn" id="empAttn"></div>
                    </div>
                </div>

                <div class="ef-slabel">Target vs Achievement - all employees</div>
                <div class="ef-card ef-chart ef-reveal" style="--d:.05s">
                    <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon"><i class="ti ti-chart-bar"></i></span><span>Employee target vs achievement<small data-emp-src-sub>Secondary sales (orders) vs secondary target &middot; bar colour = achievement band</small></span></span>
                        <span class="ef-empctl"><span class="ef-sortbar"><button type="button" class="ef-chip active" data-emp-src="secondary">Secondary</button><button type="button" class="ef-chip" data-emp-src="primary">Primary</button></span><span class="ef-sortbar"><button type="button" class="ef-chip active" data-emp-sort="pct">Achievement %</button><button type="button" class="ef-chip" data-emp-sort="value">Value</button><button type="button" class="ef-chip" data-emp-sort="name">A - Z</button></span></span>
                    </div>
                    <div class="ef-legend"><span class="ef-legitem"><span class="ef-legsq" style="background:#16a34a;"></span>90%+</span><span class="ef-legitem"><span class="ef-legsq" style="background:#3b82f6;"></span>75-89%</span><span class="ef-legitem"><span class="ef-legsq" style="background:#d97706;"></span>60-74%</span><span class="ef-legitem"><span class="ef-legsq" style="background:#dc2626;"></span>&lt;60%</span><span class="ef-legitem"><span class="ef-legsq" style="background:#22d3ee;"></span>No target</span><span class="ef-legitem"><span class="ef-legsq" style="background:rgba(120,160,255,.14);border:1px dashed rgba(169,188,230,.6);"></span>Target (behind)</span></div>
                    <div class="ef-empty" data-empty="empTarget" data-emp-empty>No employee achievement or target found for this period</div>
                    <div class="ef-emp-chart-wrap"><div class="ef-emp-chart-inner"><canvas id="empTarget"></canvas></div></div>
                </div>

                <div class="ef-card ef-chart ef-reveal ef-ptcard" style="--d:.05s;margin-top:12px">
                    <div class="ef-chtitle ef-pthead">
                        <span class="ef-tleft"><span class="ef-chicon" style="background:rgba(59,130,246,.14);color:#2563eb;"><i class="ti ti-user-search"></i></span><span><span id="eTrendTitle">Employee trend</span><small id="eTrendSub">Search an employee to see their sales trend</small></span></span>
                        <div class="ef-ptpick">
                            <div class="ef-psearch">
                                <i class="ti ti-search"></i>
                                <input type="search" id="eTrendSearch" placeholder="Search employee by name, code or mobile…" autocomplete="off" aria-label="Search employee for trend" role="combobox" aria-expanded="false" aria-controls="eTrendDrop">
                                <button type="button" id="eTrendClear" title="Clear" hidden><i class="ti ti-x"></i></button>
                            </div>
                            <div class="ef-ptdrop" id="eTrendDrop" role="listbox" hidden></div>
                        </div>
                    </div>
                    <div class="ef-ptsum" id="eTrendSum"></div>
                    <div class="ef-empty" id="eTrendEmpty" style="display:flex">Search an employee above – the trend follows the MTD / YTD / date filter</div>
                    <div class="ef-canvas tall" id="eTrendBox" style="display:none"><canvas id="eTrend"></canvas></div>
                </div>
            </div>

            {{-- Complaints: Duke complaint module (complaints, complaint_timelines, complaint_office_actions) --}}
            <div id="ef-complaints" class="ef-panel">
                <div class="ef-hero purple ef-reveal">
                    <span class="ef-hero-orb"></span>
                    <div class="ef-hero-main">
                        <div class="ef-eyebrow"><span class="dot"></span>Duke &middot; Complaints</div>
                        <div class="ef-hero-big"><b data-cm="received">0</b><span class="ef-hero-chip"><i class="ti ti-calendar"></i><span data-badge>-</span></span><span class="ef-growth" data-cm="growth" hidden></span></div>
                        <p>Complaints received in the period (complaint date) &middot; resolution &amp; pending work</p>
                        <div class="ef-split">
                            <div class="ef-splt" style="--c:#12d18e;"><span class="k"><i></i>Resolved</span><b data-cm="resolved">0</b><span class="t" data-cm-t="resolved">Completed / closed</span><span class="bar"><i data-cm-bar="resolved"></i></span></div>
                            <div class="ef-splt" style="--c:#ffb547;"><span class="k"><i></i>Pending</span><b data-cm="pending">0</b><span class="t" data-cm-t="pending">Open / in review</span><span class="bar"><i data-cm-bar="pending"></i></span></div>
                        </div>
                        <svg class="ef-spark ef-spark-sm" viewBox="0 0 600 80" preserveAspectRatio="none" aria-hidden="true"></svg>
                    </div>
                    <div class="ef-hero-stat">
                        <div class="ef-htile"><span class="lbl">Pending right now</span><i class="ti ti-hourglass ic"></i><b data-cm="pendingNow">0</b><small data-cm-t="pendingNow">all complaint dates</small></div>
                        <div class="ef-htile"><span class="lbl">Avg resolution time</span><i class="ti ti-clock-check ic"></i><b data-cm="avgDays">0</b><small>registration to completed / closed</small></div>
                        <div class="ef-htile"><span class="lbl">Rejected</span><i class="ti ti-circle-x ic"></i><b data-cm="rejected">0</b><small data-cm-t="rejected">of complaints received</small></div>
                        <div class="ef-htile"><span class="lbl">Oldest pending</span><i class="ti ti-calendar-exclamation ic"></i><b data-cm="oldest">0</b><small>days since the complaint date</small></div>
                    </div>
                </div>

                <div class="ef-slabel">Complaint trend</div>
                <div class="ef-card ef-chart ef-reveal" style="--d:.05s;margin-bottom:12px;">
                    <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(168,85,247,.14);color:#a855f7;"><i class="ti ti-chart-histogram"></i></span><span>Complaints received<small data-cm-trend-sub>Day-wise, by current status</small></span></span><span class="ef-badge" data-badge></span></div>
                    <div class="ef-legend"><span class="ef-legitem"><span class="ef-legsq" style="background:#12d18e;"></span>Completed / closed</span><span class="ef-legitem"><span class="ef-legsq" style="background:#ffb547;"></span>Pending</span><span class="ef-legitem"><span class="ef-legsq" style="background:#ff5d7a;"></span>Rejected</span></div>
                    <div class="ef-empty" data-empty="cmTrend">No complaints received in this period</div>
                    <div class="ef-canvas tall"><canvas id="cmTrend"></canvas></div>
                </div>

                <div class="ef-g2">
                    <div class="ef-card ef-chart ef-reveal" style="--d:.05s">
                        <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(59,130,246,.14);color:#3b82f6;"><i class="ti ti-category"></i></span><span>By product category<small>Top 10 categories &middot; by current status</small></span></span><span class="ef-badge" data-badge></span></div>
                        <div class="ef-empty" data-empty="cmCategory">No complaints received in this period</div>
                        <div class="ef-canvas tall"><canvas id="cmCategory"></canvas></div>
                    </div>
                    <div class="ef-card ef-chart ef-reveal" style="--d:.12s">
                        <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(168,85,247,.14);color:#a855f7;"><i class="ti ti-chart-donut-3"></i></span><span>Status &amp; source<small>Complaints received in the period</small></span></span><span class="ef-badge" data-badge></span></div>
                        <div class="ef-empty" data-empty="cmStatus">No complaints received in this period</div>
                        <div class="ef-cat-wrap" id="cmStatusWrap">
                            <div class="ef-donut"><canvas id="cmStatus"></canvas><div class="ef-donut-c"><b data-cm="statusTotal">0</b><span>Complaints</span></div></div>
                            <div class="ef-seglist" id="cmStatusLegend"></div>
                        </div>
                        <div class="ef-cmvia" id="cmVia"></div>
                    </div>
                </div>

                <div class="ef-g2">
                    <div class="ef-card ef-chart ef-reveal" style="--d:.05s">
                        <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(255,181,71,.16);color:#ffb547;"><i class="ti ti-building-store"></i></span><span>Top dealers<small>Most complaints in the period</small></span></span><span class="ef-badge" data-badge></span></div>
                        <div class="ef-empty" data-empty="cmDealers">No dealer complaints in this period</div>
                        <div class="ef-lb" id="cmDealers"></div>
                    </div>
                    <div class="ef-card ef-chart ef-reveal" style="--d:.12s">
                        <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(34,211,238,.12);color:#22d3ee;"><i class="ti ti-user-edit"></i></span><span>Raised by employees<small>Complaints registered by the team in the period</small></span></span><span class="ef-badge" data-badge></span></div>
                        <div class="ef-empty" data-empty="cmEmployees">No complaints registered by the team in this period</div>
                        <div class="ef-lb" id="cmEmployees"></div>
                    </div>
                </div>

                <div class="ef-slabel">Office action</div>
                <div class="ef-card ef-chart ef-reveal" style="--d:.05s;margin-bottom:12px;">
                    <div class="ef-tkgrid">
                        <div class="ef-vstat" style="--tone:#a855f7;--tone-bg:rgba(168,85,247,.14);"><span class="ef-kicon"><i class="ti ti-clipboard-check"></i></span><div><b data-cm-oa="withAction">0</b><span>Office action taken</span><small data-cm-oa-t="withAction"></small></div></div>
                        <div class="ef-vstat" style="--tone:#3b82f6;--tone-bg:rgba(59,130,246,.14);"><span class="ef-kicon"><i class="ti ti-replace"></i></span><div><b data-cm-oa="replacement">0</b><span>Replacement given</span><small>Replacement = Yes</small></div></div>
                        <div class="ef-vstat" style="--tone:#22d3ee;--tone-bg:rgba(34,211,238,.12);"><span class="ef-kicon"><i class="ti ti-package"></i></span><div><b data-cm-oa="material">0</b><span>Material provided</span><small>Material provided = Yes</small></div></div>
                        <div class="ef-vstat" style="--tone:#12d18e;--tone-bg:rgba(18,209,142,.12);"><span class="ef-kicon"><i class="ti ti-tool"></i></span><div><b data-cm-oa="engineer">0</b><span>Service engineer sent</span><small>Service engineer provided = Yes</small></div></div>
                    </div>
                </div>

                <div class="ef-card ef-chart ef-reveal" style="--d:.05s;margin-bottom:12px;">
                    <div class="ef-chtitle"><span class="ef-tleft"><span class="ef-chicon" style="background:rgba(255,93,122,.14);color:#ff5d7a;"><i class="ti ti-alert-triangle"></i></span><span>Oldest pending complaints<small data-cm-old-sub>Open / in review, oldest complaint date first</small></span></span>
                        @can('complaint_access')<a class="ef-tklink" href="{{ url('complaints') }}"><i class="ti ti-external-link"></i>Open Complaints</a>@endcan
                    </div>
                    <div class="ef-empty" data-empty="cmOldest">No pending complaints</div>
                    <div class="ef-cmlist" id="cmOldest"></div>
                </div>
            </div>

            <div id="ef-heatmap" class="ef-panel">
                <div class="ef-slabel">Customer Map</div>
                <div class="ef-card ef-soon"><i class="ti ti-map-pin"></i><h3>Coming Soon</h3><p>Customer map pins will be connected after map data is finalized.</p></div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.js"></script>
    <script>
        (() => {
            const root = document.querySelector('.ef-dashboard');
            const urls = { secondary: root.dataset.secondaryUrl, product: root.dataset.productUrl, productPrimary: root.dataset.primaryProductsUrl, primary: root.dataset.primaryUrl, employees: root.dataset.employeesUrl, empVisits: root.dataset.empVisitsUrl, empTasks: root.dataset.empTasksUrl, complaints: root.dataset.complaintsUrl };
            const charts = {};
            const colors = ['#3b82f6','#7c3aed','#16a34a','#ea580c','#d97706','#f43f5e','#06b6d4','#84cc16','#a855f7','#7d8fbf'];
            const efFy = document.getElementById('efFy');
            const state = { fy: efFy ? efFy.value : '', filterType: 'MTD', fromDate: document.getElementById('efFrom').value, toDate: document.getElementById('efTo').value, zoneId: document.getElementById('efZone').value, activeTab: 'employees', loaded: { secondary: false, product: false, productPrimary: false, primary: false, employees: false, complaints: false } };
            const loading = document.getElementById('efLoading');
            const error = document.getElementById('efError');
            const periodTag = document.getElementById('efPeriodTag');

            const compact = (value) => new Intl.NumberFormat('en-IN').format(Math.round(Number(value || 0)));
            const money = (value) => {
                value = Number(value || 0);
                if (value >= 10000000) return 'Rs. ' + (value / 10000000).toFixed(2).replace(/\.00$/, '') + ' Cr';
                if (value >= 100000) return 'Rs. ' + (value / 100000).toFixed(2).replace(/\.00$/, '') + ' L';
                return 'Rs. ' + compact(value);
            };
            const lakh = (value) => Number((Number(value || 0) / 100000).toFixed(2));
            const crore = (value) => Number((Number(value || 0) / 10000000).toFixed(2));
            const scaledMoney = (value, unit) => {
                const number = Number(value || 0).toFixed(2).replace(/\.00$/, '').replace(/(\.\d)0$/, '$1');
                return '\u20B9' + number + unit;
            };
            const chartTick = (value) => money(value).replace('Rs. ', '');
            const scaledChartOptions = (unit, indexAxis = 'x', categoryTicks = {}) => {
                const valueAxis = indexAxis === 'y' ? 'x' : 'y';
                const categoryAxis = indexAxis === 'y' ? 'y' : 'x';
                return {
                    indexAxis,
                    options: {
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: ctx => {
                                        const value = indexAxis === 'y' ? ctx.parsed.x : ctx.parsed.y;
                                        return (ctx.dataset.label ? ctx.dataset.label + ': ' : '') + scaledMoney(value, unit);
                                    }
                                }
                            }
                        },
                        scales: {
                            [categoryAxis]: {
                                ticks: Object.assign({
                                    font: { size: 9, family: 'Inter, sans-serif' },
                                    color: '#94a3b8',
                                    autoSkip: false,
                                    maxRotation: 0,
                                    minRotation: 0
                                }, categoryTicks),
                                grid: { display: false },
                                border: { display: false, dash: [3, 4] }
                            },
                            [valueAxis]: {
                                ticks: {
                                    font: { size: 9, family: 'Inter, sans-serif' },
                                    color: '#94a3b8',
                                    callback: value => scaledMoney(value, unit)
                                },
                                grid: { color: 'rgba(120,160,255,.10)' },
                                border: { display: false, dash: [3, 4] }
                            }
                        }
                    }
                };
            };
            const hasValues = (rows, keys = ['value']) => rows && rows.some(row => keys.some(key => Number(row[key] || 0) > 0));
            const setVisible = (el, show) => { if (el) el.style.display = show ? 'flex' : 'none'; };
            const setStatus = (msg = '', isError = false) => {
                root.classList.toggle('is-loading', !!msg && !isError);
                loading.style.display = 'none';
                error.style.display = msg && isError ? 'block' : 'none';
                error.textContent = isError ? msg : '';
            };
            // query string for the current filters, or for the current filters with some overridden (prefetch)
            const paramsFor = (over = {}) => {
                const f = Object.assign({ filterType: state.filterType, fromDate: state.fromDate, toDate: state.toDate, zoneId: state.zoneId, fy: state.fy }, over);
                const query = new URLSearchParams({ filterType: f.filterType });
                if (f.filterType === 'YTD' && f.fy) {
                    query.set('fy', f.fy);
                }
                if (f.filterType === 'CUSTOM') {
                    query.set('fromDate', f.fromDate);
                    query.set('toDate', f.toDate);
                }
                if (f.zoneId) {
                    query.set('zoneId', f.zoneId);
                }
                return query.toString();
            };
            const params = () => paramsFor();
            const fetchJson = async (url, qs = params(), opts = {}) => {
                const res = await fetch(url + '?' + qs + (opts.refresh ? '&refresh=1' : ''), { headers: { 'Accept': 'application/json' }, signal: opts.signal });
                if (!res.ok) throw new Error('Dashboard API failed with HTTP ' + res.status);
                return res.json();
            };
            const destroy = (id) => { if (charts[id]) { charts[id].destroy(); delete charts[id]; } };
            const empty = (id, rows, keys) => {
                const show = !hasValues(rows, keys);
                setVisible(document.querySelector(`[data-empty="${id}"]`), show);
                const canvas = document.getElementById(id);
                if (canvas) canvas.parentElement.style.display = show ? 'none' : 'block';
                if (show) destroy(id);
                return show;
            };
            // ---- Chart.js global look & feel ----
            Chart.defaults.font.family = 'Inter, sans-serif';
            Chart.defaults.color = '#7d8fbf';
            Object.assign(Chart.defaults.plugins.tooltip, {
                backgroundColor: 'rgba(15,30,53,.94)', titleColor: '#fff', bodyColor: '#cbd9ff',
                titleFont: { size: 12, weight: '600' }, bodyFont: { size: 11 }, padding: 11, cornerRadius: 10,
                caretSize: 6, boxPadding: 4, usePointStyle: true, borderColor: 'rgba(147,197,253,.25)', borderWidth: 1
            });
            const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            Chart.defaults.font.size = 10.5;
            Object.assign(Chart.defaults.plugins.tooltip, {
                backgroundColor: 'rgba(5,14,36,.96)', padding: { x: 13, y: 11 }, cornerRadius: 12, caretSize: 7, caretPadding: 8,
                titleMarginBottom: 7, bodySpacing: 5, boxWidth: 9, boxHeight: 9, boxPadding: 5, borderColor: 'rgba(34,211,238,.35)',
                titleFont: { size: 12, weight: '700' }, bodyFont: { size: 11.5, weight: '500' }
            });
            Object.assign(Chart.defaults.elements.point, { hoverRadius: 7, hoverBorderWidth: 3 });
            Chart.defaults.elements.bar.hoverBorderWidth = 0;
            // soft column band under hovered bars, dashed crosshair on line charts
            Chart.register({
                id: 'efHover',
                beforeDatasetsDraw(chart) {
                    const act = chart.tooltip && chart.tooltip.getActiveElements ? chart.tooltip.getActiveElements() : [];
                    if (!act.length || chart.config.type !== 'bar') return;
                    const { ctx, chartArea: a } = chart;
                    const horizontal = chart.options.indexAxis === 'y';
                    const scale = horizontal ? chart.scales.y : chart.scales.x;
                    const n = (chart.data.labels || []).length || 1;
                    const size = (horizontal ? a.bottom - a.top : a.right - a.left) / n;
                    const el = act[0].element;
                    ctx.save();
                    ctx.fillStyle = 'rgba(59,130,246,.07)';
                    ctx.beginPath();
                    const r = 8;
                    if (horizontal) ctx.roundRect ? ctx.roundRect(a.left, el.y - size / 2 + 2, a.right - a.left, size - 4, r) : ctx.rect(a.left, el.y - size / 2, a.right - a.left, size);
                    else ctx.roundRect ? ctx.roundRect(el.x - size / 2 + 3, a.top, size - 6, a.bottom - a.top, r) : ctx.rect(el.x - size / 2, a.top, size, a.bottom - a.top);
                    ctx.fill();
                    ctx.restore();
                },
                afterDatasetsDraw(chart) {
                    const act = chart.tooltip && chart.tooltip.getActiveElements ? chart.tooltip.getActiveElements() : [];
                    if (!act.length || chart.config.type !== 'line') return;
                    const { ctx, chartArea: a } = chart;
                    const x = act[0].element.x;
                    ctx.save();
                    ctx.setLineDash([4, 4]);
                    ctx.strokeStyle = 'rgba(100,116,139,.45)';
                    ctx.lineWidth = 1;
                    ctx.beginPath(); ctx.moveTo(x, a.top); ctx.lineTo(x, a.bottom); ctx.stroke();
                    ctx.restore();
                }
            });
            const staggered = reduceMotion ? false : {
                duration: 900, easing: 'easeOutQuart',
                delay: ctx => (ctx.type === 'data' && ctx.mode === 'default') ? ctx.dataIndex * 55 + ctx.datasetIndex * 140 : 0
            };
            const grad = (from, to, horizontal = false) => (ctx) => {
                const { chart } = ctx;
                const area = chart.chartArea;
                if (!area) return to;
                const g = horizontal
                    ? chart.ctx.createLinearGradient(area.left, 0, area.right, 0)
                    : chart.ctx.createLinearGradient(0, area.bottom, 0, area.top);
                g.addColorStop(0, from);
                g.addColorStop(1, to);
                return g;
            };
            const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            const countUp = (el, to, fmt, duration = 1000) => {
                if (!el) return;
                to = Number(to || 0);
                if (reduceMotion) { el.textContent = fmt(to); return; }
                const start = performance.now();
                const step = (now) => {
                    const p = Math.max(0, Math.min(1, (now - start) / duration));
                    el.textContent = fmt(to * (1 - Math.pow(1 - p, 3)));
                    if (p < 1) requestAnimationFrame(step);
                };
                requestAnimationFrame(step);
            };
            // Draws a small label at the end of each bar of dataset 0
            const endLabels = (getText) => ({
                id: 'efEndLabels',
                afterDatasetsDraw(chart) {
                    const meta = chart.getDatasetMeta(0);
                    if (!meta || meta.hidden) return;
                    const { ctx } = chart;
                    const horizontal = chart.options.indexAxis === 'y';
                    ctx.save();
                    ctx.font = '600 10px Inter, sans-serif';
                    ctx.fillStyle = '#a9bce6';
                    ctx.textBaseline = 'middle';
                    meta.data.forEach((el, i) => {
                        const text = getText(i);
                        if (!text) return;
                        const p = el.getProps(['x', 'y', 'base'], true);
                        if (horizontal) {
                            const ds1 = chart.data.datasets.length > 1 ? chart.getDatasetMeta(1)?.data?.[i] : null;
                            const x = Math.max(p.x, ds1 ? ds1.getProps(['x'], true).x : 0);
                            ctx.textAlign = 'left';
                            ctx.fillText(text, x + 6, p.y);
                        } else {
                            ctx.textAlign = 'center';
                            ctx.fillText(text, p.x, p.y - 9);
                        }
                    });
                    ctx.restore();
                }
            });
            const withPad = (cfg, padding) => { cfg.options.layout = { padding }; return cfg; };
            const stateTones = [['rgba(59,130,246,.14)','#7cc8ff'],['rgba(18,209,142,.12)','#4ade80'],['rgba(168,85,247,.12)','#c4b5fd'],['rgba(249,115,22,.12)','#fdba74'],['rgba(34,211,238,.12)','#67e8f9'],['rgba(236,72,153,.12)','#f9a8d4'],['rgba(250,204,21,.12)','#fde047'],['rgba(120,160,255,.08)','#cbd9ff']];

            const baseOptions = (indexAxis = 'x') => ({
                responsive: true,
                maintainAspectRatio: false,
                animation: staggered,
                interaction: { mode: 'index', intersect: false },
                indexAxis,
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => money(indexAxis === 'y' ? ctx.parsed.x : ctx.parsed.y) } } },
                scales: {
                    x: { ticks: { font: { size: 9, family: 'Inter, sans-serif' }, color: '#94a3b8', callback: indexAxis === 'y' ? chartTick : undefined }, grid: { display: indexAxis === 'y', color: 'rgba(0,0,0,.04)' }, border: { display: false, dash: [3, 4] } },
                    y: { ticks: { font: { size: 9, family: 'Inter, sans-serif' }, color: '#94a3b8', callback: indexAxis === 'y' ? undefined : chartTick }, grid: { color: 'rgba(120,160,255,.10)', display: indexAxis !== 'y' }, border: { display: false, dash: [3, 4] } }
                }
            });
            const bar = (id, labels, datasets, opts = {}) => {
                destroy(id);
                const options = baseOptions(opts.indexAxis);
                if (opts.options) {
                    Object.assign(options, opts.options);
                    if (opts.options.scales) {
                        options.scales = options.scales || {};
                        options.scales.x = Object.assign(baseOptions(opts.indexAxis).scales.x, opts.options.scales.x || {});
                        options.scales.y = Object.assign(baseOptions(opts.indexAxis).scales.y, opts.options.scales.y || {});
                    }
                    if (opts.options.plugins) {
                        options.plugins = Object.assign(baseOptions(opts.indexAxis).plugins, opts.options.plugins);
                    }
                }
                charts[id] = new Chart(document.getElementById(id), { type: 'bar', data: { labels, datasets }, options, plugins: opts.plugins || [] });
            };
            const line = (id, labels, datasets, opts = {}) => {
                destroy(id);
                const options = baseOptions();
                if (opts.options) {
                    Object.assign(options, opts.options);
                    if (opts.options.scales) {
                        options.scales = options.scales || {};
                        options.scales.x = Object.assign(baseOptions().scales.x, opts.options.scales.x || {});
                        options.scales.y = Object.assign(baseOptions().scales.y, opts.options.scales.y || {});
                    }
                    if (opts.options.plugins) {
                        options.plugins = Object.assign(baseOptions().plugins, opts.options.plugins);
                    }
                }
                charts[id] = new Chart(document.getElementById(id), { type: 'line', data: { labels, datasets }, options });
            };
            const doughnut = (id, rows, onHover, palette = colors) => {
                destroy(id);
                charts[id] = new Chart(document.getElementById(id), {
                    type: 'doughnut',
                    data: { labels: rows.map(r => r.label), datasets: [{ data: rows.map(r => Number(r.value || 0)), backgroundColor: rows.map((r, i) => palette[i % palette.length]), borderWidth: 2, borderColor: '#081a40', hoverOffset: 10, borderRadius: 4, spacing: 1 }] },
                    options: {
                        responsive: true, maintainAspectRatio: false, cutout: '70%', layout: { padding: 8 },
                        animation: reduceMotion ? false : { animateRotate: true, animateScale: true, duration: 1100, easing: 'easeOutQuart' },
                        onHover: (evt, els) => onHover && onHover(els.length ? els[0].index : -1),
                        plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => {
                            const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                            return ` ${ctx.label}: ${money(ctx.parsed)} (${total ? (ctx.parsed / total * 100).toFixed(1) : 0}%)`;
                        } } } }
                    }
                });
            };
            const updateBadges = (label) => {
                periodTag.textContent = label;
                document.querySelectorAll('[data-badge]').forEach(el => el.textContent = label);
            };
            const resetLoaded = () => {
                stopPrefetch(); // runs only from filter handlers, after stopPrefetch is defined
                Object.keys(state.loaded).forEach(key => { state.loaded[key] = false; });
            };
            const renderBreakdown = (rows) => {
                const meta = {
                    Retailers: ['ti-building-store', 'rgba(59,130,246,.14)', '#2563eb', '#93c5fd'],
                    Mechanics: ['ti-tool', 'rgba(168,85,247,.12)', '#7c3aed', '#c4b5fd'],
                    Garages: ['ti-car', 'rgba(249,115,22,.12)', '#ea580c', '#fdba74'],
                    Workshops: ['ti-hammer', 'rgba(18,209,142,.12)', '#16a34a', '#86efac']
                };
                const wrap = document.getElementById('efBreakdown');
                if (!rows.length) { wrap.innerHTML = '<div class="ef-card" style="grid-column:1/-1;padding:18px;text-align:center;color:var(--txt3);">No data</div>'; return; }
                wrap.innerHTML = rows.map((row, i) => {
                    const m = meta[row.type] || ['ti-user', 'rgba(59,130,246,.14)', '#2563eb', '#93c5fd'];
                    return `<div class="ef-card ef-ccard ef-reveal" style="--d:${(i * .07 + .05).toFixed(2)}s">
                        <div class="ef-ctop"><div class="ef-cicon" style="background:${m[1]};color:${m[2]};"><i class="ti ${m[0]}"></i></div><span class="ef-ctag" style="background:${m[1]};color:${m[2]};">${esc(row.type)}</span></div>
                        <div class="ef-ctotal" data-count="${Number(row.total || 0)}">0</div><div class="ef-clbl">Total Registered</div>
                        <div class="ef-csplit"><div class="ef-csb active"><div class="ef-csnum" data-count="${Number(row.active || 0)}">0</div><div class="ef-cslbl">Active</div></div><div class="ef-csb inactive"><div class="ef-csnum" data-count="${Number(row.inactive || 0)}">0</div><div class="ef-cslbl">Inactive</div></div></div>
                        <div class="ef-cbar-wrap"><div class="ef-track"><div class="ef-fill" style="width:${Math.max(Number(row.activePercent || 0), 1)}%;background:linear-gradient(90deg,${m[3]},${m[2]});"></div></div><div class="ef-cpct">${esc(row.activePercent)}% active</div></div>
                    </div>`;
                }).join('');
                wrap.querySelectorAll('[data-count]').forEach(el => countUp(el, el.dataset.count, compact));
            };
            const renderTopCustomers = (top, id = 'sTop') => {
                const list = document.getElementById(id);
                const chips = document.getElementById(id + 'States');
                const show = hasValues(top);
                setVisible(document.querySelector(`[data-empty="${id}"]`), !show);
                list.style.display = show ? 'flex' : 'none';
                chips.style.display = show ? 'flex' : 'none';
                if (!show) { list.innerHTML = ''; chips.innerHTML = ''; return { orders: 0, states: 0 }; }

                const max = Math.max(...top.map(r => Number(r.value || 0)), 1);
                const total = top.reduce((s, r) => s + Number(r.value || 0), 0);
                // Group by state for colour consistency + summary chips
                const byState = {};
                top.forEach(r => {
                    const st = r.state && r.state !== '-' ? r.state : 'Unknown';
                    byState[st] = byState[st] || { count: 0, value: 0 };
                    byState[st].count++;
                    byState[st].value += Number(r.value || 0);
                });
                const stateOrder = Object.keys(byState).sort((a, b) => byState[b].value - byState[a].value);
                const tone = (st) => stateTones[stateOrder.indexOf(st) % stateTones.length];

                chips.innerHTML = stateOrder.map(st => {
                    const t = tone(st);
                    return `<span class="ef-st" style="--st-bg:${t[0]};--st-fg:${t[1]};" title="${esc(money(byState[st].value))}"><i class="ti ti-map-pin"></i>${esc(st)}<b>${byState[st].count}</b></span>`;
                }).join('');

                list.innerHTML = top.map((r, i) => {
                    const st = r.state && r.state !== '-' ? r.state : 'Unknown';
                    const t = tone(st);
                    const value = Number(r.value || 0);
                    const share = total ? (value / total * 100).toFixed(1) : '0.0';
                    const orders = Number(r.orders || 0);
                    return `<div class="ef-lbrow" style="--i:${i};" title="${esc(r.label)} - ${esc(st)}${r.city ? ', ' + esc(r.city) : ''}">
                        <span class="ef-rank ${i < 3 ? 'r' + (i + 1) : ''}">${i + 1}</span>
                        <div class="ef-lbmain">
                            <div class="ef-lbhead"><span class="ef-lbname">${esc(r.label)}</span><span class="ef-lbval">${esc(scaledMoney(lakh(value), 'L'))}</span></div>
                            <div class="ef-lbmeta">
                                <span class="ef-st" style="--st-bg:${t[0]};--st-fg:${t[1]};"><i class="ti ti-map-pin"></i>${esc(st)}</span>
                                ${r.city ? `<span>${esc(r.city)}</span>` : ''}
                                ${orders ? `<span>&middot; ${compact(orders)} order${orders > 1 ? 's' : ''}</span>` : ''}
                                <span class="ef-lbshare">${share}%</span>
                            </div>
                            <div class="ef-lbtrack"><div class="ef-lbfill" style="--w:${Math.max(value / max * 100, 2).toFixed(1)}%;"></div></div>
                        </div>
                    </div>`;
                }).join('');
                return { orders: top.reduce((s, r) => s + Number(r.orders || 0), 0), states: stateOrder.filter(s => s !== 'Unknown').length };
            };
            // Target gap pill + animated achievement ring (shared by Secondary & Primary)
            const renderAchievement = (attr, ach, target, pct) => {
                const q = key => document.querySelector(`[${attr}="${key}"]`);
                const fill = target ? Math.min(ach / target * 100, 100) : 0;
                const prog = target ? `<div class="ef-kprog"><div style="width:${fill.toFixed(1)}%"></div></div><div class="ef-kprog-l"><span>Progress</span><b>${(ach / target * 100).toFixed(1)}%</b></div>` : '';
                q('targetGap').innerHTML = prog + (!target
                    ? `<span class="ef-pill warn"><i class="ti ti-alert-circle"></i>No target set for this period</span>`
                    : (ach >= target
                        ? `<span class="ef-pill ok"><i class="ti ti-circle-check"></i>Target exceeded by ${esc(money(ach - target))}</span>`
                        : `<span class="ef-pill warn"><i class="ti ti-trending-down"></i>${esc(money(target - ach))} short &middot; ${(100 - pct).toFixed(1)}% gap</span>`));
                const card = q('achCard');
                const tone = pct >= 100 ? 'green' : pct >= 75 ? '' : pct >= 50 ? 'amber' : 'purple';
                card.classList.remove('green', 'amber', 'purple');
                if (tone) card.classList.add(tone);
                const ring = q('ring');
                ring.style.opacity = pct > 0 ? 1 : 0; // a zero-length round cap would show as a stray dot
                const circ = 2 * Math.PI * 31;
                ring.style.strokeDashoffset = circ;
                requestAnimationFrame(() => requestAnimationFrame(() => { ring.style.strokeDashoffset = circ * (1 - Math.min(pct, 100) / 100); }));
            };
            // Year-on-year growth (Secondary / Primary): one clearly different colour per financial year (oldest -> current),
            // months on the x-axis (Apr..Mar), tooltip with each FY's value and the change vs the previous FY.
            const yoyPalette = [['#fdba74', '#ea580c'], ['#93c5fd', '#2563eb'], ['#86efac', '#4ade80']];
            const renderYoy = (id, yoy) => {
                const rows = yoy.flatMap(y => y.data || []);
                const pal = i => yoyPalette[yoyPalette.length - yoy.length + i] || [colors[i % colors.length], colors[i % colors.length]];
                document.getElementById(id + 'Legend').innerHTML = yoy.map((s, i) => {
                    const c = pal(i);
                    return `<span class="ef-legitem"><span class="ef-legsq" style="background:linear-gradient(${c[0]},${c[1]});"></span>${esc(s.label)}</span>`;
                }).join('');
                if (empty(id, rows)) return;
                const months = (yoy[0]?.data || []).map(r => String(r.label).split(' ')[0]);
                const cfg = scaledChartOptions('Cr', 'x');
                cfg.options.plugins.tooltip.callbacks = {
                    title: items => months[items[0]?.dataIndex] || '',
                    label: c => {
                        const r = (yoy[c.datasetIndex]?.data || [])[c.dataIndex] || {};
                        return ` ${c.dataset.label} (${r.label || ''}): ${scaledMoney(c.parsed.y, 'Cr')}`;
                    },
                    afterBody: items => {
                        const i = items[0]?.dataIndex;
                        const val = k => Number(((yoy[k]?.data || [])[i] || {}).value || 0);
                        const lines = [];
                        for (let k = yoy.length - 1; k > 0; k--) {
                            const cur = val(k), prev = val(k - 1);
                            if (cur > 0 && prev > 0) lines.push(`${yoy[k].label} vs ${yoy[k - 1].label}: ${cur >= prev ? '▲' : '▼'} ${Math.abs((cur - prev) / prev * 100).toFixed(1)}%`);
                        }
                        return lines.length ? [''].concat(lines) : '';
                    },
                };
                bar(id, months, yoy.map((series, i) => {
                    const c = pal(i);
                    return { label: series.label, data: (series.data || []).map(r => crore(r.value)), backgroundColor: grad(c[0], c[1]), hoverBackgroundColor: c[1], borderRadius: 4, borderSkipped: false, maxBarThickness: 14, categoryPercentage: .78, barPercentage: .9 };
                }), cfg);
            };
            const renderSecondary = (data) => {
                updateBadges(data.periodLabel);
                // state trend follows the secondary filters; starts with the top-selling state unless the user picked one
                stateTrend.refresh(data.topState || null);
                secondaryStateBars.render((data.charts || {}).stateWiseSales, (data.charts || {}).stateWisePrevLabel);
                const k = data.kpis;
                const pct = Number(k.overallAchievementPercent || 0);
                const pctFmt = v => Number(v).toFixed(1).replace(/\.0$/, '') + '%';
                countUp(document.querySelector('[data-kpi="totalRegistrations"]'), k.totalRegistrations, compact);
                countUp(document.querySelector('[data-kpi="activeCustomers"]'), k.activeCustomers, compact);
                countUp(document.querySelector('[data-kpi="secondarySalesAchievement"]'), k.secondarySalesAchievement, money);
                countUp(document.querySelector('[data-kpi="secondarySalesTarget"]'), k.secondarySalesTarget, money);
                countUp(document.querySelector('[data-kpi="overallAchievementPercent"]'), pct, pctFmt, 1200);
                document.querySelector('[data-kpi="targetSub"]').textContent = 'vs ' + money(k.secondarySalesTarget) + ' target';
                const activeShare = Number(k.totalRegistrations) ? (Number(k.activeCustomers) / Number(k.totalRegistrations) * 100).toFixed(1) : 0;
                document.querySelector('[data-kpi="activeShare"]').textContent = activeShare + '% of registered base';

                const target = Number(k.secondarySalesTarget || 0);
                const ach = Number(k.secondarySalesAchievement || 0);
                renderAchievement('data-kpi', ach, target, pct);

                renderBreakdown(data.customerBreakdown || []);

                const top = data.charts.topCustomers || [];
                const topInfo = renderTopCustomers(top);
                countUp(document.querySelector('[data-hero="sales"]'), ach, money);
                countUp(document.querySelector('[data-hero="orders"]'), topInfo.orders, compact);
                countUp(document.querySelector('[data-hero="states"]'), topInfo.states, compact);

                const targetRows = data.charts.salesVsTarget || [];
                if (!empty('sTarget', targetRows, ['achievement', 'target'])) bar('sTarget', targetRows.map(r => r.label), [
                    { label: 'Achievement', data: targetRows.map(r => lakh(r.achievement)), backgroundColor: grad('#60a5fa', '#7cc8ff'), borderRadius: 6, borderSkipped: false, maxBarThickness: 26, categoryPercentage: .6, barPercentage: .85 },
                    { label: 'Target', data: targetRows.map(r => lakh(r.target)), backgroundColor: 'rgba(120,160,255,.16)', hoverBackgroundColor: 'rgba(125,143,191,.45)', borderRadius: 6, borderSkipped: false, maxBarThickness: 26, categoryPercentage: .6, barPercentage: .85 }
                ], Object.assign(withPad(scaledChartOptions('L', 'x'), { top: 16 }), {
                    plugins: [endLabels(i => {
                        const r = targetRows[i];
                        return r && Number(r.target) > 0 ? Math.round(r.achievement / r.target * 100) + '%' : '';
                    })]
                }));

                const trend = data.charts.salesTrend || [];
                if (!empty('sTrend', trend)) {
                    if (trend.length < 3) {
                        // Too few points for a line - show as bars instead
                        bar('sTrend', trend.map(r => r.label), [{ label: 'Sales', data: trend.map(r => crore(r.value)), backgroundColor: grad('#67e8f9', '#0891b2'), borderRadius: 8, borderSkipped: false, maxBarThickness: 46 }], scaledChartOptions('Cr', 'x'));
                    } else {
                        line('sTrend', trend.map(r => r.label), [{
                            label: 'Sales', data: trend.map(r => crore(r.value)), borderColor: '#0891b2',
                            backgroundColor: (ctx) => {
                                const a = ctx.chart.chartArea; if (!a) return 'rgba(8,145,178,.1)';
                                const g = ctx.chart.ctx.createLinearGradient(0, a.top, 0, a.bottom);
                                g.addColorStop(0, 'rgba(8,145,178,.28)'); g.addColorStop(1, 'rgba(8,145,178,0)'); return g;
                            },
                            fill: true, tension: .4, pointRadius: 3, pointHoverRadius: 6, pointBackgroundColor: '#081a40', pointBorderColor: '#0891b2', pointBorderWidth: 2, borderWidth: 2.5
                        }], scaledChartOptions('Cr', 'x'));
                    }
                }

                renderYoy('sYoy', data.charts.yoyGrowth || []);

                const region = (data.charts.regionWiseSales || []).slice().sort((a, b) => Number(b.achievement || 0) - Number(a.achievement || 0));
                if (!empty('sRegion', region, ['achievement', 'target'])) bar('sRegion', region.map(r => r.label), [
                    { label: 'Achievement', data: region.map(r => lakh(r.achievement)), backgroundColor: grad('#86efac', '#16a34a', true), borderRadius: 6, borderSkipped: false, maxBarThickness: 14, categoryPercentage: .75, barPercentage: .9 },
                    { label: 'Target', data: region.map(r => lakh(r.target)), backgroundColor: 'rgba(120,160,255,.16)', hoverBackgroundColor: 'rgba(125,143,191,.45)', borderRadius: 6, borderSkipped: false, maxBarThickness: 14, categoryPercentage: .75, barPercentage: .9 }
                ], Object.assign(withPad(scaledChartOptions('L', 'y', { font: { size: 10, weight: '600', family: 'Inter, sans-serif' }, color: '#a9bce6' }), { right: 44 }), {
                    plugins: [endLabels(i => {
                        const r = region[i];
                        if (!r) return '';
                        return Number(r.target) > 0 ? Math.round(r.achievement / r.target * 100) + '%' : (Number(r.achievement) > 0 ? scaledMoney(lakh(r.achievement), 'L') : '');
                    })]
                }));
            };
            const setRing = (el, pct) => {
                if (!el) return;
                const circ = 2 * Math.PI * 31;
                el.style.strokeDashoffset = circ;
                requestAnimationFrame(() => requestAnimationFrame(() => { el.style.strokeDashoffset = circ * (1 - Math.min(Math.max(pct, 0), 100) / 100); }));
            };
            // Ranked product list (top sellers / slow movers)
            const renderProductList = (rows, id, segColor, slow = false, metric = 'value') => {
                const list = document.getElementById(id);
                const show = hasValues(rows);
                setVisible(document.querySelector(`[data-empty="${id}"]`), !show);
                list.style.display = show ? 'flex' : 'none';
                if (!show) { list.innerHTML = ''; return; }
                const byQty = metric === 'qty';
                const m = r => Number((byQty ? r.qty : r.value) || 0);
                const max = Math.max(...rows.map(m), 1);
                const total = rows.reduce((s, r) => s + m(r), 0);
                list.innerHTML = rows.map((r, i) => {
                    const value = Number(r.value || 0);
                    const qty = Number(r.qty || 0);
                    const mv = m(r);
                    const t = r.segment ? segColor(r.segment) : null;
                    const rank = slow ? `<span class="ef-rank"><i class="ti ti-arrow-down-right" style="font-size:13px;"></i></span>` : `<span class="ef-rank ${i < 3 ? 'r' + (i + 1) : ''}">${i + 1}</span>`;
                    return `<div class="ef-lbrow" style="--i:${Math.min(i, 14)};" title="${esc(r.label)}${r.code ? ' (' + esc(r.code) + ')' : ''}">
                        ${rank}
                        <div class="ef-lbmain">
                            <div class="ef-lbhead"><span class="ef-lbname">${esc(r.label)}</span><span class="ef-lbval">${byQty ? compact(qty) + ' units' : esc(money(value).replace('Rs. ', '₹'))}</span></div>
                            <div class="ef-lbmeta">
                                ${Number(r.is_npd) === 1 ? `<span class="ef-npd" title="New product (launched in last 12 months)"><i class="ti ti-sparkles"></i>NPD</span>` : ''}
                                ${r.code ? `<span class="ef-lbcode">${esc(r.code)}</span>` : ''}
                                ${t ? `<span class="ef-st" style="--st-bg:${t}1a;--st-fg:${t};"><i class="ti ti-category"></i>${esc(r.segment)}</span>` : ''}
                                ${byQty ? `<span>${esc(money(value).replace('Rs. ', '₹'))}</span>` : (qty ? `<span>${compact(qty)} units</span>` : '')}
                                <span class="ef-lbshare" title="Share of ${byQty ? 'units' : 'value'} in this list">${total ? (mv / total * 100).toFixed(1) : '0.0'}%</span>
                            </div>
                            <div class="ef-lbtrack"><div class="ef-lbfill" style="--w:${Math.max(mv / max * 100, 2).toFixed(1)}%;"></div></div>
                        </div>
                    </div>`;
                }).join('');
            };
            const shortLabel = (txt, n = 24) => { txt = String(txt ?? ''); return txt.length > n ? txt.slice(0, n - 1) + '…' : txt; };
            // Top / Bottom 10 NPD charts, each with its own Value / Quantity toggle
            let npdData = {};
            const npdMetric = { top: 'value', bottom: 'value' };
            const npdMeta = {
                top: { title: 'Top 10 NPD Sale', value: ['topNpdByValue', '#f9a8d4', '#f9a8d4'], qty: ['topNpdByQty', '#67e8f9', '#67e8f9'] },
                bottom: { title: 'Bottom 10 NPD Sale', value: ['bottomNpdByValue', '#fdba74', '#fdba74'], qty: ['bottomNpdByQty', '#a5b4fc', '#a5b4fc'] }
            };
            const moneyScale = (max) => max >= 10000000 ? { div: 10000000, unit: 'Cr' } : max >= 100000 ? { div: 100000, unit: 'L' } : max >= 1000 ? { div: 1000, unit: 'K' } : { div: 1, unit: '' };
            const renderNpdChart = (kind) => {
                const metric = npdMetric[kind];
                const byQty = metric === 'qty';
                const [key, from, to] = npdMeta[kind][metric];
                const rows = npdData[key] || [];
                const id = 'pNpd_' + kind;
                document.querySelector(`[data-npd-title="${kind}"]`).textContent = `${npdMeta[kind].title} – ${byQty ? 'Quantity' : 'Value'} wise`;
                if (empty(id, rows, [metric])) return;
                const sc = moneyScale(Math.max(...rows.map(r => Number(r.value || 0)), 0));
                const scaled = v => Number((Number(v || 0) / sc.div).toFixed(2));
                const fmt = r => byQty ? compact(r.qty) + ' units' : scaledMoney(scaled(r.value), sc.unit);
                const cfg = withPad(scaledChartOptions(sc.unit, 'y', { font: { size: 10, weight: '600', family: 'Inter, sans-serif' }, color: '#a9bce6' }), { right: 70 });
                if (byQty) cfg.options.scales.x.ticks.callback = v => compact(v);
                cfg.options.plugins.tooltip.callbacks = {
                    title: items => rows[items[0]?.dataIndex]?.label || '',
                    label: ctx => {
                        const r = rows[ctx.dataIndex] || {};
                        return [` Value: ${money(r.value)}`, ` Quantity: ${compact(r.qty)} units`];
                    },
                    afterBody: items => {
                        const r = rows[items[0]?.dataIndex] || {};
                        const out = [];
                        if (r.code) out.push('Code: ' + r.code);
                        if (r.segment) out.push('Segment: ' + r.segment);
                        if (r.launch_date) out.push('Launched: ' + new Date(String(r.launch_date).replace(' ', 'T')).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }));
                        return out;
                    }
                };
                bar(id, rows.map(r => shortLabel(r.label)), [{
                    label: byQty ? 'Quantity' : 'Value',
                    data: rows.map(r => byQty ? Number(r.qty || 0) : scaled(r.value)),
                    backgroundColor: grad(from, to, true), borderRadius: 6, borderSkipped: false, maxBarThickness: 18, categoryPercentage: .8, barPercentage: .9
                }], Object.assign(cfg, { plugins: [endLabels(i => rows[i] ? fmt(rows[i]) : '')] }));
            };
            document.querySelectorAll('[data-npd-chart]').forEach(btn => btn.addEventListener('click', () => {
                const kind = btn.dataset.npdChart;
                document.querySelectorAll(`[data-npd-chart="${kind}"]`).forEach(b => b.classList.toggle('active', b === btn));
                npdMetric[kind] = btn.dataset.metric;
                renderNpdChart(kind);
            }));
            const renderNpd = (data, totalSales, totalQty) => {
                const k = data.kpis || {};
                const c = data.charts || {};
                const q = key => document.querySelector(`[data-pd-npd="${key}"]`);
                const npdSales = Number(k.npdSales || 0);
                const npdQty = Number(k.npdQuantity || 0);
                const skus = Number(k.npdSkusSold || 0);
                const catalog = Number(k.npdCatalog || 0);
                const pct = (a, b) => b ? a / b * 100 : 0;
                countUp(q('sales'), npdSales, money);
                countUp(q('qty'), npdQty, compact);
                countUp(q('skus'), skus, compact);
                q('salesShare').textContent = pct(npdSales, totalSales).toFixed(1) + '%';
                q('qtyShare').textContent = pct(npdQty, totalQty).toFixed(1) + '%';
                q('skuShare').textContent = pct(skus, catalog).toFixed(1) + '%';
                q('skuSub').textContent = 'of ' + compact(catalog) + ' NPD SKUs';
                requestAnimationFrame(() => requestAnimationFrame(() => {
                    q('salesBar').style.width = Math.min(pct(npdSales, totalSales), 100) + '%';
                    q('qtyBar').style.width = Math.min(pct(npdQty, totalQty), 100) + '%';
                    q('skuBar').style.width = Math.min(pct(skus, catalog), 100) + '%';
                }));

                npdData = c;
                renderNpdChart('top');
                renderNpdChart('bottom');
            };
            let pdTop = null;
            let pdMetric = 'value';
            const renderTopProducts = () => {
                if (!pdTop) return;
                const c = pdTop.data.charts;
                const rows = pdMetric === 'qty' ? (c.topProductsByQty || (c.topProducts || []).slice().sort((a, b) => Number(b.qty || 0) - Number(a.qty || 0))) : (c.topProducts || []);
                document.querySelector('[data-pd-topsub]').textContent = pdMetric === 'qty' ? 'Top 23 by units sold, with segment & value' : `Top 23 by ${pdMode === 'primary' ? 'primary sale' : 'order'} value, with segment & units`;
                renderProductList(rows, 'pTop', pdTop.segColor, false, pdMetric);
                document.getElementById('pTop').scrollTop = 0;
            };
            document.querySelectorAll('[data-pd-metric]').forEach(btn => btn.addEventListener('click', () => {
                document.querySelectorAll('[data-pd-metric]').forEach(b => b.classList.toggle('active', b === btn));
                pdMetric = btn.dataset.pdMetric;
                renderTopProducts();
            }));
            // ---- Top products: search any product and show its details ----
            const pSearch = document.getElementById('pTopSearch');
            const pSearchClear = document.getElementById('pTopSearchClear');
            const pResults = document.getElementById('pTopResults');
            const pTopWrap = document.getElementById('pTopWrap');
            const pSearchUrl = root.dataset.productSearchUrl;
            let pSearchTimer = null;
            let pSearchSeq = 0;
            let pSearchRows = [];
            // browse list (box clicked, nothing typed): top sellers of the period, cached per filter for a minute
            const pBrowse = { rows: [], key: '', at: 0, active: false };
            const pRupee = v => money(v).replace('Rs. ', '₹');
            const pSegChip = (seg) => {
                if (!seg) return '';
                const t = pdTop ? pdTop.segColor(seg) : '#7d8fbf';
                return `<span class="ef-st" style="--st-bg:${t}1a;--st-fg:${t};"><i class="ti ti-category"></i>${esc(seg)}</span>`;
            };
            const pMeta = (r) => `${Number(r.is_npd) === 1 ? '<span class="ef-npd" title="New product (launched in last 12 months)"><i class="ti ti-sparkles"></i>NPD</span>' : ''}
                ${r.code ? `<span class="ef-lbcode">${esc(r.code)}</span>` : ''}
                ${r.partNo && r.partNo !== r.code ? `<span class="ef-lbcode" title="Part no">${esc(r.partNo)}</span>` : ''}
                ${pSegChip(r.segment)}`;
            const showSearch = (on) => {
                pResults.hidden = !on;
                pTopWrap.hidden = on;
                pSearchClear.hidden = !pSearch.value;
            };
            const renderSearchList = () => {
                if (!pSearchRows.length) {
                    pResults.innerHTML = pBrowse.active && !pSearch.value.trim()
                        ? '<div class="ef-psmsg"><i class="ti ti-mood-empty"></i> No product sales in this period – type to search the catalogue</div>'
                        : `<div class="ef-psmsg"><i class="ti ti-mood-empty"></i> No product found for “${esc(pSearch.value.trim())}”</div>`;
                    return;
                }
                pResults.innerHTML = (pBrowse.active ? `<div class="ef-ptdrophead">Top-selling products this period · type to search all</div>` : '') + pSearchRows.map((r, i) => `<button type="button" class="ef-psitem" data-ps-index="${i}">
                        <span class="ef-rank">${r.rank ? '#' + r.rank : '–'}</span>
                        <span class="ef-lbmain">
                            <span class="ef-lbhead"><span class="ef-lbname">${esc(r.label)}</span><span class="ef-lbval">${r.value ? esc(pRupee(r.value)) : 'No sale'}</span></span>
                            <span class="ef-lbmeta">${pMeta(r)}${r.qty ? `<span>${compact(r.qty)} units</span>` : ''}</span>
                        </span>
                        <i class="ti ti-chevron-right"></i>
                    </button>`).join('');
            };
            const renderProductDetail = (r) => {
                const trend = r.trend || [];
                const maxT = Math.max(...trend.map(t => Number(t.value || 0)), 1);
                const p = r.primary || {};
                pResults.innerHTML = `
                    ${pSearchRows.length > 1 ? '<button type="button" class="ef-pdback" data-ps-back><i class="ti ti-arrow-left"></i> All results</button>' : ''}
                    <div class="ef-pdhead">
                        <div class="ef-pdname">${esc(r.label)}</div>
                        <div class="ef-lbmeta">${pMeta(r)}</div>
                    </div>
                    <div class="ef-pdgrid">
                        <div class="ef-pdstat hl"><span>Sale value</span><b>${esc(pRupee(r.value))}</b></div>
                        <div class="ef-pdstat"><span>Units sold</span><b>${compact(r.qty)}</b></div>
                        <div class="ef-pdstat"><span>${pdMode === 'primary' ? 'Invoices' : 'Orders'}</span><b>${compact(r.orders)}</b></div>
                        <div class="ef-pdstat"><span>${pdMode === 'primary' ? 'Dealers' : 'Customers'}</span><b>${compact(r.customers)}</b></div>
                        <div class="ef-pdstat"><span>Avg rate / unit</span><b>${r.avgRate ? esc(pRupee(r.avgRate)) : 'No data'}</b></div>
                        <div class="ef-pdstat"><span>Rank by value</span><b>${r.rank ? '#' + r.rank + ' <small style="font-weight:500;color:var(--txt3)">of ' + compact(r.rankOf) + '</small>' : 'Not sold'}</b></div>
                        <div class="ef-pdstat"><span>Share of sales</span><b>${Number(r.share || 0).toFixed(2)}%</b></div>
                        <div class="ef-pdstat"><span>Last order</span><b>${esc(r.lastOrder || 'No data')}</b></div>
                    </div>
                    ${r.primary ? `<div class="ef-pdsec">Primary sales · item code ${esc(r.code || '-')}</div>
                    <div class="ef-pdgrid">
                        <div class="ef-pdstat"><span>Net value</span><b>${esc(pRupee(p.value || 0))}</b></div>
                        <div class="ef-pdstat"><span>Quantity</span><b>${compact(p.qty || 0)}</b></div>
                        <div class="ef-pdstat"><span>Invoices</span><b>${compact(p.invoices || 0)}</b></div>
                    </div>` : ''}
                    ${trend.length > 1 ? `<div class="ef-pdsec">Month-wise sale value</div>
                    <div class="ef-pdbars">${trend.map(t => {
                        const v = Number(t.value || 0);
                        return `<div class="ef-pdbar ${v ? '' : 'zero'}" title="${esc(t.label)}: ${esc(pRupee(v))} · ${compact(t.qty)} units"><i style="height:${Math.max(v / maxT * 100, 2).toFixed(1)}%"></i><small>${esc(t.label)}</small></div>`;
                    }).join('')}</div>` : ''}`;
                pResults.scrollTop = 0;
            };
            // Nothing / one letter typed: the browse list (filtered here by that letter). 2+ letters: full server search.
            const runProductBrowse = async () => {
                const term = pSearch.value.trim().toLowerCase();
                const seq = ++pSearchSeq;
                const key = params() + pdSrc();
                pBrowse.active = true;
                showSearch(true);
                if (pBrowse.key !== key || Date.now() - pBrowse.at > 60000) {
                    pResults.innerHTML = '<div class="ef-psmsg"><i class="ti ti-loader-2"></i> Loading products…</div>';
                    try {
                        const res = await fetch(pSearchUrl + '?' + key + '&lite=1&all=1&limit=200&q=', { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) throw new Error('HTTP ' + res.status);
                        const json = await res.json();
                        if (seq !== pSearchSeq) return;
                        pBrowse.rows = (json.results || []).map((r, i) => ({ id: r.id, label: r.label, code: r.code, segment: r.seg || '', value: r.value, qty: r.qty, rank: i + 1, browse: true }));
                        pBrowse.key = key;
                        pBrowse.at = Date.now();
                    } catch (e) {
                        if (seq === pSearchSeq) pResults.innerHTML = '<div class="ef-psmsg">Could not load products, please try again.</div>';
                        return;
                    }
                }
                if (seq !== pSearchSeq) return;
                pSearchRows = term ? pBrowse.rows.filter(r => `${r.label} ${r.code} ${r.segment}`.toLowerCase().includes(term)) : pBrowse.rows;
                renderSearchList();
                pResults.scrollTop = 0;
            };
            // a browse row only has the list figures: fetch the full product card by its code
            const openBrowseProduct = async (r) => {
                const seq = ++pSearchSeq;
                pResults.innerHTML = '<div class="ef-psmsg"><i class="ti ti-loader-2"></i> Loading product…</div>';
                try {
                    const res = await fetch(pSearchUrl + '?' + params() + pdSrc() + '&q=' + encodeURIComponent(r.code || r.label), { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const json = await res.json();
                    if (seq !== pSearchSeq) return;
                    const full = (json.results || []).find(x => String(x.id) === String(r.id)) || (json.results || [])[0];
                    if (!full) { pResults.innerHTML = '<div class="ef-psmsg">Product details not found.</div>'; return; }
                    renderProductDetail(full);
                } catch (e) {
                    if (seq === pSearchSeq) pResults.innerHTML = '<div class="ef-psmsg">Could not load the product, please try again.</div>';
                }
            };
            const runProductSearch = async () => {
                const term = pSearch.value.trim();
                if (term.length < 2) {
                    // keep the browse list open while the box has focus; otherwise back to Top products
                    if (document.activeElement === pSearch) { runProductBrowse(); return; }
                    pBrowse.active = false;
                    pSearchRows = [];
                    showSearch(false);
                    return;
                }
                pBrowse.active = false;
                const seq = ++pSearchSeq;
                showSearch(true);
                pResults.innerHTML = '<div class="ef-psmsg"><i class="ti ti-loader-2"></i> Searching…</div>';
                try {
                    const res = await fetch(pSearchUrl + '?' + params() + pdSrc() + '&q=' + encodeURIComponent(term), { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const json = await res.json();
                    if (seq !== pSearchSeq) return; // a newer search is running
                    pSearchRows = json.results || [];
                    pSearchRows.length === 1 ? renderProductDetail(pSearchRows[0]) : renderSearchList();
                } catch (e) {
                    if (seq === pSearchSeq) pResults.innerHTML = '<div class="ef-psmsg">Search failed, please try again.</div>';
                }
            };
            pSearch.addEventListener('input', () => {
                pSearchClear.hidden = !pSearch.value;
                clearTimeout(pSearchTimer);
                pSearchTimer = setTimeout(runProductSearch, 350);
            });
            pSearch.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') { clearTimeout(pSearchTimer); runProductSearch(); }
                if (e.key === 'Escape') { pSearch.value = ''; pBrowse.active = false; pSearchRows = []; showSearch(false); pSearch.blur(); }
            });
            // open the list as soon as the box is focused / clicked (like a dropdown)
            const pOpenList = () => { if (pResults.hidden && pSearch.value.trim().length < 2) runProductBrowse(); };
            pSearch.addEventListener('focus', pOpenList);
            pSearch.addEventListener('click', pOpenList);
            // clicking outside closes an untyped browse list (a typed search stays until cleared)
            pResults.addEventListener('mousedown', (e) => { if (!e.target.closest('input')) e.preventDefault(); });
            pSearch.addEventListener('blur', () => setTimeout(() => {
                if (document.activeElement !== pSearch && pBrowse.active && pSearch.value.trim().length < 2) {
                    pBrowse.active = false;
                    pSearchRows = [];
                    showSearch(false);
                }
            }, 150));
            pSearchClear.addEventListener('click', () => { pSearch.value = ''; pSearch.focus(); runProductSearch(); });
            pResults.addEventListener('click', (e) => {
                const item = e.target.closest('[data-ps-index]');
                if (item) {
                    const r = pSearchRows[Number(item.dataset.psIndex)];
                    r.browse ? openBrowseProduct(r) : renderProductDetail(r);
                } else if (e.target.closest('[data-ps-back]')) {
                    renderSearchList();
                }
            });
            // ---- Searchable trend card (Product trend, Employee trend) ----
            // Day-wise for MTD / short ranges, month-wise for YTD / long ranges (decided by the server).
            const makeTrendPicker = (cfg) => {
                const $ = id => document.getElementById(cfg.prefix + id);
                const pt = {
                    input: $('Search'), clear: $('Clear'), drop: $('Drop'), sum: $('Sum'), toggle: $('Toggle'),
                    empty: $('Empty'), box: $('Box'), title: $('Title'), sub: $('Sub'),
                    item: null, options: [], active: -1, timer: null, seq: 0, loadSeq: 0, auto: true,
                };
                const canvasId = cfg.prefix;
                const searchUrl = () => typeof cfg.searchUrl === 'function' ? cfg.searchUrl() : cfg.searchUrl;
                const json = (url) => fetch(url, { headers: { 'Accept': 'application/json' } }).then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); });
                const showDrop = (on) => {
                    pt.drop.hidden = !on;
                    pt.input.setAttribute('aria-expanded', on ? 'true' : 'false');
                    if (pt.toggle) pt.toggle.setAttribute('aria-expanded', on ? 'true' : 'false');
                };
                const renderOptions = () => {
                    if (!pt.options.length) { pt.drop.innerHTML = `<div class="ef-psmsg" style="padding:14px">No ${esc(cfg.noun)} found</div>`; showDrop(true); return; }
                    pt.drop.innerHTML = (pt.browsing ? `<div class="ef-ptdrophead">${esc(cfg.browseTitle || 'Type to search')}</div>` : '') + pt.options.map((o, i) => `<button type="button" role="option" class="ef-ptopt ${i === pt.active ? 'on' : ''} ${pt.item && String(pt.item.id) === String(o.id) ? 'sel' : ''}" data-pt-index="${i}"><b>${esc(o.label)}</b><small>${esc([o.code, o.segment].filter(Boolean).join(' · '))}</small></button>`).join('');
                    showDrop(true);
                    const on = pt.drop.querySelector('.ef-ptopt.on');
                    if (on) on.scrollIntoView({ block: 'nearest' });
                };
                // Nothing (or one letter) typed = browse: the server's default list (top sellers / all states / all employees),
                // filtered here by that letter. Two or more letters = a real server search. Browse lists are cached for a minute.
                const browseCache = new Map();
                const search = async (all = false) => {
                    const term = all ? '' : pt.input.value.trim();
                    const browse = term.length < 2;
                    const seq = ++pt.seq;
                    const url = searchUrl() + '?lite=1&' + params() + (cfg.extra ? cfg.extra() : '') + (browse ? '&all=1&q=' : '&q=' + encodeURIComponent(term));
                    if (pt.drop.hidden) { pt.drop.innerHTML = '<div class="ef-psmsg" style="padding:14px">Loading…</div>'; showDrop(true); }
                    try {
                        let hit = browse ? browseCache.get(url) : null;
                        if (!hit || Date.now() - hit.at > 60000) {
                            hit = { at: Date.now(), data: await json(url) };
                            if (browse) browseCache.set(url, hit);
                        }
                        if (seq !== pt.seq) return;
                        let opts = hit.data.results || [];
                        if (browse && term) {
                            const t = term.toLowerCase();
                            opts = opts.filter(o => `${o.label} ${o.code || ''} ${o.segment || ''}`.toLowerCase().includes(t));
                        }
                        pt.options = opts;
                        pt.browsing = browse;
                        const selIdx = pt.item ? pt.options.findIndex(o => String(o.id) === String(pt.item.id)) : -1;
                        pt.active = selIdx >= 0 ? selIdx : (pt.options.length ? 0 : -1);
                        renderOptions();
                    } catch (e) {
                        if (seq === pt.seq) { pt.drop.innerHTML = '<div class="ef-psmsg" style="padding:14px">Search failed</div>'; showDrop(true); }
                    }
                };
                const render = (d) => {
                    const day = d.granularity === 'day';
                    const points = d.points || [];
                    const item = d.item || d.product || {};
                    pt.title.textContent = item.label + ' – trend';
                    pt.sub.textContent = (day ? 'Day-wise' : 'Month-wise') + ' sale value · ' + (d.periodLabel || '') + (item.code ? ' · ' + item.code : '');
                    pt.sum.innerHTML = cfg.summary(d.summary || {}, day)
                        .map(([k, v, c]) => `<div class="ef-pdstat ${c || ''}"><span>${esc(k)}</span><b title="${esc(v)}">${esc(v)}</b></div>`).join('');

                    const hasSale = points.some(p => Number(p.value) > 0);
                    pt.empty.style.display = hasSale ? 'none' : 'flex';
                    pt.empty.textContent = `No sale for this ${cfg.noun} in ` + (d.periodLabel || 'this period');
                    pt.box.style.display = hasSale ? 'block' : 'none';
                    if (!hasSale) { destroy(canvasId); return; }

                    const series = cfg.series(points);
                    const sc = moneyScale(Math.max(...series.flatMap(s => s.values), 0));
                    const scaled = v => Number((Number(v || 0) / sc.div).toFixed(2));
                    const opts = scaledChartOptions(sc.unit, 'x');
                    opts.options.interaction = { mode: 'index', intersect: false };
                    if (series.length > 1) opts.options.plugins.legend = { display: true, position: 'top', align: 'end', labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, font: { size: 10, family: 'Inter, sans-serif' } } };
                    opts.options.plugins.tooltip.callbacks = {
                        title: items => items[0]?.label || '',
                        label: ctx => ' ' + ctx.dataset.label + ': ' + scaledMoney(ctx.parsed.y, sc.unit),
                        footer: items => cfg.tooltip ? cfg.tooltip(points[items[0]?.dataIndex] || {}) : '',
                    };
                    line(canvasId, points.map(p => p.label), series.map((s, i) => ({
                        label: s.label, data: s.values.map(scaled),
                        borderColor: s.color, borderWidth: i === 0 ? 2.5 : 2, borderDash: s.dash || [], tension: .35, fill: i === 0,
                        backgroundColor: i === 0 ? (ctx) => {
                            const area = ctx.chart.chartArea; if (!area) return s.color + '1f';
                            const g = ctx.chart.ctx.createLinearGradient(0, area.top, 0, area.bottom);
                            g.addColorStop(0, s.color + '47'); g.addColorStop(1, s.color + '00');
                            return g;
                        } : s.color,
                        pointRadius: day ? 2 : 3.5, pointHoverRadius: 6, pointBackgroundColor: s.color, pointBorderWidth: 0,
                        pointHoverBorderWidth: 2, pointHoverBorderColor: '#081a40',
                    })), opts);
                };
                const load = async () => {
                    if (!pt.item || cfg.pickOnly) return;
                    const seq = ++pt.loadSeq;
                    // trend needs another choice first (e.g. a state): say so instead of loading
                    const waiting = cfg.ready ? cfg.ready() : '';
                    if (waiting) {
                        destroy(canvasId);
                        pt.sum.innerHTML = '';
                        pt.box.style.display = 'none';
                        pt.empty.style.display = 'flex';
                        pt.empty.textContent = waiting;
                        pt.sub.textContent = waiting;
                        return;
                    }
                    pt.sub.textContent = 'Loading…';
                    try {
                        const d = await json(cfg.trendUrl + '?' + params() + (cfg.extra ? cfg.extra() : '') + '&' + cfg.idParam + '=' + encodeURIComponent(pt.item.id));
                        if (seq === pt.loadSeq) render(d);
                    } catch (e) {
                        if (seq === pt.loadSeq) pt.sub.textContent = 'Could not load the trend, please try again.';
                    }
                };
                const pick = (o, auto = false) => {
                    if (!o) return;
                    pt.item = o;
                    if (cfg.onPick) cfg.onPick(o);
                    pt.auto = auto;
                    pt.input.value = o.label;
                    pt.clear.hidden = false;
                    showDrop(false);
                    load();
                };
                pt.input.addEventListener('input', () => {
                    pt.clear.hidden = !pt.input.value;
                    clearTimeout(pt.timer);
                    pt.timer = setTimeout(search, 300);
                });
                // open the list as soon as the box is focused or clicked: the full list when it shows the current choice
                const openList = () => {
                    if (!pt.drop.hidden) return;
                    const showsChoice = !pt.input.value.trim() || (pt.item && pt.input.value === pt.item.label);
                    search(showsChoice);
                };
                pt.input.addEventListener('focus', () => { if (pt.item && pt.input.value === pt.item.label) pt.input.select(); openList(); });
                pt.input.addEventListener('click', openList);
                pt.input.addEventListener('keydown', (e) => {
                    const open = !pt.drop.hidden && pt.options.length;
                    if (e.key === 'ArrowDown' && pt.drop.hidden) { e.preventDefault(); openList(); return; }
                    if (e.key === 'ArrowDown' && open) { e.preventDefault(); pt.active = (pt.active + 1) % pt.options.length; renderOptions(); }
                    else if (e.key === 'ArrowUp' && open) { e.preventDefault(); pt.active = (pt.active - 1 + pt.options.length) % pt.options.length; renderOptions(); }
                    else if (e.key === 'Enter') { e.preventDefault(); if (open) pick(pt.options[Math.max(pt.active, 0)]); else { clearTimeout(pt.timer); search(); } }
                    else if (e.key === 'Escape') { showDrop(false); }
                });
                pt.drop.addEventListener('mousedown', (e) => e.preventDefault()); // keep focus while picking
                pt.drop.addEventListener('click', (e) => {
                    const b = e.target.closest('[data-pt-index]');
                    if (b) pick(pt.options[Number(b.dataset.ptIndex)]);
                });
                pt.input.addEventListener('blur', () => setTimeout(() => {
                    showDrop(false);
                    if (pt.item && !pt.input.value.trim()) pt.input.value = pt.item.label;
                }, 120));
                pt.clear.addEventListener('click', () => { pt.input.value = ''; pt.clear.hidden = true; showDrop(false); pt.input.focus(); });
                if (pt.toggle) {
                    pt.toggle.addEventListener('mousedown', (e) => e.preventDefault()); // keep focus in the input
                    pt.toggle.addEventListener('click', () => {
                        if (!pt.drop.hidden) { showDrop(false); return; }
                        pt.input.focus(); // focusing opens the list (focus handler)
                        if (pt.drop.hidden) search(true); // box was already focused
                    });
                }

                return {
                    // pick an item from outside the picker (e.g. a click on the all-states bar chart)
                    select: (o) => pick(o, false),
                    current: () => pt.item,
                    // reload the trend for the current item (another input of the trend changed)
                    reload: () => load(),
                    // forget the chosen item (next refresh starts with the default again)
                    reset: () => { pt.item = null; pt.auto = true; pt.loadSeq++; pt.input.value = ''; pt.clear.hidden = true; showDrop(false); },
                    // tab data (re)loaded for a new filter: keep the user's choice, else start with `first`
                    refresh: (first) => {
                        // pick-only pickers have no trend of their own: tell the owner to reload instead
                        const again = () => { if (cfg.pickOnly) { if (cfg.onPick) cfg.onPick(pt.item); } else load(); };
                        if (pt.item && !pt.auto) { again(); return; }
                        if (!first) { if (pt.item) again(); return; }
                        if (first.id) { pick(first, true); return; }
                        json(searchUrl() + '?lite=1&' + params() + (cfg.extra ? cfg.extra() : '') + '&q=' + encodeURIComponent(first.code || first.label))
                            .then(res => {
                                const o = (res.results || []).find(x => (first.code && x.code === first.code) || x.label === first.label);
                                if (o && pt.auto) pick(o, true);
                            }).catch(() => {});
                    },
                };
            };
            const trendRupee = v => money(v).replace('Rs. ', '₹');
            const productTrend = makeTrendPicker({
                prefix: 'pTrend', browseTitle: 'Top-selling products this period · type to search all', noun: 'product', idParam: 'product_id', extra: () => pdSrc(),
                searchUrl: root.dataset.productSearchUrl,
                trendUrl: root.dataset.productSearchUrl.replace(/\/search$/, '/trend'),
                series: points => [{ label: 'Sale value', values: points.map(p => Number(p.value || 0)), color: '#7c3aed' }],
                tooltip: p => `Units: ${compact(p.qty)} · ${pdMode === 'primary' ? 'Invoices' : 'Orders'}: ${compact(p.orders)}`,
                summary: (s, day) => [
                    ['Sale value', trendRupee(s.value), 'hl'],
                    ['Units', compact(s.qty)],
                    [pdMode === 'primary' ? 'Invoices' : 'Orders', compact(s.orders)],
                    [day ? 'Avg / day' : 'Avg / month', trendRupee(s.average)],
                    [day ? 'Peak day' : 'Peak month', s.peakLabel ? s.peakLabel + ' · ' + trendRupee(s.peakValue) : 'No data'],
                ],
            });
            const segmentTrend = makeTrendPicker({
                prefix: 'segTrend', browseTitle: 'Segments & types by sale · type to filter', noun: 'segment / type', idParam: 'key',
                searchUrl: root.dataset.segSearchUrl,
                trendUrl: root.dataset.segTrendUrl,
                series: points => [{ label: 'Primary sale (net value)', values: points.map(p => Number(p.value || 0)), color: '#0891b2' }],
                tooltip: p => `Units: ${compact(p.qty)} · Invoices: ${compact(p.orders)} · Products: ${compact(p.items)}`,
                summary: (s, day) => [
                    ['Primary sale', trendRupee(s.value), 'hl'],
                    ['Share of primary', Number(s.share || 0).toFixed(1) + '%'],
                    ['Units', compact(s.qty)],
                    ['Products sold', compact(s.items)],
                    ['Distributors', compact(s.distributors)],
                    [day ? 'Peak day' : 'Peak month', s.peakLabel ? s.peakLabel + ' · ' + trendRupee(s.peakValue) : 'No data'],
                ],
            });
            const stateTrend = makeTrendPicker({
                prefix: 'stTrend', browseTitle: 'States by secondary sale · type to filter', noun: 'state', idParam: 'state_id',
                onPick: o => secondaryStateBars.highlight(o.id),
                searchUrl: root.dataset.stateSearchUrl,
                trendUrl: root.dataset.stateTrendUrl,
                series: points => [{ label: 'Secondary sale', values: points.map(p => Number(p.value || 0)), color: '#0891b2' }],
                tooltip: p => `Orders: ${compact(p.orders)} · Buying customers: ${compact(p.customers)} · Units: ${compact(p.qty)}`,
                summary: (s, day) => [
                    ['Secondary sale', trendRupee(s.value), 'hl'],
                    ['Share of secondary', Number(s.share || 0).toFixed(1) + '%'],
                    ['Orders', compact(s.orders)],
                    ['Buying customers', compact(s.customers)],
                    [day ? 'Avg / day' : 'Avg / month', trendRupee(s.average)],
                    [day ? 'Peak day' : 'Peak month', s.peakLabel ? s.peakLabel + ' · ' + trendRupee(s.peakValue) : 'No data'],
                ],
            });
            const primaryStateTrend = makeTrendPicker({
                prefix: 'pstTrend', browseTitle: 'States by primary sale · type to filter', noun: 'state', idParam: 'state',
                onPick: o => primaryStateBars.highlight(o.id),
                searchUrl: root.dataset.pstateSearchUrl,
                trendUrl: root.dataset.pstateTrendUrl,
                series: points => [{ label: 'Primary sale (net value)', values: points.map(p => Number(p.value || 0)), color: '#ea580c' }],
                tooltip: p => `Invoices: ${compact(p.orders)} · Distributors: ${compact(p.distributors)} · Units: ${compact(p.qty)}`,
                summary: (s, day) => [
                    ['Primary sale', trendRupee(s.value), 'hl'],
                    ['Share of primary', Number(s.share || 0).toFixed(1) + '%'],
                    ['Invoices', compact(s.orders)],
                    ['Distributors', compact(s.distributors)],
                    ['Units', compact(s.qty)],
                    [day ? 'Peak day' : 'Peak month', s.peakLabel ? s.peakLabel + ' · ' + trendRupee(s.peakValue) : 'No data'],
                ],
            });
            // All-states bar chart (secondary / primary): vertical bars in a horizontal scroller.
            // The state shown in the trend card below is highlighted; a bar click opens that state there.
            const shortRupee = v => { const sc = moneyScale(Math.abs(Number(v || 0))); return scaledMoney(Number((Number(v || 0) / sc.div).toFixed(2)), sc.unit); };
            const wrapLabel = (txt, n = 12) => {
                const words = String(txt || '').split(/\s+/).filter(Boolean);
                const lines = [];
                words.forEach(w => { const last = lines[lines.length - 1]; if (last && (last + ' ' + w).length <= n) lines[lines.length - 1] = last + ' ' + w; else lines.push(w); });
                return lines.length > 2 ? [lines[0], shortLabel(lines.slice(1).join(' '), n)] : lines;
            };
            const makeStateBars = (cfg) => {
                const card = document.getElementById(cfg.id + 'Card');
                const wrap = card.querySelector('.ef-stwrap');
                const scroller = card.querySelector('.ef-stscroll');
                const inner = card.querySelector('.ef-stinner');
                const statsEl = card.querySelector('[data-st-stats]');
                const legendEl = card.querySelector('[data-st-legend]');
                const emptyEl = card.querySelector(`[data-empty="${cfg.id}"]`);
                const navs = card.querySelectorAll('[data-st-nav]');
                const st = { rows: [], sort: 'value', sel: null, prevLabel: '' };
                // growth vs the previous comparable period
                const growth = r => r.prev > 0 ? (r.value - r.prev) / r.prev * 100 : null;
                const growthText = r => { const g = growth(r); return g == null ? (r.value > 0 ? 'New vs previous period' : '') : `${g >= 0 ? '▲' : '▼'} ${Math.abs(g).toFixed(1)}% vs previous`; };
                const syncNav = () => {
                    const max = scroller.scrollWidth - scroller.clientWidth;
                    const l = scroller.scrollLeft > 4, r = scroller.scrollLeft < max - 4;
                    wrap.classList.toggle('more-left', l);
                    wrap.classList.toggle('more-right', r);
                    navs.forEach(b => { b.disabled = Number(b.dataset.stNav) < 0 ? !l : !r; });
                };
                scroller.addEventListener('scroll', syncNav, { passive: true });
                navs.forEach(b => b.addEventListener('click', () => scroller.scrollBy({ left: Number(b.dataset.stNav) * scroller.clientWidth * .8, behavior: reduceMotion ? 'auto' : 'smooth' })));
                card.querySelectorAll('[data-st-sort]').forEach(b => b.addEventListener('click', () => {
                    if (st.sort === b.dataset.stSort) return;
                    card.querySelectorAll('[data-st-sort]').forEach(x => x.classList.toggle('active', x === b));
                    st.sort = b.dataset.stSort;
                    draw();
                }));
                let resizeTimer = null;
                window.addEventListener('resize', () => { clearTimeout(resizeTimer); resizeTimer = setTimeout(() => { if (st.rows.length) draw(false); }, 200); });

                const renderStats = (named, total, unmapped, prevTotal) => {
                    const allNamed = named.length;
                    named = named.filter(r => r.value > 0);
                    const byValue = named.slice().sort((a, b) => b.value - a.value);
                    const g = prevTotal > 0 ? (total - prevTotal) / prevTotal * 100 : null;
                    const top = byValue[0];
                    const top5 = byValue.slice(0, 5).reduce((t, r) => t + r.value, 0);
                    const top5Pct = total > 0 ? top5 / total * 100 : 0;
                    const vals = byValue.map(r => r.value);
                    const mid = Math.floor(vals.length / 2);
                    const median = vals.length ? (vals.length % 2 ? vals[mid] : (vals[mid - 1] + vals[mid]) / 2) : 0;
                    const tiles = [
                        ['hl', 'ti-coin-rupee', cfg.totalLabel, shortRupee(total), `${g == null ? '' : (g >= 0 ? '▲ ' : '▼ ') + Math.abs(g).toFixed(1) + '% vs prev · '}${named.length} of ${allNamed} states with sale${unmapped > 0 ? ' · ' + shortRupee(unmapped) + ' unmapped' : ''}`],
                        ['', 'ti-trophy', 'Top state', top ? top.label : 'No data', top ? `${shortRupee(top.value)} · ${(total > 0 ? top.value / total * 100 : 0).toFixed(1)}% share` : ''],
                        ['', 'ti-chart-pie', 'Top 5 states', top5Pct.toFixed(1) + '%', 'of total sale', top5Pct],
                        ['', 'ti-scale', 'Avg per selling state', shortRupee(named.length ? named.reduce((t, r) => t + r.value, 0) / named.length : 0), `Median ${shortRupee(median)}`],
                    ];
                    statsEl.innerHTML = tiles.map(([cls, icon, k, v, sub, meter], i) => `<div class="ef-ststat ${cls}" style="--i:${i}"><span><i class="ti ${icon}"></i>${esc(k)}</span><b title="${esc(v)}">${esc(v)}</b><small title="${esc(sub)}">${esc(sub)}</small>${meter != null ? `<div class="ef-stmeter"><i data-w="${Math.min(100, meter).toFixed(1)}"></i></div>` : ''}</div>`).join('');
                    requestAnimationFrame(() => statsEl.querySelectorAll('.ef-stmeter i').forEach(el => { el.style.width = el.dataset.w + '%'; }));
                };

                const draw = (resetScroll = true) => {
                    const rows = st.rows;
                    const named = rows.filter(r => r.id);
                    const unmapped = rows.filter(r => !r.id).reduce((t, r) => t + r.value, 0);
                    const total = rows.reduce((t, r) => t + r.value, 0);
                    const prevTotal = rows.reduce((t, r) => t + r.prev, 0);
                    const ranked = named.filter(r => r.value > 0).sort((a, b) => b.value - a.value);
                    const rankOf = new Map(ranked.map((r, i) => [String(r.id), i + 1]));
                    const list = st.sort === 'name'
                        ? named.slice().sort((a, b) => a.label.localeCompare(b.label)).concat(rows.filter(r => !r.id))
                        : rows.slice().sort((a, b) => (!a.id) - (!b.id) || b.value - a.value || b.prev - a.prev || a.label.localeCompare(b.label));

                    const has = list.length > 0;
                    setVisible(emptyEl, !has);
                    wrap.style.display = has ? '' : 'none';
                    legendEl.style.display = has ? '' : 'none';
                    if (!has) { statsEl.innerHTML = ''; destroy(cfg.id); syncNav(); return; }
                    renderStats(named, total, unmapped, prevTotal);
                    legendEl.innerHTML = `<span class="ef-legitem"><span class="ef-legsq" style="background:linear-gradient(${cfg.tone[0]},${cfg.tone[1]});"></span>Current period</span>`
                        + `<span class="ef-legitem"><span class="ef-legsq" style="background:transparent;border-top:2px dashed ${cfg.tone[2]};border-radius:0;height:0;width:16px;"></span>Previous period${st.prevLabel ? ' (' + esc(st.prevLabel) + ')' : ''}</span>`;

                    const slot = 84;
                    inner.style.width = Math.max(scroller.clientWidth || 0, list.length * slot + 16) + 'px';
                    if (resetScroll) scroller.scrollLeft = 0;

                    const sc = moneyScale(Math.max(...list.map(r => Math.max(r.value, r.prev)), 0));
                    const scaled = v => Number((Number(v || 0) / sc.div).toFixed(2));
                    const share = r => total > 0 ? r.value / total * 100 : 0;
                    const strong = grad(cfg.tone[1], cfg.tone[2]);
                    const soft = grad(cfg.tone[0], cfg.tone[1]);
                    const isSel = r => st.sel != null ? String(r.id) === String(st.sel) : rankOf.get(String(r.id)) === 1;

                    bar(cfg.id, list.map(r => wrapLabel(r.label, 12)), [{
                        label: 'Sale', data: list.map(r => scaled(r.value)),
                        backgroundColor: ctx => { const r = list[ctx.dataIndex]; if (!r) return cfg.tone[1]; if (!r.id || !r.value) return 'rgba(120,160,255,.16)'; return isSel(r) ? strong(ctx) : soft(ctx); },
                        minBarLength: 3,
                        hoverBackgroundColor: ctx => { const r = list[ctx.dataIndex]; return r && r.id ? cfg.tone[2] : 'rgba(125,143,191,.45)'; },
                        borderRadius: { topLeft: 8, topRight: 8 }, borderSkipped: 'bottom', maxBarThickness: 42, categoryPercentage: .74, barPercentage: .92, order: 1,
                    }, {
                        type: 'line', label: 'Previous period', data: list.map(r => scaled(r.prev)),
                        borderColor: cfg.tone[2], backgroundColor: cfg.tone[2], borderWidth: 2, borderDash: [5, 4], tension: .35,
                        pointRadius: list.length > 30 ? 2 : 3.5, pointHoverRadius: 6, pointBackgroundColor: '#081a40', pointBorderColor: cfg.tone[2], pointBorderWidth: 2, order: 0,
                    }], {
                        options: {
                            layout: { padding: { top: 26, left: 4, right: 4 } },
                            interaction: { mode: 'index', intersect: false },
                            animation: reduceMotion ? false : { duration: 800, easing: 'easeOutQuart', delay: c => (c.type === 'data' && c.mode === 'default') ? Math.min(c.dataIndex * 35, 700) : 0 },
                            onHover: (e, els) => { e.native.target.style.cursor = els.length && list[els[0].index]?.id ? 'pointer' : 'default'; },
                            onClick: (e, els) => {
                                const r = list[els[0]?.index];
                                if (!r || !r.id) return;
                                if (!cfg.picker) { st.sel = r.id; charts[cfg.id]?.update('none'); return; }
                                cfg.picker.select({ id: r.id, label: r.label, code: 'State' });
                                document.getElementById(cfg.trendCard)?.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
                            },
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    padding: 12, displayColors: false,
                                    itemSort: (a, b) => a.datasetIndex - b.datasetIndex,
                                    callbacks: {
                                        title: items => list[items[0]?.dataIndex]?.label || '',
                                        label: c => {
                                            const r = list[c.dataIndex];
                                            if (!r) return '';
                                            return c.datasetIndex === 0
                                                ? (r.value > 0 ? `Sale: ${shortRupee(r.value)} · ${share(r).toFixed(1)}% of total` : 'Sale: ₹0')
                                                : `Previous period: ${shortRupee(r.prev)}`;
                                        },
                                        afterBody: items => {
                                            const r = list[items[0]?.dataIndex];
                                            if (!r) return '';
                                            const rank = rankOf.get(String(r.id));
                                            return [growthText(r), r.id ? (rank ? `Rank: #${rank} of ${ranked.length}` : 'No sale this period') : 'State not mapped on these records', cfg.info(r)].filter(Boolean);
                                        },
                                        footer: items => list[items[0]?.dataIndex]?.id && cfg.picker ? 'Click to view this state\'s trend' : '',
                                    },
                                },
                            },
                            scales: {
                                x: { ticks: { font: { size: 10, family: 'Inter, sans-serif', weight: '600' }, color: '#a9bce6', autoSkip: false, maxRotation: 0 }, grid: { display: false }, border: { display: false } },
                                y: { display: false, beginAtZero: true, grace: '6%' },
                            },
                        },
                        plugins: [endLabels(i => list[i] && list[i].value > 0 ? shortRupee(list[i].value) : '')],
                    });
                    requestAnimationFrame(syncNav);
                };

                return {
                    render: (rows, prevLabel, resetSel = false) => {
                        st.prevLabel = prevLabel || '';
                        if (resetSel) st.sel = null;
                        st.rows = (rows || []).map(r => Object.assign({}, r, { value: Number(r.value || 0), prev: Number(r.prev || 0) })).filter(r => r.id || r.value > 0 || r.prev > 0); // every state, Unmapped only with a sale
                        draw();
                    },
                    // the trend card picked a state: highlight its bar
                    highlight: (id) => {
                        st.sel = id;
                        const ch = charts[cfg.id];
                        if (ch) ch.update('none');
                    },
                };
            };
            const secondaryStateBars = makeStateBars({
                id: 'sStates', picker: stateTrend, trendCard: 'stTrendCard', totalLabel: 'Secondary sale',
                tone: ['rgba(34,211,238,.20)', '#22b8d4', '#67e8f9'],
                info: r => `Orders: ${compact(r.orders)} · Buying customers: ${compact(r.customers)}`,
            });
            const primaryStateBars = makeStateBars({
                id: 'prStates', picker: primaryStateTrend, trendCard: 'pstTrendCard', totalLabel: 'Primary sale',
                tone: ['rgba(249,115,22,.18)', '#fb923c', '#fdba74'],
                info: r => `Invoices: ${compact(r.orders)} · Distributors: ${compact(r.distributors)}`,
            });
            // Product tab: one product's sale in every state (current vs previous period), secondary or primary by tab
            const productStateBars = makeStateBars({
                id: 'pStates', totalLabel: 'Product sale',
                tone: ['rgba(139,92,246,.22)', '#a78bfa', '#c4b5fd'],
                info: r => pdMode === 'primary'
                    ? `Units: ${compact(r.qty)} · Invoices: ${compact(r.orders)} · Distributors: ${compact(r.buyers)}`
                    : `Units: ${compact(r.qty)} · Orders: ${compact(r.orders)} · Buying customers: ${compact(r.buyers)}`,
            });
            const pStatesSeq = { n: 0 };
            const loadProductStates = async () => {
                const item = productStatePick.current();
                if (!item) return;
                const seq = ++pStatesSeq.n;
                const sub = document.getElementById('pStatesSub');
                sub.textContent = 'Loading…';
                try {
                    const d = await fetchJson(root.dataset.productStatesUrl, params() + pdSrc() + '&product_id=' + encodeURIComponent(item.id));
                    if (seq !== pStatesSeq.n) return;
                    const prod = d.product || item;
                    document.getElementById('pStatesTitle').textContent = (prod.label || item.label) + ' – sale by state';
                    sub.textContent = `${d.mode === 'primary' ? 'Primary sale (net value)' : 'Secondary sale'} · ${d.periodLabel || ''}${prod.code ? ' · ' + prod.code : ''}`;
                    document.querySelector('[data-empty="pStates"]').textContent = `No sale of this product in any state for ${d.periodLabel || 'this period'}`;
                    productStateBars.render(d.states || [], d.prevLabel, true);
                } catch (e) {
                    if (seq === pStatesSeq.n) sub.textContent = 'Could not load the state-wise sale, please try again.';
                }
            };
            const productStatePick = makeTrendPicker({
                prefix: 'pStatesPick', browseTitle: 'Top-selling products this period · type to search all', noun: 'product', pickOnly: true, extra: () => pdSrc(),
                searchUrl: root.dataset.productSearchUrl,
                onPick: () => loadProductStates(),
            });
            const distributorTrend = makeTrendPicker({
                prefix: 'dTrend', browseTitle: 'Top distributors this period · type to search all', noun: 'distributor', idParam: 'dealer_code',
                searchUrl: root.dataset.distSearchUrl,
                trendUrl: root.dataset.distTrendUrl,
                series: points => [{ label: 'Primary sale (net value)', values: points.map(p => Number(p.value || 0)), color: '#16a34a' }],
                tooltip: p => `Units: ${compact(p.qty)} · Invoices: ${compact(p.orders)} · Products: ${compact(p.items)}`,
                summary: (s, day) => [
                    ['Primary sale', trendRupee(s.value), 'hl'],
                    ['Invoices', compact(s.orders)],
                    ['Units', compact(s.qty)],
                    ['Products bought', compact(s.items)],
                    [day ? 'Peak day' : 'Peak month', s.peakLabel ? s.peakLabel + ' · ' + trendRupee(s.peakValue) : 'No data'],
                    ['Last invoice', s.lastInvoice || 'No data'],
                ],
            });
            const employeeTrend = makeTrendPicker({
                prefix: 'eTrend', browseTitle: 'All employees · type to filter', noun: 'employee', idParam: 'user_id',
                searchUrl: root.dataset.empSearchUrl,
                trendUrl: root.dataset.empTrendUrl,
                series: points => [
                    { label: 'Total sale', values: points.map(p => Number(p.value || 0)), color: '#2563eb' },
                    { label: 'Secondary', values: points.map(p => Number(p.secondary || 0)), color: '#16a34a', dash: [5, 4] },
                    { label: 'Primary', values: points.map(p => Number(p.primary || 0)), color: '#ea580c', dash: [5, 4] },
                ],
                tooltip: p => `Orders: ${compact(p.orders)} · Primary invoices: ${compact(p.invoices)}`,
                summary: (s, day) => [
                    ['Total sale', trendRupee(s.value), 'hl'],
                    ['Secondary', trendRupee(s.secondary)],
                    ['Primary', trendRupee(s.primary)],
                    ['Orders', compact(s.orders)],
                    [day ? 'Avg / day' : 'Avg / month', trendRupee(s.average)],
                    [day ? 'Peak day' : 'Peak month', s.peakLabel ? s.peakLabel + ' · ' + trendRupee(s.peakValue) : 'No data'],
                ],
            });
            const ptOnProductData = (data) => productTrend.refresh(((data.charts || {}).topProducts || [])[0]);
            // Segment card: secondary = category; primary = "Segment wise" (product group) / "Type wise" (item group)
            let pdSeg = { segment: [], type: [], sales: 0, qty: 0, primary: false };
            let pdSegKind = 'segment';
            const renderSegCard = () => {
                const q = key => document.querySelector(`[data-pd-kpi="${key}"]`);
                const isType = pdSeg.primary && pdSegKind === 'type';
                const seg = isType ? pdSeg.type : pdSeg.segment;
                const segTotal = seg.reduce((sum, row) => sum + Number(row.value || 0), 0);
                const sales = pdSeg.sales;
                const qty = pdSeg.qty;
                const noun = isType ? 'type' : 'segment';
                document.getElementById('pSegKinds').style.display = pdSeg.primary ? '' : 'none';
                document.getElementById('pSegBadge').style.display = pdSeg.primary ? 'none' : '';
                document.getElementById('pSegTitle').textContent = isType ? 'Type-wise sales' : 'Segment-wise sales';
                document.getElementById('pSegSub').textContent = !pdSeg.primary
                    ? 'Category share of order value, units & SKUs'
                    : (isType ? 'Item group' : 'Product group') + ' · share of primary value, units & SKUs';
                document.querySelector('[data-empty="pSegment"]').textContent = `No ${noun} sales found`;
                const legend = document.getElementById('pSegmentLegend');
                const wrap = document.getElementById('pSegmentWrap');
                if (!hasValues(seg)) {
                    setVisible(document.querySelector('[data-empty="pSegment"]'), true);
                    wrap.style.display = 'none';
                    destroy('pSegment');
                    legend.innerHTML = '';
                    document.getElementById('pSegInsights').innerHTML = '';
                } else {
                    setVisible(document.querySelector('[data-empty="pSegment"]'), false);
                    wrap.style.display = 'flex';
                    q('segTotal').textContent = money(segTotal).replace('Rs. ', '₹');
                    const segMax = Math.max(...seg.map(r => Number(r.value || 0)), 1);
                    const rupee = v => money(v).replace('Rs. ', '₹');
                    legend.innerHTML = seg.map((row, i) => {
                        const c = colors[i % colors.length];
                        const v = Number(row.value || 0);
                        const share = segTotal ? (v / segTotal * 100).toFixed(1) : '0';
                        const unassigned = row.label === 'Unassigned';
                        const meta = [`<span><b>${share}%</b> share</span>`];
                        if (row.qty !== undefined) meta.push(`<span><b>${compact(row.qty)}</b> units</span>`);
                        if (row.skus !== undefined) meta.push(`<span><b>${compact(row.skus)}</b> SKU${Number(row.skus) === 1 ? '' : 's'}</span>`);
                        if (unassigned) meta.push(`<span class="warn" title="${pdSeg.primary ? 'Primary sale lines without ' + (isType ? 'an item group' : 'a product group') : 'Products sold without a category / group mapped'}"><i class="ti ti-alert-triangle"></i> ${pdSeg.primary ? 'blank in primary sales' : 'no category mapped'}</span>`);
                        return `<div class="ef-segrow" data-seg="${i}" style="--i:${Math.min(i, 12)};">
                            <div class="ef-segtop"><span class="ef-segname"><span class="ef-legsq" style="background:${c};"></span><span title="${esc(row.label)}">${esc(row.label)}</span></span><span class="ef-segval">${esc(rupee(v))}</span></div>
                            <div class="ef-segbar"><div style="width:${Math.max(v / segMax * 100, 1).toFixed(1)}%;background:${c};"></div></div>
                            <div class="ef-segmeta">${meta.join('')}</div>
                        </div>`;
                    }).join('');
                    const top = seg[0];
                    const unassignedRow = seg.find(r => r.label === 'Unassigned');
                    const tiles = [
                        `<div class="ef-seginsight"><span>Top ${noun}</span><b title="${esc(top.label)}">${esc(top.label)}</b><small>${segTotal ? (Number(top.value) / segTotal * 100).toFixed(1) : 0}% of sales</small></div>`,
                        `<div class="ef-seginsight"><span>Avg per unit</span><b>${qty ? esc(rupee(sales / qty)) : 'No data'}</b><small>${compact(qty)} units sold</small></div>`,
                        unassignedRow
                            ? `<div class="ef-seginsight warn" title="Map a category / group to these products to see their real segment"><span>Unassigned</span><b>${esc(rupee(unassignedRow.value))}</b><small>${unassignedRow.skus !== undefined ? compact(unassignedRow.skus) + ' SKUs without category' : 'without category'}</small></div>`
                            : `<div class="ef-seginsight"><span>${isType ? 'Types' : 'Segments'}</span><b>${compact(seg.length)}</b><small>with sales this period</small></div>`
                    ];
                    document.getElementById('pSegInsights').innerHTML = tiles.join('');
                    const highlight = (idx) => legend.querySelectorAll('.ef-segrow').forEach(el => el.classList.toggle('hl', Number(el.dataset.seg) === idx));
                    doughnut('pSegment', seg, highlight);
                    legend.querySelectorAll('.ef-segrow').forEach(el => {
                        el.addEventListener('mouseenter', () => {
                            const chart = charts.pSegment; if (!chart) return;
                            const idx = Number(el.dataset.seg);
                            chart.setActiveElements([{ datasetIndex: 0, index: idx }]);
                            chart.tooltip.setActiveElements([{ datasetIndex: 0, index: idx }], { x: chart.width / 2, y: chart.height / 2 });
                            chart.update();
                        });
                        el.addEventListener('mouseleave', () => {
                            const chart = charts.pSegment; if (!chart) return;
                            chart.setActiveElements([]); chart.tooltip.setActiveElements([], { x: 0, y: 0 }); chart.update();
                        });
                    });
                }

            };
            document.querySelectorAll('[data-seg-kind]').forEach(btn => btn.addEventListener('click', () => {
                document.querySelectorAll('[data-seg-kind]').forEach(b => b.classList.toggle('active', b === btn));
                pdSegKind = btn.dataset.segKind;
                renderSegCard();
            }));
            let pdMode = 'secondary';
            const pdSrc = () => '&source=' + pdMode;
            const renderProduct = (data) => {
                updateBadges(data.periodLabel);
                const newMode = data.mode === 'primary' ? 'primary' : 'secondary';
                const modeChanged = newMode !== pdMode;
                pdMode = newMode;
                const isPrimary = pdMode === 'primary';
                document.querySelector('[data-pd-src]').textContent = isPrimary ? 'primary sales (invoice net amount)' : 'secondary orders';
                document.querySelector('[data-pd-src-sales]').textContent = isPrimary ? 'Primary net value across all SKUs' : 'Order value across all SKUs';
                document.querySelector('[data-pd-src-qty]').textContent = isPrimary ? 'Total billed quantity (Nos)' : 'Total ordered quantity (Nos)';
                // segment / type trend exists only on the Primary Product tab; default = top segment
                document.getElementById('segTrendCard').style.display = isPrimary ? '' : 'none';
                // product x state bars: product ids differ per source, so a mode switch starts afresh with the top product
                if (modeChanged) productStatePick.reset();
                productStatePick.refresh(((data.charts || {}).topProducts || [])[0] || null);
                if (isPrimary) {
                    const topSeg = (data.charts.segmentWiseSales || []).find(r => r.label !== 'Unassigned' && Number(r.value) > 0);
                    segmentTrend.refresh(topSeg ? { id: 'segment:' + topSeg.label, label: topSeg.label, code: 'Segment' } : null);
                }
                if (modeChanged) {
                    // results of the other source would be misleading: start the search / trend afresh
                    pSearch.value = '';
                    pSearchRows = [];
                    pBrowse.active = false;
                    showSearch(false);
                    productTrend.reset();
                }
                const k = data.kpis || {};
                const q = key => document.querySelector(`[data-pd-kpi="${key}"]`);
                const sales = Number(k.productSales || 0);
                const qty = Number(k.totalQuantity || 0);
                const sold = Number(k.productsSold || 0);
                const catalog = Number(k.catalogProducts || 0);
                const coverage = catalog ? sold / catalog * 100 : 0;
                const seg = data.charts.segmentWiseSales || [];
                const segTotal = seg.reduce((sum, row) => sum + Number(row.value || 0), 0);

                countUp(q('sales'), sales, money);
                countUp(q('qty'), qty, compact);
                countUp(q('sold'), sold, compact);
                countUp(document.querySelector('[data-pd-hero="sales"]'), sales, money);
                countUp(document.querySelector('[data-pd-hero="qty"]'), qty, compact);
                countUp(document.querySelector('[data-pd-hero="sold"]'), sold, compact);
                q('avgPrice').textContent = qty ? 'Avg ' + money(sales / qty) + ' per unit' : 'No units in period';
                q('avgQty').textContent = sold ? compact(qty / sold) + ' units per SKU' : 'No SKUs in period';
                q('catalogSub').textContent = 'of ' + compact(catalog) + ' active SKUs';
                q('coverage').textContent = coverage.toFixed(1) + '% of catalogue moving';
                setRing(q('ring'), coverage);
                q('topSegment').textContent = k.topSegment || 'No data';
                q('topSegment').title = k.topSegment || '';
                q('topSegmentSub').textContent = seg.length && segTotal ? (Number(seg[0].value) / segTotal * 100).toFixed(1) + '% share · ' + money(seg[0].value) : 'No segment sales';
                q('segments').textContent = compact(k.segments ?? seg.length) + ' segments with sales';

                const segIndex = {};
                seg.forEach((r, i) => { segIndex[r.label] = i; });
                const segColor = (name) => segIndex[name] !== undefined ? colors[segIndex[name] % colors.length] : '#7d8fbf';
                pdTop = { data, segColor };
                renderTopProducts();
                if (pSearch.value.trim().length >= 2) runProductSearch();
                ptOnProductData(data);
                renderNpd(data, sales, qty);
                renderProductList(data.charts.slowMovingProducts || [], 'pSlow', segColor, true);

                pdSeg = { segment: seg, type: data.charts.typeWiseSales || [], sales, qty, primary: data.mode === 'primary' };
                renderSegCard();

                renderSkuChart(data.charts.topSkuTrend || [], sales);
            };
            // Top 10 SKUs: ranked bars for a 1-2 month period, monthly trend lines for longer periods
            const renderSkuChart = (sku, totalSales) => {
                const skuLegend = document.getElementById('pSkuLegend');
                const foot = document.getElementById('pSkuFoot');
                const title = document.getElementById('pSkuTitle');
                const sub = document.getElementById('pSkuSub');
                const icon = document.getElementById('pSkuIcon');
                const totalOf = s => s.value !== undefined ? Number(s.value || 0) : (s.data || []).reduce((a, r) => a + Number(r.value || 0), 0);
                const rows = sku.map(s => ({ label: s.label, code: s.code || '', qty: s.qty, value: totalOf(s), data: s.data || [] }));
                const months = (sku[0]?.data || []).map(r => r.label);
                const trendMode = months.length >= 3;
                skuLegend.innerHTML = '';
                foot.innerHTML = '';
                title.textContent = trendMode ? 'Top 10 SKU trend' : 'Top 10 SKUs';
                sub.textContent = trendMode ? 'Monthly order value · click a SKU to show / hide' : 'Best selling SKUs by order value';
                icon.className = 'ti ' + (trendMode ? 'ti-chart-line' : 'ti-chart-bar');
                if (empty('pSku', rows)) { foot.style.display = 'none'; return; }
                foot.style.display = 'flex';

                const sc = moneyScale(Math.max(...rows.map(r => r.value), 0));
                const scaled = v => Number((Number(v || 0) / sc.div).toFixed(2));
                const top10 = rows.reduce((a, r) => a + r.value, 0);
                const shareOf = v => totalSales ? (v / totalSales * 100) : 0;
                foot.innerHTML = `<span>Top 10 = <b>${esc(scaledMoney(scaled(top10), sc.unit))}</b></span><span><b>${shareOf(top10).toFixed(1)}%</b> of product sales</span>`;
                const details = r => {
                    const out = [];
                    if (r.code) out.push('Code: ' + r.code);
                    if (r.qty !== undefined) out.push('Quantity: ' + compact(r.qty) + ' units');
                    out.push('Share of product sales: ' + shareOf(r.value).toFixed(1) + '%');
                    return out;
                };

                if (!trendMode) {
                    const cfg = withPad(scaledChartOptions(sc.unit, 'y', { font: { size: 10, weight: '600', family: 'Inter, sans-serif' }, color: '#a9bce6' }), { right: 92 });
                    cfg.options.plugins.tooltip.callbacks = {
                        title: items => rows[items[0]?.dataIndex]?.label || '',
                        label: ctx => ` Value: ${money(rows[ctx.dataIndex]?.value)}`,
                        afterBody: items => details(rows[items[0]?.dataIndex] || {})
                    };
                    bar('pSku', rows.map((r, i) => (i + 1) + '. ' + shortLabel(r.label, 22)), [{
                        label: months.join(' - ') || 'Sales',
                        data: rows.map(r => scaled(r.value)),
                        backgroundColor: grad('#a5b4fc', '#a5b4fc', true), hoverBackgroundColor: '#a5b4fc',
                        borderRadius: 6, borderSkipped: false, maxBarThickness: 18, categoryPercentage: .8, barPercentage: .9
                    }], Object.assign(cfg, { plugins: [endLabels(i => rows[i] ? scaledMoney(scaled(rows[i].value), sc.unit) + ' · ' + shareOf(rows[i].value).toFixed(1) + '%' : '')] }));
                    return;
                }

                skuLegend.innerHTML = rows.map((r, i) => `<span class="ef-legitem" data-sku="${i}" title="${esc(r.label)} · ${esc(scaledMoney(scaled(r.value), sc.unit))}"><span class="ef-legsq" style="background:${colors[i % colors.length]};"></span><span style="max-width:130px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${i + 1}. ${esc(r.label)}</span></span>`).join('');
                const cfg = scaledChartOptions(sc.unit, 'x');
                cfg.options.interaction = { mode: 'nearest', axis: 'x', intersect: false };
                cfg.options.plugins.tooltip.callbacks = {
                    title: items => items[0]?.label || '',
                    label: ctx => ` ${shortLabel(ctx.dataset.label, 30)}: ${scaledMoney(ctx.parsed.y, sc.unit)}`
                };
                cfg.options.plugins.tooltip.itemSort = (a, b) => b.parsed.y - a.parsed.y;
                line('pSku', months, rows.map((r, i) => ({
                    label: r.label, data: r.data.map(m => scaled(m.value)), borderColor: colors[i % colors.length],
                    backgroundColor: colors[i % colors.length], tension: .35, borderWidth: 2,
                    pointRadius: 2.5, pointHoverRadius: 6, pointBorderWidth: 0, pointHoverBorderWidth: 2, pointHoverBorderColor: '#081a40'
                })), cfg);
                skuLegend.querySelectorAll('[data-sku]').forEach(el => {
                    const idx = Number(el.dataset.sku);
                    el.addEventListener('click', () => {
                        const chart = charts.pSku; if (!chart) return;
                        const visible = chart.isDatasetVisible(idx);
                        chart.setDatasetVisibility(idx, !visible);
                        el.classList.toggle('off', visible);
                        chart.update();
                    });
                    // hovering a SKU chip fades the other lines
                    el.addEventListener('mouseenter', () => {
                        const chart = charts.pSku; if (!chart) return;
                        chart.data.datasets.forEach((ds, k) => { ds.borderColor = k === idx ? colors[k % colors.length] : colors[k % colors.length] + '33'; ds.borderWidth = k === idx ? 3 : 1.5; });
                        chart.update('none');
                    });
                    el.addEventListener('mouseleave', () => {
                        const chart = charts.pSku; if (!chart) return;
                        chart.data.datasets.forEach((ds, k) => { ds.borderColor = colors[k % colors.length]; ds.borderWidth = 2; });
                        chart.update('none');
                    });
                });
            };
            const renderPrimary = (data) => {
                // distributor trend (Primary Sales tab): keep the chosen one, else the top distributor
                distributorTrend.refresh(data.topDistributor || null);
                // state trend follows the primary filters; starts with the top-selling state unless the user picked one
                primaryStateTrend.refresh(data.topState || null);
                primaryStateBars.render((data.charts || {}).stateWiseSales, (data.charts || {}).stateWisePrevLabel);
                updateBadges(data.periodLabel);
                const k = data.kpis || {};
                const ach = Number(k.primarySalesAchievement || 0);
                const target = Number(k.primarySalesTarget || 0);
                const pct = Number(k.overallAchievementPercent || 0);
                const invoices = Number(k.totalInvoices || 0);
                const qty = Number(k.totalQuantity || 0);
                const q = key => document.querySelector(`[data-pr-kpi="${key}"]`);
                countUp(q('achievement'), ach, money);
                countUp(q('target'), target, money);
                countUp(q('percent'), pct, v => Number(v).toFixed(1).replace(/\.0$/, '') + '%', 1200);
                countUp(q('invoices'), invoices, compact);
                countUp(q('qty'), qty, compact);
                q('targetSub').textContent = 'vs ' + money(target) + ' target';
                q('avgInvoice').textContent = invoices ? 'Avg ' + money(ach / invoices) + ' per invoice' : 'No invoices in period';
                q('avgQty').textContent = invoices ? compact(qty / invoices) + ' units per invoice' : 'No invoices in period';
                renderAchievement('data-pr-kpi', ach, target, pct);

                const topInfo = renderTopCustomers(data.charts.topDealers || [], 'prTop');
                countUp(document.querySelector('[data-pr-hero="sales"]'), ach, money);
                countUp(document.querySelector('[data-pr-hero="invoices"]'), invoices, compact);
                countUp(document.querySelector('[data-pr-hero="states"]'), topInfo.states, compact);

                // growth / degrowth vs same period last year (pill next to the big number)
                const ly = Number(k.lastYearSales || 0);
                const g = k.growthPercent === null || k.growthPercent === undefined ? null : Number(k.growthPercent);
                const gEl = document.querySelector('[data-pr-hero="growth"]');
                gEl.classList.remove('up', 'down');
                gEl.hidden = !k.lastYearLabel || (g === null && ach <= 0);
                if (!gEl.hidden) {
                    if (g === null) {
                        gEl.innerHTML = '<i class="ti ti-sparkles"></i><b class="gp">New</b><span class="ly">no sale last year</span>';
                    } else {
                        const dir = g > 0 ? 'up' : g < 0 ? 'down' : '';
                        if (dir) gEl.classList.add(dir);
                        const icon = g > 0 ? 'ti-trending-up' : g < 0 ? 'ti-trending-down' : 'ti-minus';
                        gEl.innerHTML = `<i class="ti ${icon}"></i><b class="gp">${g > 0 ? '+' : ''}${g.toFixed(1)}%</b> vs last year <span class="ly">· ${esc(money(ly))}</span>`;
                    }
                    gEl.title = `Same period last year (${k.lastYearLabel}): ${money(ly)}` + (k.lastYearInvoices ? `, ${k.lastYearInvoices} invoices` : '') + `\nNow: ${money(ach)}`;
                }

                const targetRows = data.charts.salesVsTarget || [];
                // totals shown under the chart: sum of the same month-wise rows the chart plots
                const tsumTarget = targetRows.reduce((sum, r) => sum + Number(r.target || 0), 0);
                const tsumAch = targetRows.reduce((sum, r) => sum + Number(r.achievement || 0), 0);
                const tsumPct = tsumTarget > 0 ? tsumAch / tsumTarget * 100 : 0;
                const ts = key => document.querySelector(`[data-pr-tsum="${key}"]`);
                document.getElementById('prTargetSum').style.display = hasValues(targetRows, ['achievement', 'target']) ? 'block' : 'none';
                countUp(ts('target'), tsumTarget, money);
                countUp(ts('achievement'), tsumAch, money);
                ts('percent').textContent = tsumTarget > 0 ? tsumPct.toFixed(1).replace(/\.0$/, '') + '%' : '0%';
                ts('fill').style.width = Math.min(tsumPct, 100) + '%';
                ts('note').textContent = tsumTarget <= 0 ? 'No target set for this period'
                    : tsumAch >= tsumTarget ? money(tsumAch - tsumTarget) + ' above target'
                    : money(tsumTarget - tsumAch) + ' to reach target';
                if (!empty('prTarget', targetRows, ['achievement', 'target'])) bar('prTarget', targetRows.map(r => r.label), [
                    { label: 'Achievement', data: targetRows.map(r => lakh(r.achievement)), backgroundColor: grad('#4ade80', '#4ade80'), borderRadius: 6, borderSkipped: false, maxBarThickness: 26, categoryPercentage: .6, barPercentage: .85 },
                    { label: 'Target', data: targetRows.map(r => lakh(r.target)), backgroundColor: 'rgba(120,160,255,.16)', hoverBackgroundColor: 'rgba(125,143,191,.45)', borderRadius: 6, borderSkipped: false, maxBarThickness: 26, categoryPercentage: .6, barPercentage: .85 }
                ], Object.assign(withPad(scaledChartOptions('L', 'x'), { top: 16 }), {
                    plugins: [endLabels(i => {
                        const r = targetRows[i];
                        return r && Number(r.target) > 0 ? Math.round(r.achievement / r.target * 100) + '%' : '';
                    })]
                }));

                const trend = data.charts.salesTrend || [];
                // totals shown above the trend chart
                const trTotal = trend.reduce((sum, r) => sum + Number(r.value || 0), 0);
                const trBest = trend.reduce((best, r) => (!best || Number(r.value || 0) > Number(best.value || 0)) ? r : best, null);
                const tr = key => document.querySelector(`[data-pr-trsum="${key}"]`);
                document.getElementById('prTrendSum').style.display = hasValues(trend) ? 'block' : 'none';
                countUp(tr('total'), trTotal, money);
                countUp(tr('avg'), trend.length ? trTotal / trend.length : 0, money);
                countUp(tr('best'), trBest ? trBest.value : 0, money);
                tr('months').textContent = trend.length + (trend.length === 1 ? ' month' : ' months');
                tr('bestLabel').textContent = trBest ? trBest.label : '';
                if (!empty('prTrend', trend)) {
                    if (trend.length < 3) {
                        bar('prTrend', trend.map(r => r.label), [{ label: 'Sales', data: trend.map(r => crore(r.value)), backgroundColor: grad('#6ee7b7', '#059669'), borderRadius: 8, borderSkipped: false, maxBarThickness: 46 }], scaledChartOptions('Cr', 'x'));
                    } else {
                        line('prTrend', trend.map(r => r.label), [{
                            label: 'Sales', data: trend.map(r => crore(r.value)), borderColor: '#059669',
                            backgroundColor: (ctx) => {
                                const a = ctx.chart.chartArea; if (!a) return 'rgba(5,150,105,.1)';
                                const g = ctx.chart.ctx.createLinearGradient(0, a.top, 0, a.bottom);
                                g.addColorStop(0, 'rgba(5,150,105,.28)'); g.addColorStop(1, 'rgba(5,150,105,0)'); return g;
                            },
                            fill: true, tension: .4, pointRadius: 3, pointHoverRadius: 6, pointBackgroundColor: '#081a40', pointBorderColor: '#059669', pointBorderWidth: 2, borderWidth: 2.5
                        }], scaledChartOptions('Cr', 'x'));
                    }
                }

                renderYoy('prYoy', data.charts.yoyGrowth || []);

                const region = (data.charts.regionWiseSales || []).slice().sort((a, b) => Number(b.achievement || 0) - Number(a.achievement || 0));
                if (!empty('prRegion', region, ['achievement', 'target'])) bar('prRegion', region.map(r => r.label), [
                    { label: 'Achievement', data: region.map(r => lakh(r.achievement)), backgroundColor: grad('#93c5fd', '#2563eb', true), borderRadius: 6, borderSkipped: false, maxBarThickness: 14, categoryPercentage: .75, barPercentage: .9 },
                    { label: 'Target', data: region.map(r => lakh(r.target)), backgroundColor: 'rgba(120,160,255,.16)', hoverBackgroundColor: 'rgba(125,143,191,.45)', borderRadius: 6, borderSkipped: false, maxBarThickness: 14, categoryPercentage: .75, barPercentage: .9 }
                ], Object.assign(withPad(scaledChartOptions('L', 'y', { font: { size: 10, weight: '600', family: 'Inter, sans-serif' }, color: '#a9bce6' }), { right: 44 }), {
                    plugins: [endLabels(i => {
                        const r = region[i];
                        if (!r) return '';
                        return Number(r.target) > 0 ? Math.round(r.achievement / r.target * 100) + '%' : (Number(r.achievement) > 0 ? scaledMoney(lakh(r.achievement), 'L') : '');
                    })]
                }));
            };
            // Achievement bands used across the Employees tab
            const empBands = [
                { key: 'g', label: '90%+ (on target)', min: 90, color: '#16a34a', light: '#86efac' },
                { key: 'b', label: '75 - 89%', min: 75, color: '#3b82f6', light: '#93c5fd' },
                { key: 'a', label: '60 - 74%', min: 60, color: '#d97706', light: '#fcd34d' },
                { key: 'r', label: 'Below 60%', min: -Infinity, color: '#dc2626', light: '#fca5a5' }
            ];
            const empBand = (row) => empBands.find(b => Number(row.achievementPercent || 0) >= b.min);
            const pctLabel = v => Number(v || 0).toFixed(1).replace(/\.0$/, '') + '%';
            let empRows = [];
            let empSort = 'pct';
            // Secondary / Primary tab of the employee target chart
            let empSrc = 'secondary';
            let empPrimaryRows = [];
            const empSrcText = {
                secondary: { sub: 'Secondary sales (orders) vs secondary target · bar colour = achievement band', empty: 'No employee achievement or target found for this period' },
                primary: { sub: 'Primary sales (invoices) vs primary target · only employees with a primary target', empty: 'No employee has a primary target for this period' }
            };
            const renderEmpChart = () => {
                document.querySelector('[data-emp-src-sub]').textContent = empSrcText[empSrc].sub;
                document.querySelector('[data-emp-empty]').textContent = empSrcText[empSrc].empty;
                const rows = (empSrc === 'primary' ? empPrimaryRows : empRows).slice();
                if (empSort === 'pct') rows.sort((a, b) => Number(b.achievementPercent || 0) - Number(a.achievementPercent || 0) || Number(b.achievement || 0) - Number(a.achievement || 0));
                else if (empSort === 'value') rows.sort((a, b) => Number(b.achievement || 0) - Number(a.achievement || 0));
                else rows.sort((a, b) => String(a.label).localeCompare(String(b.label), undefined, { numeric: true, sensitivity: 'base' }));
                if (empty('empTarget', rows, ['achievement', 'target'])) return;
                // one fixed slot per employee: a few employees fill the card, many scroll sideways
                const wrapEl = document.querySelector('.ef-emp-chart-wrap');
                const inner = document.querySelector('.ef-emp-chart-inner');
                const slot = 84;
                inner.style.minWidth = '100%';
                inner.style.width = (rows.length * slot + 70) + 'px';
                wrapEl.scrollLeft = 0;
                const hasTarget = r => Number(r.target) > 0;
                const noTarget = { color: '#0891b2', light: '#67e8f9' };
                const bandOf = rows.map(r => hasTarget(r) ? empBand(r) : noTarget);
                // money axis in the unit that fits the biggest bar (K / L / Cr)
                const top = Math.max(0, ...rows.map(r => Math.max(Number(r.achievement || 0), Number(r.target || 0))));
                const sc = moneyScale(top);
                const scaled = v => Number((Number(v || 0) / sc.div).toFixed(2));
                const axisMoney = v => Number(v) === 0 ? '₹0' : '₹' + Number(v).toLocaleString('en-IN', { maximumFractionDigits: 2 }) + sc.unit;
                const nameLines = n => { const w = String(n || '').trim().split(/\s+/); return w.length > 1 ? [shortLabel(w[0], 12), shortLabel(w.slice(1).join(' '), 12)] : [shortLabel(w[0], 12)]; };
                // % achieved (or the sale when there is no target) above the taller of the two bars
                const topLabels = {
                    id: 'efEmpTopLabels',
                    afterDatasetsDraw(chart) {
                        const a = chart.getDatasetMeta(0), t = chart.getDatasetMeta(1);
                        if (!a || a.hidden) return;
                        const { ctx } = chart;
                        ctx.save();
                        ctx.textAlign = 'center';
                        ctx.textBaseline = 'bottom';
                        ctx.font = '700 10px Inter, sans-serif';
                        a.data.forEach((el, i) => {
                            const r = rows[i];
                            if (!r) return;
                            const yA = el.getProps(['y'], true).y;
                            const yT = t && !t.hidden && t.data[i] ? t.data[i].getProps(['y'], true).y : yA;
                            const text = hasTarget(r) ? pctLabel(r.achievementPercent) : (Number(r.achievement) > 0 ? money(r.achievement).replace('Rs. ', '₹') : '');
                            if (!text) return;
                            ctx.fillStyle = hasTarget(r) ? bandOf[i].light : '#a9bce6';
                            ctx.fillText(text, el.x, Math.min(yA, yT) - 6);
                        });
                        ctx.restore();
                    }
                };
                bar('empTarget', rows.map(r => nameLines(r.label)), [
                    { label: 'Achievement', data: rows.map(r => scaled(r.achievement)), backgroundColor: ctx => grad(bandOf[ctx.dataIndex]?.light || '#93c5fd', bandOf[ctx.dataIndex]?.color || '#3b82f6')(ctx), borderRadius: 6, borderSkipped: false, maxBarThickness: 26, barPercentage: .5, categoryPercentage: .8, grouped: false, order: 1 },
                    { label: 'Target', data: rows.map(r => scaled(r.target)), backgroundColor: 'rgba(120,160,255,.12)', hoverBackgroundColor: 'rgba(120,160,255,.2)', borderColor: 'rgba(169,188,230,.55)', borderWidth: { top: 2, left: 0, right: 0, bottom: 0 }, borderRadius: 6, borderSkipped: false, maxBarThickness: 44, barPercentage: .8, categoryPercentage: .8, grouped: false, order: 2 }
                ], {
                    plugins: [topLabels],
                    options: {
                        layout: { padding: { top: 22, left: 4, right: 8 } },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    title: items => {
                                        const row = rows[items[0]?.dataIndex] || {};
                                        return row.name + (row.code ? ` (${row.code})` : '');
                                    },
                                    label: ctx => {
                                        const row = rows[ctx.dataIndex] || {};
                                        return ` ${ctx.dataset.label}: ${money(ctx.datasetIndex === 0 ? row.achievement : row.target)}`;
                                    },
                                    afterBody: items => {
                                        const row = rows[items[0]?.dataIndex] || {};
                                        return hasTarget(row) ? `Achieved: ${pctLabel(row.achievementPercent)}` : 'No target set';
                                    }
                                }
                            }
                        },
                        scales: {
                            x: { ticks: { font: { size: 10, family: 'Inter, sans-serif', weight: '600' }, color: '#a9bce6', autoSkip: false, maxRotation: 0, minRotation: 0 }, grid: { display: false }, border: { display: false } },
                            y: { beginAtZero: true, grace: '8%', ticks: { font: { size: 10, family: 'Inter, sans-serif' }, color: '#7d8fbf', maxTicksLimit: 6, callback: axisMoney }, grid: { color: 'rgba(120,160,255,.10)' }, border: { display: false, dash: [3, 4] } }
                        }
                    }
                });
            };
            let visitData = null;
            let visitType = 'ALL';
            // visit types come from Duke's data (server sends the list); labels are derived from the type code
            const typeTitle = t => String(t || '').replace(/_/g, ' ').toLowerCase().replace(/\b\w/g, c => c.toUpperCase());
            // Duke labels (customer type names etc.) arrive with the data as typeLabels
            const typeLabels = {};
            const labelOf = t => t === 'ALL' ? 'All types' : (t === 'OTHER' ? 'Other' : (typeLabels[t] || typeTitle(t)));
            const visitTypeLabel = new Proxy({}, { get: (_, t) => labelOf(String(t)) });
            // (re)build a chip bar: All + one chip per type; keeps the selection when that type still exists
            const buildTypeChips = (barId, attr, types, current) => {
                const bar = document.getElementById(barId);
                const list = (types || []).filter(Boolean);
                const sel = current === 'ALL' || list.includes(current) ? current : 'ALL';
                const key = list.join('|');
                if (bar.dataset.types !== key) {
                    bar.dataset.types = key;
                    bar.innerHTML = ['ALL'].concat(list).map(t => `<button type="button" class="ef-chip" ${attr}="${esc(t)}">${t === 'ALL' ? 'All' : esc(labelOf(t))}</button>`).join('');
                }
                bar.querySelectorAll(`[${attr}]`).forEach(b => b.classList.toggle('active', b.getAttribute(attr) === sel));
                return sel;
            };
            const renderVisits = () => {
                const v = visitData || {};
                Object.assign(typeLabels, v.typeLabels || {});
                visitType = buildTypeChips('visitTypeChips', 'data-visit-type', v.types, visitType);
                const t = (v.totals || {})[visitType] || { visits: 0, unique: 0, new: 0 };
                const q = key => document.querySelector(`[data-visit="${key}"]`);
                countUp(q('visits'), t.visits, compact);
                countUp(q('unique'), t.unique, compact);
                countUp(q('new'), t.new, compact);
                q('repeat').textContent = t.unique ? (t.visits / t.unique).toFixed(1) + ' visits / customer' : '';
                document.querySelector('[data-visit-sub]').textContent = `${visitTypeLabel[visitType]} · ${v.granularity === 'month' ? 'month-wise' : 'day-wise'} check-ins by the team`;

                const rows = (v.buckets || []).map(b => Object.assign({ label: b.label }, b[visitType] || { visits: 0, unique: 0, new: 0 }));
                if (empty('empVisits', rows, ['visits'])) return;
                const many = rows.length > 16;
                bar('empVisits', rows.map(r => r.label), [
                    { type: 'line', label: 'New customers registered', data: rows.map(r => r.new), borderColor: '#db2777', backgroundColor: '#db2777', borderWidth: 2.5, tension: .35, pointRadius: many ? 2 : 4, pointHoverRadius: 6, pointBackgroundColor: '#081a40', pointBorderWidth: 2, order: 0 },
                    { type: 'line', label: 'Unique customers visited', data: rows.map(r => r.unique), borderColor: '#0891b2', backgroundColor: '#0891b2', borderWidth: 2, borderDash: [5, 4], tension: .35, pointRadius: many ? 0 : 3, pointHoverRadius: 5, pointBackgroundColor: '#081a40', pointBorderWidth: 2, order: 1 },
                    { label: 'Total visits', data: rows.map(r => r.visits), backgroundColor: grad('rgba(99,102,241,.45)', '#4f46e5'), borderRadius: 5, borderSkipped: false, maxBarThickness: 28, order: 2 }
                ], {
                    options: {
                        layout: { padding: { top: 8 } },
                        plugins: {
                            legend: { display: false },
                            tooltip: { callbacks: {
                                label: ctx => ` ${ctx.dataset.label}: ${compact(ctx.parsed.y)}`
                            } }
                        },
                        scales: {
                            x: { ticks: { font: { size: 9, family: 'Inter, sans-serif' }, color: '#94a3b8', autoSkip: true, maxTicksLimit: many ? 16 : 31, maxRotation: 0 }, grid: { display: false }, border: { display: false, dash: [3, 4] } },
                            y: { beginAtZero: true, ticks: { font: { size: 9, family: 'Inter, sans-serif' }, color: '#94a3b8', precision: 0, callback: val => compact(val) }, grid: { color: 'rgba(120,160,255,.10)' }, border: { display: false, dash: [3, 4] } }
                        }
                    }
                });
            };
            document.getElementById('visitTypeChips').addEventListener('click', (e) => {
                const btn = e.target.closest('[data-visit-type]');
                if (!btn) return;
                visitType = buildTypeChips('visitTypeChips', 'data-visit-type', (visitData || {}).types, btn.dataset.visitType);
                if (visitData) renderVisits();
            });
            // ---- Employee-wise visits (own date filter, single day allowed) ----
            const ymd = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
            const evFrom = document.getElementById('evFrom');
            const evTo = document.getElementById('evTo');
            const ev = { mode: 'today', from: ymd(new Date()), to: ymd(new Date()), type: 'ALL', sort: 'visits', data: null, period: null, seq: 0 };
            const setEvRange = (mode) => {
                const d = new Date();
                if (mode === 'today') { ev.from = ev.to = ymd(d); }
                else if (mode === 'yesterday') { d.setDate(d.getDate() - 1); ev.from = ev.to = ymd(d); }
                else if (mode === 'period' && ev.period) { ev.from = ev.period.from; ev.to = ev.period.to; }
                ev.mode = mode;
                evFrom.value = ev.from;
                evTo.value = ev.to;
                document.querySelectorAll('[data-ev-range]').forEach(b => b.classList.toggle('active', b.dataset.evRange === mode));
                [evFrom, evTo].forEach(el => el.classList.toggle('on', mode === 'custom'));
            };
            const renderEmpVisits = () => {
                const d = ev.data || {};
                const zero = { visits: 0, unique: 0, new: 0 };
                Object.assign(typeLabels, d.typeLabels || {});
                ev.type = buildTypeChips('evTypeChips', 'data-ev-type', d.types, ev.type);
                const typeKeys = (d.types || []).concat('OTHER');
                const all = (d.employees || []).map(e => Object.assign({
                    name: e.name, code: e.code,
                    // per-type split of this employee's visits (shown when "All" is selected)
                    byType: ev.type === 'ALL' ? typeKeys.filter(t => e[t] && e[t].visits > 0).map(t => ({ type: t, visits: e[t].visits, unique: e[t].unique })) : [],
                    repeats: (e.repeats || []).filter(x => ev.type === 'ALL' || x.type === ev.type)
                }, e[ev.type] || zero));
                const byName = (a, b) => String(a.name).localeCompare(String(b.name), undefined, { sensitivity: 'base', numeric: true });
                const sorters = {
                    visits: (a, b) => b.visits - a.visits || b.unique - a.unique || byName(a, b),
                    new: (a, b) => b.new - a.new || b.visits - a.visits || byName(a, b),
                    name: byName
                };
                const active = all.filter(r => r.visits > 0).sort(sorters[ev.sort]);
                const idle = all.filter(r => r.visits === 0).sort(byName);
                const sum = key => active.reduce((t, r) => t + Number(r[key] || 0), 0);
                const visits = sum('visits'), fresh = sum('new');
                const q = key => document.querySelector(`[data-ev="${key}"]`);

                document.querySelector('[data-ev-sub]').textContent = `${visitTypeLabel[ev.type]} · ${d.periodLabel || '-'}`;
                q('active').textContent = all.length ? `${active.length} / ${all.length}` : '0';
                q('activeShare').textContent = all.length ? (active.length / all.length * 100).toFixed(0) + '% of team' : '';
                countUp(q('visits'), visits, compact);
                q('avg').textContent = active.length ? (visits / active.length).toFixed(1) + ' per employee' : '';
                countUp(q('new'), fresh, compact);

                const idleBox = document.getElementById('evIdle');
                idleBox.style.display = idle.length && all.length ? 'block' : 'none';
                idleBox.innerHTML = idle.length ? `<i class="ti ti-alert-triangle"></i> <b>${idle.length}</b> employee${idle.length > 1 ? 's have' : ' has'} no ${ev.type === 'ALL' ? '' : esc(visitTypeLabel[ev.type].toLowerCase()) + ' '}visits on ${esc(d.periodLabel || 'this date')}<div class="names">${idle.slice(0, 20).map(r => `<span title="${esc(r.code)}">${esc(r.name)}</span>`).join('')}${idle.length > 20 ? `<span>+${idle.length - 20} more</span>` : ''}</div>` : '';

                const emptyEl = document.querySelector('[data-empty="empVisitsEmp"]');
                emptyEl.textContent = d.error ? 'Could not load visits (' + d.error + ')' : `No visits found for ${d.periodLabel || 'this date'}`;
                if (empty('empVisitsEmp', active, ['visits'])) return;
                // Vertical mixed chart (same look as Total Visits Done), one slot per employee, scrolls sideways
                const slot = 72;
                const scroller = document.querySelector('.ef-evscroll');
                const inner = document.querySelector('.ef-evinner');
                inner.style.height = '340px';
                inner.style.width = Math.max(scroller.clientWidth || 0, active.length * slot + 60) + 'px';
                scroller.scrollLeft = 0;
                const hint = document.querySelector('[data-ev-scrollhint]');
                if (hint) hint.style.display = active.length * slot + 60 > (scroller.clientWidth || 0) ? '' : 'none';
                const nameLines = n => { const w = String(n || '').trim().split(/\s+/); return w.length > 1 ? [shortLabel(w[0], 12), shortLabel(w.slice(1).join(' '), 12)] : [shortLabel(w[0], 12)]; };
                const many = active.length > 25;
                bar('empVisitsEmp', active.map(r => nameLines(r.name)), [
                    { type: 'line', label: 'New customers registered', data: active.map(r => r.new), borderColor: '#db2777', backgroundColor: '#db2777', borderWidth: 2.5, tension: .35, pointRadius: 4, pointHoverRadius: 6, pointBackgroundColor: '#081a40', pointBorderWidth: 2, order: 0 },
                    { type: 'line', label: 'Unique customers visited', data: active.map(r => r.unique), borderColor: '#0891b2', backgroundColor: '#0891b2', borderWidth: 2, borderDash: [5, 4], tension: .35, pointRadius: many ? 2 : 3, pointHoverRadius: 5, pointBackgroundColor: '#081a40', pointBorderWidth: 2, order: 1 },
                    { label: 'Total visits', data: active.map(r => r.visits), backgroundColor: grad('rgba(99,102,241,.45)', '#4f46e5'), borderRadius: 5, borderSkipped: false, maxBarThickness: 34, order: 2 }
                ], {
                    options: {
                        layout: { padding: { top: 8 } },
                        animation: reduceMotion ? false : { duration: 800, easing: 'easeOutQuart', delay: c => (c.type === 'data' && c.mode === 'default') ? Math.min(c.dataIndex * 30, 700) + c.datasetIndex * 120 : 0 },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                            // tooltip order: new registered (+ existing), total visits, unique
                            itemSort: (a, b) => {
                                const rank = { 'New customers registered': 0, 'Total visits': 1, 'Unique customers visited': 2 };
                                return (rank[a.dataset.label] ?? 9) - (rank[b.dataset.label] ?? 9);
                            },
                            callbacks: {
                                title: items => { const r = active[items[0]?.dataIndex]; return r ? r.name + (r.code ? ' (' + r.code + ')' : '') : ''; },
                                // existing customers visited, shown right after the new-customers line
                                afterLabel: c => {
                                    const r = active[c.dataIndex];
                                    return c.dataset.label === 'New customers registered' && r && r.existing != null ? ` Existing customers visited: ${compact(r.existing)}` : '';
                                },
                                label: c => ` ${c.dataset.label}: ${compact(c.parsed.y)}`,
                                afterBody: items => {
                                    const r = active[items[0]?.dataIndex];
                                    if (!r || !r.unique) return '';
                                    const typeName = t => labelOf(t);
                                    const lines = [`${(r.visits / r.unique).toFixed(1)} visits / customer`];
                                    if (r.byType.length) {
                                        lines.push('', 'By customer type:');
                                        r.byType.forEach(b => lines.push(`  ${typeName(b.type)}: ${b.visits} visit${b.visits > 1 ? 's' : ''} · ${b.unique} customer${b.unique > 1 ? 's' : ''}`));
                                    }
                                    if (r.repeats.length) {
                                        const extra = r.visits - r.unique;
                                        lines.push('', `Repeat visits (${extra}):`);
                                        r.repeats.slice(0, 5).forEach(x => lines.push(`  ${shortLabel(x.name, 26)} · ${typeName(x.type)} · ${x.isNew ? 'New' : 'Existing'} · ${x.visits}×`));
                                        if (r.repeats.length > 5) lines.push(`  +${r.repeats.length - 5} more`);
                                    }
                                    return lines;
                                }
                            } }
                        },
                        scales: {
                            x: { ticks: { font: { size: 9, family: 'Inter', weight: '600' }, color: '#7d8fbf', autoSkip: false, maxRotation: 0 }, grid: { display: false }, border: { display: false, dash: [3, 4] } },
                            y: { beginAtZero: true, ticks: { font: { size: 9, family: 'Inter, sans-serif' }, color: '#94a3b8', precision: 0, callback: val => compact(val) }, grid: { color: 'rgba(120,160,255,.10)' }, border: { display: false, dash: [3, 4] } }
                        }
                    }
                });
            };
            // ---- Team tasks (Duke task module): follows the top period & zone filters ----
            const tk = { data: null, sort: 'overdue', seq: 0 };
            const tkPct = (part, whole) => whole ? Math.round(part / whole * 100) : 0;
            const renderTaskEmployees = () => {
                const d = tk.data || {};
                const byName = (a, b) => String(a.name).localeCompare(String(b.name), undefined, { sensitivity: 'base', numeric: true });
                const sorters = {
                    overdue: (a, b) => b.overdue - a.overdue || b.open - a.open || byName(a, b),
                    open: (a, b) => b.open - a.open || b.overdue - a.overdue || byName(a, b),
                    completed: (a, b) => b.completed - a.completed || b.open - a.open || byName(a, b),
                    name: byName
                };
                const rows = (d.employees || []).filter(r => r.open + r.pending_approval + r.completed > 0).slice().sort(sorters[tk.sort]);
                const emptyEl = document.querySelector('[data-empty="tkEmp"]');
                emptyEl.textContent = d.error ? 'Could not load tasks (' + d.error + ')' : 'No open or completed tasks for the team in this period';
                const wrapEl = document.getElementById('tkEmpWrap');
                if (!rows.length) { setVisible(emptyEl, true); wrapEl.style.display = 'none'; destroy('tkEmp'); return; }
                setVisible(emptyEl, false);
                wrapEl.style.display = 'block';
                const inner = wrapEl.querySelector('.ef-tkinner');
                inner.style.width = (rows.length * 84 + 70) + 'px';
                wrapEl.scrollLeft = 0;
                const nameLines = n => { const w = String(n || '').trim().split(/\s+/); return w.length > 1 ? [shortLabel(w[0], 12), shortLabel(w.slice(1).join(' '), 12)] : [shortLabel(w[0], 12)]; };
                const ds = (label, color, values) => ({ label, data: values, backgroundColor: color, borderRadius: 4, borderSkipped: false, maxBarThickness: 30, stack: 't' });
                bar('tkEmp', rows.map(r => nameLines(r.name)), [
                    ds('Overdue', '#ff5d7a', rows.map(r => r.overdue)),
                    ds('Open (not overdue)', '#3b82f6', rows.map(r => Math.max(r.open - r.overdue, 0))),
                    ds('Pending approval', '#a855f7', rows.map(r => r.pending_approval)),
                    ds('Completed in period', '#12d18e', rows.map(r => r.completed))
                ], {
                    options: {
                        layout: { padding: { top: 10, left: 4, right: 8 } },
                        plugins: {
                            legend: { display: false },
                            tooltip: { callbacks: {
                                title: items => { const r = rows[items[0]?.dataIndex]; return r ? r.name + (r.code ? ' (' + r.code + ')' : '') : ''; },
                                label: ctx => ` ${ctx.dataset.label}: ${compact(ctx.parsed.y)}`,
                                afterBody: items => {
                                    const r = rows[items[0]?.dataIndex];
                                    if (!r) return '';
                                    const lines = [`Assigned in period: ${compact(r.assigned)}`];
                                    if (r.completed_with_due) lines.push(`On time: ${tkPct(r.on_time, r.completed_with_due)}% (${r.on_time} of ${r.completed_with_due})`);
                                    return lines;
                                }
                            } }
                        },
                        scales: {
                            x: { stacked: true, ticks: { font: { size: 10, family: 'Inter, sans-serif', weight: '600' }, color: '#a9bce6', autoSkip: false, maxRotation: 0, minRotation: 0 }, grid: { display: false }, border: { display: false } },
                            y: { stacked: true, beginAtZero: true, ticks: { font: { size: 10, family: 'Inter, sans-serif' }, color: '#7d8fbf', precision: 0, callback: v => compact(v) }, grid: { color: 'rgba(120,160,255,.10)' }, border: { display: false, dash: [3, 4] } }
                        }
                    }
                });
            };
            const renderTasks = () => {
                const d = tk.data || {};
                const t = Object.assign({ open: 0, overdue: 0, due_today: 0, in_progress: 0, on_hold: 0, pending_approval: 0, assigned: 0, completed: 0, completed_with_due: 0, on_time: 0, employees_with_tasks: 0, employees_overdue: 0 }, d.totals || {});
                const q = key => document.querySelector(`[data-tk="${key}"]`);
                const sub = (key, html) => { const el = document.querySelector(`[data-tk-sub="${key}"]`); if (el) el.innerHTML = html; };
                ['open', 'overdue', 'due_today', 'pending_approval', 'assigned', 'completed', 'employees_overdue'].forEach(k => countUp(q(k), t[k], compact));
                q('on_time').textContent = t.completed_with_due ? tkPct(t.on_time, t.completed_with_due) + '%' : '0%';
                sub('open', `<b>${compact(t.in_progress)}</b> in progress · <b>${compact(t.on_hold)}</b> on hold`);
                sub('overdue', t.open ? `<b>${tkPct(t.overdue, t.open)}%</b> of open tasks` : 'Nothing open');
                sub('assigned', `In ${esc(d.periodLabel || 'the period')}`);
                sub('completed', t.assigned ? `<b>${tkPct(t.completed, t.assigned)}%</b> of tasks assigned in the period` : 'In the selected period');
                sub('on_time', t.completed_with_due ? `<b>${compact(t.on_time)}</b> of ${compact(t.completed_with_due)} done by the due date` : 'No completed task with a due date');
                sub('employees_overdue', t.employees_with_tasks ? `of <b>${compact(t.employees_with_tasks)}</b> employees with tasks` : 'No tasks assigned');

                renderTaskEmployees();
            };
            const loadEmpTasks = async () => {
                const seq = ++tk.seq;
                try {
                    const data = await fetchJson(urls.empTasks, params());
                    if (seq !== tk.seq) return;
                    tk.data = data;
                } catch (e) {
                    if (seq !== tk.seq) return;
                    tk.data = { error: e.message || 'request failed' };
                }
                renderTasks();
            };
            document.querySelectorAll('[data-tk-sort]').forEach(btn => btn.addEventListener('click', () => {
                document.querySelectorAll('[data-tk-sort]').forEach(b => b.classList.toggle('active', b === btn));
                tk.sort = btn.dataset.tkSort;
                if (tk.data) renderTaskEmployees();
            }));
            const loadEmpVisits = async () => {
                const seq = ++ev.seq;
                const query = new URLSearchParams({ fromDate: ev.from, toDate: ev.to });
                if (state.zoneId) query.set('zoneId', state.zoneId);
                const card = document.getElementById('evCard');
                card.classList.add('ev-busy');
                try {
                    const res = await fetch(urls.empVisits + '?' + query.toString(), { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const data = await res.json();
                    if (seq !== ev.seq) return;
                    ev.data = data;
                } catch (e) {
                    if (seq !== ev.seq) return;
                    ev.data = { employees: [], error: e.message || 'request failed' };
                } finally {
                    if (seq === ev.seq) card.classList.remove('ev-busy');
                }
                renderEmpVisits();
            };
            document.querySelectorAll('[data-ev-range]').forEach(btn => btn.addEventListener('click', () => { setEvRange(btn.dataset.evRange); loadEmpVisits(); }));
            [evFrom, evTo].forEach(el => el.addEventListener('change', () => {
                if (!evFrom.value || !evTo.value) return;
                if (el === evFrom && evFrom.value > evTo.value) evTo.value = evFrom.value; // picking one day = from & to same
                if (el === evTo && evTo.value < evFrom.value) evFrom.value = evTo.value;
                ev.from = evFrom.value;
                ev.to = evTo.value;
                setEvRange('custom');
                loadEmpVisits();
            }));
            document.getElementById('evTypeChips').addEventListener('click', (e) => {
                const btn = e.target.closest('[data-ev-type]');
                if (!btn) return;
                ev.type = buildTypeChips('evTypeChips', 'data-ev-type', (ev.data || {}).types, btn.dataset.evType);
                if (ev.data) renderEmpVisits();
            });
            document.querySelectorAll('[data-ev-sort]').forEach(btn => btn.addEventListener('click', () => {
                document.querySelectorAll('[data-ev-sort]').forEach(b => b.classList.toggle('active', b === btn));
                ev.sort = btn.dataset.evSort;
                if (ev.data) renderEmpVisits();
            }));
            // Top 10 performers + achievement distribution: each card has its own Secondary / Primary tab
            let empTopSrc = 'secondary';
            let empDistSrc = 'secondary';
            const renderEmpTop = () => {
                document.querySelector('[data-empty="empTop"]').textContent = empTopSrc === 'primary' ? 'No primary sale by employees with a primary target in this period' : 'No employee achievement found for this period';
                document.querySelector('[data-emp-top-sub]').textContent = empTopSrc === 'primary' ? 'Primary sales · ranked by % of primary target' : 'Secondary sales · ranked by % of target (by value when no target)';
                const srcRows = empTopSrc === 'primary' ? empPrimaryRows : empRows;
                const withTarget = srcRows.filter(r => Number(r.target || 0) > 0);
                const list = document.getElementById('empTop');
                const ranked = (withTarget.length ? withTarget.slice().sort((a, b) => b.achievementPercent - a.achievementPercent) : srcRows.slice().sort((a, b) => b.achievement - a.achievement)).filter(r => Number(r.achievement || 0) > 0).slice(0, 10);
                setVisible(document.querySelector('[data-empty="empTop"]'), !ranked.length);
                list.style.display = ranked.length ? 'flex' : 'none';
                const maxAch = Math.max(...ranked.map(r => Number(r.achievement || 0)), 1);
                list.innerHTML = ranked.map((r, i) => {
                    const hasT = Number(r.target || 0) > 0;
                    // no target → neutral bar (ranked by value), not the red "below 60%" band
                    const band = hasT ? empBand(r) : { color: '#0891b2', light: '#67e8f9' };
                    const w = hasT ? Math.min(Number(r.achievementPercent || 0), 100) : Number(r.achievement || 0) / maxAch * 100;
                    return `<div class="ef-lbrow" style="--i:${i};" title="${esc(r.name)}${r.code ? ' (' + esc(r.code) + ')' : ''}">
                        <span class="ef-rank ${i < 3 ? 'r' + (i + 1) : ''}">${i + 1}</span>
                        <div class="ef-lbmain">
                            <div class="ef-lbhead"><span class="ef-lbname">${esc(r.name)}</span>${hasT ? `<span class="ef-pct" style="background:${band.color}1a;color:${band.color};">${pctLabel(r.achievementPercent)}</span>` : `<span class="ef-lbval">${esc(scaledMoney(lakh(r.achievement), 'L'))}</span>`}</div>
                            <div class="ef-lbmeta">
                                ${r.code ? `<span class="ef-lbcode">${esc(r.code)}</span>` : ''}
                                <span class="ef-lbsub">${esc(scaledMoney(lakh(r.achievement), 'L'))}${hasT ? ' of ' + esc(scaledMoney(lakh(r.target), 'L')) : ''}</span>
                            </div>
                            <div class="ef-lbtrack"><div class="ef-lbfill" style="--w:${Math.max(w, 2).toFixed(1)}%;background:linear-gradient(90deg,${band.light},${band.color});"></div></div>
                        </div>
                    </div>`;
                }).join('');

            };
            const renderEmpDist = () => {
                document.querySelector('[data-empty="empDist"]').textContent = empDistSrc === 'primary' ? 'No employee has a primary target for this period' : 'No employee secondary targets found for this period';
                document.querySelector('[data-emp-dist-sub]').textContent = empDistSrc === 'primary' ? 'Employees grouped by % of primary target achieved' : 'Employees grouped by % of secondary target achieved';
                const q = key => document.querySelector(`[data-emp-kpi="${key}"]`);
                const withTarget = (empDistSrc === 'primary' ? empPrimaryRows : empRows).filter(r => Number(r.target || 0) > 0);
                const wrap = document.getElementById('empDistWrap');
                const legend = document.getElementById('empDistLegend');
                const attn = document.getElementById('empAttn');
                const dist = empBands.map(b => ({ label: b.label, value: withTarget.filter(r => empBand(r) === b).length }));
                if (!withTarget.length) {
                    setVisible(document.querySelector('[data-empty="empDist"]'), true);
                    wrap.style.display = 'none'; attn.style.display = 'none';
                    destroy('empDist'); legend.innerHTML = '';
                } else {
                    setVisible(document.querySelector('[data-empty="empDist"]'), false);
                    wrap.style.display = 'flex';
                    q('distTotal').textContent = compact(withTarget.length);
                    const maxD = Math.max(...dist.map(d => d.value), 1);
                    legend.innerHTML = dist.map((d, i) => `<div class="ef-segrow" data-seg="${i}" style="--i:${i};">
                        <div class="ef-segtop"><span class="ef-segname"><span class="ef-legsq" style="background:${empBands[i].color};"></span><span>${esc(d.label)}</span></span><span class="ef-segval">${d.value}<small>${(d.value / withTarget.length * 100).toFixed(0)}%</small></span></div>
                        <div class="ef-segbar"><div style="width:${Math.max(d.value / maxD * 100, 1).toFixed(1)}%;background:${empBands[i].color};"></div></div>
                    </div>`).join('');
                    const highlight = idx => legend.querySelectorAll('.ef-segrow').forEach(el => el.classList.toggle('hl', Number(el.dataset.seg) === idx));
                    doughnut('empDist', dist, highlight, empBands.map(b => b.color));
                    charts.empDist.options.plugins.tooltip.callbacks.label = ctx => ` ${ctx.label}: ${ctx.parsed} employee${ctx.parsed === 1 ? '' : 's'}`;
                    charts.empDist.update('none');
                    const low = withTarget.filter(r => Number(r.achievementPercent || 0) < 60).sort((a, b) => a.achievementPercent - b.achievementPercent);
                    attn.style.display = low.length ? 'block' : 'none';
                    attn.innerHTML = low.length ? `<i class="ti ti-alert-triangle"></i> <b>${low.length}</b> employee${low.length > 1 ? 's are' : ' is'} below 60% of target<div class="names">${low.slice(0, 8).map(r => `<span title="${esc(pctLabel(r.achievementPercent))}">${esc(r.name)} &middot; ${esc(pctLabel(r.achievementPercent))}</span>`).join('')}${low.length > 8 ? `<span>+${low.length - 8} more</span>` : ''}</div>` : '';
                }

            };
            document.querySelectorAll('[data-emp-top-src]').forEach(btn => btn.addEventListener('click', () => {
                document.querySelectorAll('[data-emp-top-src]').forEach(b => b.classList.toggle('active', b === btn));
                empTopSrc = btn.dataset.empTopSrc;
                renderEmpTop();
            }));
            document.querySelectorAll('[data-emp-dist-src]').forEach(btn => btn.addEventListener('click', () => {
                document.querySelectorAll('[data-emp-dist-src]').forEach(b => b.classList.toggle('active', b === btn));
                empDistSrc = btn.dataset.empDistSrc;
                renderEmpDist();
            }));
            const renderEmployees = (data) => {
                updateBadges(data.periodLabel);
                // employee trend: keep the chosen employee, else start with the top achiever
                const topEmp = ((data.charts || {}).employeeTargetVsAchievement || []).slice().sort((x, y) => Number(y.achievement || 0) - Number(x.achievement || 0))[0];
                employeeTrend.refresh(topEmp && Number(topEmp.achievement) > 0 ? { code: topEmp.code, label: topEmp.name } : null);
                const k = data.kpis || {};
                const s = data.summary || {};
                const q = key => document.querySelector(`[data-emp-kpi="${key}"]`);
                const total = Number(k.totalEmployees || 0);
                const market = Number(k.todayOnMarket || 0);
                const leave = Number(k.todayOnLeave || 0);
                const mis = Number(k.misPunch || 0);
                const share = v => total ? v / total * 100 : 0;

                countUp(q('totalEmployees'), total, compact);
                countUp(q('todayOnMarket'), market, compact);
                countUp(q('todayOnLeave'), leave, compact);
                countUp(q('misPunch'), mis, compact);
                q('marketSub').textContent = share(market).toFixed(1) + '% of ' + compact(total) + ' active';
                q('leaveSub').textContent = share(leave).toFixed(1) + '% of active strength';
                q('misSub').textContent = share(mis).toFixed(1) + '% not punched in today';
                setRing(q('ring'), share(market));
                requestAnimationFrame(() => requestAnimationFrame(() => {
                    q('leaveBar').style.width = Math.min(share(leave), 100) + '%';
                    q('misBar').style.width = Math.min(share(mis), 100) + '%';
                }));
                // Team order summary: total on top, secondary / primary split + share bar below
                const hasSplit = s.secondaryQty !== undefined;
                [
                    ['qty', 'totalOrderQty', hasSplit ? s.secondaryQty : s.totalOrderQty, s.primaryQty, compact],
                    ['value', 'totalOrderValue', hasSplit ? s.secondaryValue : null, s.primaryValue, money],
                    ['customers', 'uniqueActiveCustomers', hasSplit ? s.secondaryCustomers : s.uniqueActiveCustomers, s.primaryCustomers, compact]
                ].forEach(([key, totalKey, sec, pri, fmt]) => {
                    const box = document.querySelector(`[data-emp-ksplit="${key}"]`);
                    if (!hasSplit) { // older cached payload: keep the old single figure
                        countUp(document.querySelector(`[data-emp-summary="${totalKey}"]`), s[totalKey], fmt);
                        if (box) box.style.display = 'none';
                        return;
                    }
                    sec = Number(sec || 0); pri = Number(pri || 0);
                    countUp(document.querySelector(`[data-emp-summary="${totalKey}"]`), sec + pri, fmt);
                    if (!box) return;
                    box.style.display = '';
                    countUp(box.querySelector('[data-s]'), sec, fmt);
                    countUp(box.querySelector('[data-p]'), pri, fmt);
                    const tot = sec + pri;
                    box.title = tot ? `Secondary ${fmt(sec)} (${(sec / tot * 100).toFixed(0)}%) · Primary ${fmt(pri)} (${(pri / tot * 100).toFixed(0)}%)` : '';
                    requestAnimationFrame(() => {
                        box.querySelector('[data-sbar]').style.width = (tot ? sec / tot * 100 : 0) + '%';
                        box.querySelector('[data-pbar]').style.width = (tot ? pri / tot * 100 : 0) + '%';
                    });
                });

                empRows = data.charts.employeeTargetVsAchievement || [];
                empPrimaryRows = data.charts.employeeTargetVsAchievementPrimary || [];
                const withTarget = empRows.filter(r => Number(r.target || 0) > 0);
                const onTarget = withTarget.filter(r => Number(r.achievementPercent || 0) >= 90).length;
                countUp(document.querySelector('[data-emp-hero="market"]'), market, compact);
                countUp(document.querySelector('[data-emp-hero="value"]'), s.totalOrderValue, money);

                // secondary / primary split: value + achievement against that type's team target
                const splitBand = pct => empBands.find(b => pct >= b.min) || empBands[3];
                [['secondary', s.secondaryValue, s.secondaryTarget], ['primary', s.primaryValue, s.primaryTarget]].forEach(([key, val, tgt]) => {
                    const box = document.querySelector(`[data-emp-split="${key}"]`);
                    if (!box) return;
                    val = Number(val || 0); tgt = Number(tgt || 0);
                    countUp(box.querySelector('[data-v]'), val, money);
                    const pct = tgt > 0 ? val / tgt * 100 : 0;
                    const t = box.querySelector('[data-t]');
                    if (tgt > 0) {
                        t.style.setProperty('--pc', splitBand(pct).light);
                        t.innerHTML = `<em>${esc(pctLabel(pct))}</em> of ${esc(money(tgt))} target`;
                    } else {
                        t.textContent = 'No target set';
                    }
                    t.title = tgt > 0 ? `${money(val)} achieved of ${money(tgt)} ${key} target` : `No ${key} target for this period`;
                    requestAnimationFrame(() => { box.querySelector('[data-bar]').style.width = (tgt > 0 ? Math.min(pct, 100) : 0) + '%'; });
                });

                // On target (90%+): secondary and primary employees counted separately
                const priWithTarget = empPrimaryRows.filter(r => Number(r.target || 0) > 0);
                const priOn = priWithTarget.filter(r => Number(r.achievementPercent || 0) >= 90).length;
                const allWith = withTarget.length + priWithTarget.length;
                document.querySelector('[data-emp-hero="onTarget"]').textContent = allWith ? `${onTarget + priOn} / ${allWith}` : '0';
                document.querySelector('[data-emp-hero="onTargetSub"]').textContent = allWith
                    ? `Sec ${onTarget}/${withTarget.length} · Pri ${priOn}/${priWithTarget.length}`
                    : 'employees with a target';

                renderEmpTop();
                renderEmpDist();

                renderEmpChart();
                visitData = (data.charts || {}).visits || null;
                renderVisits();
                // Employee-wise visits: keeps its own date, follows zone; "Selected period" tracks the top filter
                const f = data.filter || {};
                if (f.fromdate && f.todate) ev.period = { from: f.fromdate, to: f.todate };
                if (ev.mode === 'period') setEvRange('period');
                loadEmpVisits();
                loadEmpTasks();
            };
            document.querySelectorAll('[data-emp-sort]').forEach(btn => btn.addEventListener('click', () => {
                document.querySelectorAll('[data-emp-sort]').forEach(b => b.classList.toggle('active', b === btn));
                empSort = btn.dataset.empSort;
                renderEmpChart();
            }));
            document.querySelectorAll('[data-emp-src]').forEach(btn => btn.addEventListener('click', () => {
                document.querySelectorAll('[data-emp-src]').forEach(b => b.classList.toggle('active', b === btn));
                empSrc = btn.dataset.empSrc;
                renderEmpChart();
            }));
            // ---- Complaints tab (Duke complaint module) ----
            const cmTone = { 'Open': '#ffb547', 'In Review': '#a855f7', 'Pending / Work Done': '#3b82f6', 'Completed / Closed': '#12d18e', 'Rejected': '#ff5d7a' };
            const cmStatusTone = { 'Open': '#ffb547', 'Pending': '#3b82f6', 'Work Done': '#22d3ee', 'In Review': '#a855f7' };
            const cmPct = (a, b) => b ? Math.round(Number(a || 0) / b * 100) : 0;
            const cmSplit = (label) => [
                { label: 'Completed / closed', key: 'resolved', color: '#12d18e' },
                { label: 'Pending', key: 'pending', color: '#ffb547' },
                { label: 'Rejected', key: 'rejected', color: '#ff5d7a' }
            ];
            const cmBoard = (id, rows) => {
                const list = document.getElementById(id);
                setVisible(document.querySelector(`[data-empty="${id}"]`), !rows.length);
                list.style.display = rows.length ? 'flex' : 'none';
                const max = Math.max(...rows.map(r => Number(r.value || 0)), 1);
                list.innerHTML = rows.map((r, i) => `<div class="ef-lbrow" style="--i:${i};" title="${esc(r.name)}${r.code ? ' (' + esc(r.code) + ')' : ''}">
                    <span class="ef-rank ${i < 3 ? 'r' + (i + 1) : ''}">${i + 1}</span>
                    <div class="ef-lbmain">
                        <div class="ef-lbhead"><span class="ef-lbname">${esc(r.name)}</span><span class="ef-lbval">${compact(r.value)}</span></div>
                        <div class="ef-lbmeta">${r.code ? `<span class="ef-lbcode">${esc(r.code)}</span>` : ''}<span class="ef-lbsub"><b style="color:#12d18e">${compact(r.resolved)}</b> resolved &middot; <b style="color:#ffb547">${compact(r.pending)}</b> pending${Number(r.rejected) ? ` &middot; <b style="color:#ff5d7a">${compact(r.rejected)}</b> rejected` : ''}</span></div>
                        <div class="ef-lbtrack"><div class="ef-lbfill" style="--w:${Math.max(Number(r.value || 0) / max * 100, 2).toFixed(1)}%;background:linear-gradient(90deg,#c4b5fd,#a855f7);"></div></div>
                    </div>
                </div>`).join('');
            };
            const renderComplaints = (data) => {
                updateBadges(data.periodLabel);
                const s = data.summary || {};
                const q = key => document.querySelector(`[data-cm="${key}"]`);
                const t = (key, html) => { const el = document.querySelector(`[data-cm-t="${key}"]`); if (el) el.innerHTML = html; };
                const received = Number(s.received || 0);

                // hero
                countUp(q('received'), received, compact);
                ['resolved', 'pending', 'pendingNow', 'rejected'].forEach(k => countUp(q(k), s[k] || 0, compact));
                countUp(q('oldest'), s.oldestPendingDays || 0, compact);
                q('avgDays').textContent = s.avgResolutionDays === null || s.avgResolutionDays === undefined ? '0' : `${s.avgResolutionDays} days`;
                t('resolved', received ? `<em style="--pc:#12d18e">${cmPct(s.resolved, received)}%</em> of received &middot; completed / closed` : 'Completed / closed');
                t('pending', `${compact(s.open)} open &middot; ${compact(s.in_review)} in review${Number(s.in_progress) ? ' &middot; ' + compact(s.in_progress) + ' pending / work done' : ''}`);
                document.querySelector('[data-cm-bar="resolved"]').style.width = cmPct(s.resolved, received) + '%';
                document.querySelector('[data-cm-bar="pending"]').style.width = cmPct(s.pending, received) + '%';
                t('pendingNow', Number(s.pendingOver7) ? `<em style="font-style:normal;color:#ffb547;font-weight:700">${compact(s.pendingOver7)}</em> older than 7 days` : 'all complaint dates');
                t('rejected', received ? `${cmPct(s.rejected, received)}% of complaints received` : 'of complaints received');
                // vs previous period: more complaints is the bad direction (red)
                const g = q('growth');
                const prev = Number(s.previous || 0);
                if (prev > 0 || received > 0) {
                    const pct = prev > 0 ? (received - prev) / prev * 100 : null;
                    g.hidden = false;
                    g.className = 'ef-growth' + (received > prev ? ' down' : (received < prev ? ' up' : ''));
                    g.innerHTML = `<i class="ti ti-trending-${received >= prev ? 'up' : 'down'}"></i><b class="gp">${pct === null ? 'New' : (pct >= 0 ? '+' : '') + pct.toFixed(1) + '%'}</b><span class="ly">vs ${compact(prev)} &middot; ${esc(s.previousLabel || 'previous period')}</span>`;
                } else {
                    g.hidden = true;
                }

                // trend (stacked by current status); the hero sparkline follows complaints received
                const trend = data.trend || [];
                charts.cmSpark = { data: { datasets: [{ data: trend.map(r => Number(r.received || 0)) }] }, destroy() {} };
                document.querySelector('[data-cm-trend-sub]').textContent = (data.granularity === 'month' ? 'Month-wise' : 'Day-wise') + ', by current status';
                if (!empty('cmTrend', trend, ['received'])) {
                    const many = trend.length > 16;
                    bar('cmTrend', trend.map(r => r.label), cmSplit().map(d => ({ label: d.label, data: trend.map(r => Number(r[d.key] || 0)), backgroundColor: d.color, borderRadius: 3, borderSkipped: false, maxBarThickness: 26, stack: 'c' })), {
                        options: {
                            plugins: {
                                legend: { display: false },
                                tooltip: { callbacks: {
                                    label: ctx => ` ${ctx.dataset.label}: ${compact(ctx.parsed.y)}`,
                                    footer: items => `Received: ${compact(trend[items[0]?.dataIndex]?.received || 0)}`
                                } }
                            },
                            scales: {
                                x: { stacked: true, ticks: { font: { size: 9, family: 'Inter, sans-serif' }, color: '#94a3b8', autoSkip: true, maxTicksLimit: many ? 16 : 31, maxRotation: 0 }, grid: { display: false }, border: { display: false } },
                                y: { stacked: true, beginAtZero: true, ticks: { font: { size: 9, family: 'Inter, sans-serif' }, color: '#94a3b8', precision: 0, callback: v => compact(v) }, grid: { color: 'rgba(120,160,255,.10)' }, border: { display: false, dash: [3, 4] } }
                            }
                        }
                    });
                }

                // product category (horizontal, stacked)
                const cats = data.categories || [];
                if (!empty('cmCategory', cats, ['value'])) {
                    bar('cmCategory', cats.map(r => shortLabel(r.label, 22)), cmSplit().map(d => ({ label: d.label, data: cats.map(r => Number(r[d.key] || 0)), backgroundColor: d.color, borderRadius: 3, borderSkipped: false, maxBarThickness: 18, stack: 'c' })), {
                        indexAxis: 'y',
                        options: {
                            plugins: {
                                legend: { display: false },
                                tooltip: { callbacks: {
                                    title: items => cats[items[0]?.dataIndex]?.label || '',
                                    label: ctx => ` ${ctx.dataset.label}: ${compact(ctx.parsed.x)}`,
                                    footer: items => `Total: ${compact(cats[items[0]?.dataIndex]?.value || 0)}`
                                } }
                            },
                            scales: {
                                x: { stacked: true, beginAtZero: true, ticks: { font: { size: 9, family: 'Inter, sans-serif' }, color: '#94a3b8', precision: 0, callback: v => compact(v) }, grid: { display: true, color: 'rgba(120,160,255,.10)' }, border: { display: false } },
                                y: { stacked: true, ticks: { font: { size: 10, family: 'Inter, sans-serif', weight: '600' }, color: '#a9bce6' }, grid: { display: false }, border: { display: false } }
                            }
                        }
                    });
                }

                // status donut + received through
                const mix = (data.statusMix || []).map(r => ({ label: r.label, value: Number(r.value || 0) })).filter(r => r.value > 0);
                const mixTotal = mix.reduce((a, r) => a + r.value, 0);
                const wrap = document.getElementById('cmStatusWrap');
                const legend = document.getElementById('cmStatusLegend');
                setVisible(document.querySelector('[data-empty="cmStatus"]'), !mixTotal);
                if (!mixTotal) {
                    wrap.style.display = 'none';
                    destroy('cmStatus');
                    legend.innerHTML = '';
                } else {
                    wrap.style.display = 'flex';
                    q('statusTotal').textContent = compact(mixTotal);
                    const max = Math.max(...mix.map(r => r.value), 1);
                    legend.innerHTML = mix.map((r, i) => `<div class="ef-segrow" data-seg="${i}" style="--i:${i};">
                        <div class="ef-segtop"><span class="ef-segname"><span class="ef-legsq" style="background:${cmTone[r.label] || '#7d8fbf'};"></span><span>${esc(r.label)}</span></span><span class="ef-segval">${compact(r.value)}<small>${cmPct(r.value, mixTotal)}%</small></span></div>
                        <div class="ef-segbar"><div style="width:${Math.max(r.value / max * 100, 1).toFixed(1)}%;background:${cmTone[r.label] || '#7d8fbf'};"></div></div>
                    </div>`).join('');
                    const highlight = idx => legend.querySelectorAll('.ef-segrow').forEach(el => el.classList.toggle('hl', Number(el.dataset.seg) === idx));
                    doughnut('cmStatus', mix, highlight, mix.map(r => cmTone[r.label] || '#7d8fbf'));
                    charts.cmStatus.options.plugins.tooltip.callbacks.label = ctx => ` ${ctx.label}: ${compact(ctx.parsed)} (${cmPct(ctx.parsed, mixTotal)}%)`;
                    charts.cmStatus.update('none');
                }
                const via = data.receivedVia || [];
                const viaEl = document.getElementById('cmVia');
                const viaMax = Math.max(...via.map(r => Number(r.value || 0)), 1);
                viaEl.style.display = via.length ? 'block' : 'none';
                viaEl.innerHTML = via.length ? '<div class="h">Received through</div>' + via.map(r => `<div class="r"><span title="${esc(r.label)}">${esc(r.label)}</span><i><b style="width:${Math.max(Number(r.value || 0) / viaMax * 100, 2).toFixed(1)}%"></b></i><em>${compact(r.value)}</em></div>`).join('') : '';

                // dealers / employees
                cmBoard('cmDealers', data.dealers || []);
                cmBoard('cmEmployees', data.employees || []);

                // office action
                const oa = data.officeActions || {};
                ['withAction', 'replacement', 'material', 'engineer'].forEach(k => countUp(document.querySelector(`[data-cm-oa="${k}"]`), oa[k] || 0, compact));
                document.querySelector('[data-cm-oa-t="withAction"]').innerHTML = received ? `<b>${cmPct(oa.withAction, received)}%</b> of complaints received` : 'On complaints received in the period';

                // oldest pending
                const old = data.oldestPending || [];
                const oldEl = document.getElementById('cmOldest');
                setVisible(document.querySelector('[data-empty="cmOldest"]'), !old.length);
                oldEl.style.display = old.length ? 'grid' : 'none';
                document.querySelector('[data-cm-old-sub]').textContent = Number(s.pendingNow) > old.length ? `Oldest ${old.length} of ${compact(s.pendingNow)} pending · any complaint date` : 'Pending complaints · oldest complaint date first';
                oldEl.innerHTML = old.map(r => {
                    const tag = r.url ? 'a' : 'div';
                    return `<${tag} class="ef-cmrow" style="--sc:${cmStatusTone[r.status] || '#ffb547'}"${r.url ? ` href="${esc(r.url)}"` : ''}>
                        <div class="t">${esc(r.number)}<em>${esc(r.status)}</em></div>
                        <div class="m">${esc([r.dealer, r.category].filter(Boolean).join(' · ') || '-')}</div>
                        <div class="m"><i class="ti ti-calendar"></i> ${esc(r.date)}${r.raisedBy ? ' · by ' + esc(r.raisedBy) : ''}</div>
                        <div class="age">${compact(r.ageDays)} day${r.ageDays === 1 ? '' : 's'}<small>pending</small></div>
                    </${tag}>`;
                }).join('');
            };
            // ---- Data loading: per tab+filter client cache, stale-response guard, background prefetch ----
            const renderers = { employees: renderEmployees, primary: renderPrimary, secondary: renderSecondary, productPrimary: renderProduct, product: renderProduct, complaints: renderComplaints };
            // Secondary Product / Primary Product share one panel: remember which tab drew it last
            const panelOf = (tab) => (document.querySelector(`.ef-tab[data-tab="${tab}"]`)?.dataset.panel) || tab;
            const panelShownBy = {};
            const CLIENT_TTL = 5 * 60 * 1000; // same as the server-side cache
            const dataCache = new Map(); // "tab|params" -> { at, promise }
            const renderedKey = {};      // tab -> "tab|params" currently drawn
            let loadSeq = 0;
            const cacheKey = (tab, qs = params()) => tab + '|' + qs;
            const getData = (tab, qs = params(), opts = {}) => {
                const key = cacheKey(tab, qs);
                const hit = dataCache.get(key);
                if (!opts.refresh && hit && Date.now() - hit.at < CLIENT_TTL) return hit.promise;
                const promise = fetchJson(urls[tab], qs, opts).catch(e => { if (dataCache.get(key)?.promise === promise) dataCache.delete(key); throw e; });
                dataCache.set(key, { at: Date.now(), promise });
                return promise;
            };
            // Background warm-up, one request at a time so it never competes with what the user is waiting for:
            //  1. the other tabs for the current filters (switching tab is instant)
            //  2. the open tab for the other preset periods MTD / YTD (switching period is instant)
            // A filter change aborts whatever warm-up is still running for the old filters.
            let prefetchCtl = null;
            const stopPrefetch = () => { if (prefetchCtl) { prefetchCtl.abort(); prefetchCtl = null; } };
            const prefetchOthers = () => {
                stopPrefetch();
                const ctl = prefetchCtl = ('AbortController' in window) ? new AbortController() : { signal: undefined, abort() {}, aborted: false };
                const snapshot = params();
                const active = state.activeTab;
                const jobs = Object.keys(renderers).filter(tab => tab !== active).map(tab => [tab, snapshot]);
                ['MTD', 'YTD'].filter(p => p !== state.filterType).forEach(p => jobs.push([active, paramsFor({ filterType: p })]));
                const run = async () => {
                    for (const [tab, qs] of jobs) {
                        if (prefetchCtl !== ctl || params() !== snapshot) return;
                        const hit = dataCache.get(cacheKey(tab, qs));
                        if (hit && Date.now() - hit.at < CLIENT_TTL) continue;
                        try { await getData(tab, qs, { signal: ctl.signal }); } catch (e) { /* shown when the tab is opened */ }
                    }
                };
                if (window.requestIdleCallback) window.requestIdleCallback(run, { timeout: 1500 }); else setTimeout(run, 300);
            };
            const load = async (force = false) => {
                const tab = state.activeTab;
                if (!renderers[tab]) return;
                const key = cacheKey(tab);
                if (force) dataCache.delete(key);
                if (force || !dataCache.has(key)) stopPrefetch(); // free the connection for the request the user waits on
                const seq = ++loadSeq; // invalidates any older in-flight load
                if (!force && state.loaded[tab] && renderedKey[tab] === key && panelShownBy[panelOf(tab)] === tab) {
                    setStatus('');
                    return;
                }
                setStatus('Loading dashboard data...');
                try {
                    const data = await getData(tab, params(), { refresh: force });
                    // user switched tab / filter while this was in flight: a newer load owns the screen
                    if (seq !== loadSeq || tab !== state.activeTab) return;
                    renderers[tab](data);
                    afterRender(tab);
                    panelShownBy[panelOf(tab)] = tab;
                    state.loaded[tab] = true;
                    renderedKey[tab] = key;
                    setStatus('');
                    prefetchOthers();
                } catch (e) {
                    if (e && e.name === 'AbortError') return; // a cancelled warm-up request, a newer load takes over
                    if (seq === loadSeq) setStatus(e.message || 'Unable to load dashboard data.', true);
                }
            };

            document.querySelectorAll('.ef-btn[data-filter]').forEach(btn => btn.addEventListener('click', () => {
                document.querySelectorAll('.ef-btn[data-filter]').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                state.filterType = btn.dataset.filter;
                document.getElementById('efCustomDates').style.display = state.filterType === 'CUSTOM' ? 'flex' : 'none';
                // financial-year picker belongs to YTD
                if (efFy) document.getElementById('efFyWrap').style.display = state.filterType === 'YTD' ? '' : 'none';
                if (state.filterType !== 'CUSTOM') {
                    resetLoaded();
                    load();
                }
            }));
            document.getElementById('efApply').addEventListener('click', () => {
                state.fromDate = document.getElementById('efFrom').value;
                state.toDate = document.getElementById('efTo').value;
                resetLoaded();
                load();
            });
            if (efFy) efFy.addEventListener('change', () => {
                state.fy = efFy.value;
                resetLoaded();
                load();
            });
            document.getElementById('efZone').addEventListener('change', () => {
                state.zoneId = document.getElementById('efZone').value;
                resetLoaded();
                load();
            });
            // Two-level tabs: main tab (Sales / Product / Employees) -> sub-tab (Secondary / Primary)
            const showTab = (tabName) => {
                document.querySelectorAll('.ef-panel').forEach(panel => panel.classList.remove('active'));
                state.activeTab = tabName;
                document.getElementById('ef-' + panelOf(tabName)).classList.add('active');
                if (renderers[tabName]) load();
            };
            document.querySelectorAll('.ef-mtab').forEach(mtab => mtab.addEventListener('click', () => {
                document.querySelectorAll('.ef-mtab').forEach(t => t.classList.toggle('active', t === mtab));
                document.querySelectorAll('.ef-subtabs').forEach(g => { g.hidden = g.dataset.group !== mtab.dataset.group; });
                const sub = document.querySelector(`.ef-subtabs[data-group="${mtab.dataset.group}"] .ef-tab.active`);
                showTab(sub ? sub.dataset.tab : mtab.dataset.tab);
            }));
            document.querySelectorAll('.ef-subtabs .ef-tab').forEach(tab => tab.addEventListener('click', () => {
                tab.parentElement.querySelectorAll('.ef-tab').forEach(t => t.classList.toggle('active', t === tab));
                showTab(tab.dataset.tab);
            }));

            // ================= Premium UI layer (visual only, no data logic) =================
            const mainTabsEl = document.getElementById('efMainTabs');
            const periodSegEl = document.getElementById('efPeriodSeg');
            // sliding "ink" pill behind the active main tab / period button
            const moveInk = (wrap, btn, instant) => {
                const ink = wrap && wrap.querySelector('.ef-ink');
                if (!ink || !btn || !btn.offsetWidth) return;
                if (instant) ink.style.transition = 'none';
                ink.style.width = btn.offsetWidth + 'px';
                ink.style.transform = `translateX(${btn.offsetLeft}px)`;
                wrap.classList.add('has-ink');
                if (instant) { void ink.offsetWidth; ink.style.transition = ''; }
            };
            const syncInks = (instant = false) => {
                moveInk(mainTabsEl, mainTabsEl.querySelector('.ef-mtab.active'), instant);
                moveInk(periodSegEl, periodSegEl.querySelector('.ef-btn.active'), instant);
            };
            syncInks(true);
            window.addEventListener('resize', () => syncInks(true));
            if (document.fonts && document.fonts.ready) document.fonts.ready.then(() => syncInks(true));
            periodSegEl.querySelectorAll('.ef-btn').forEach(b => b.addEventListener('click', () => syncInks()));

            // greeting by local time
            const hour = new Date().getHours();
            document.getElementById('efHello').textContent = hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening';
            document.getElementById('efToday').textContent = new Date().toLocaleDateString('en-IN', { weekday: 'long', day: 'numeric', month: 'short', year: 'numeric' });

            // scroll-in reveal: cards animate when they enter the viewport, replayed on tab switch
            const io = ('IntersectionObserver' in window && !reduceMotion)
                ? new IntersectionObserver(entries => entries.forEach(e => {
                    if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
                }), { threshold: 0.06, rootMargin: '0px 0px -30px 0px' })
                : null;
            if (!io) root.classList.add('no-io');
            const armReveals = (panel, replay = false) => {
                if (!io || !panel) return;
                panel.querySelectorAll('.ef-reveal').forEach(el => {
                    if (replay) el.classList.remove('in', 'done');
                    if (!el.classList.contains('in')) io.observe(el);
                });
            };
            root.addEventListener('animationend', (e) => {
                if (e.animationName === 'efUp' && e.target.classList.contains('ef-reveal')) e.target.classList.add('done');
            });

            // hero tiles that mirror a KPI elsewhere on the panel (follows its count-up animation)
            document.querySelectorAll('[data-mirror]').forEach(el => {
                const src = document.querySelector(el.dataset.mirror);
                if (!src) return;
                const copy = () => { el.textContent = src.textContent; };
                copy();
                new MutationObserver(copy).observe(src, { childList: true, characterData: true, subtree: true });
            });

            // hero sparkline drawn from the panel's own trend chart (decorative wave when there is no series)
            const sparkSources = { secondary: ['sTrend', 'sTarget'], primary: ['prTrend', 'prTarget'], employees: ['empVisits'], complaints: ['cmSpark'] };
            const smoothPath = (pts) => pts.reduce((d, p, i, a) => {
                if (!i) return `M${p[0]},${p[1]}`;
                const p0 = a[i - 2] || a[i - 1], p1 = a[i - 1], p2 = p, p3 = a[i + 1] || p;
                const c1 = [p1[0] + (p2[0] - p0[0]) / 6, p1[1] + (p2[1] - p0[1]) / 6];
                const c2 = [p2[0] - (p3[0] - p1[0]) / 6, p2[1] - (p3[1] - p1[1]) / 6];
                return d + ` C${c1[0].toFixed(1)},${c1[1].toFixed(1)} ${c2[0].toFixed(1)},${c2[1].toFixed(1)} ${p2[0].toFixed(1)},${p2[1].toFixed(1)}`;
            }, '');
            const playSpark = (svg) => { if (!svg || reduceMotion) return; svg.classList.remove('play'); void svg.getBoundingClientRect(); svg.classList.add('play'); };
            const drawSpark = (tab) => {
                const panel = document.getElementById('ef-' + panelOf(tab));
                const svg = panel && panel.querySelector('.ef-spark');
                if (!svg) return;
                let vals = null;
                for (const id of (sparkSources[tab] || [])) {
                    const ds = charts[id] && charts[id].data.datasets[0];
                    const d = ds ? ds.data.map(v => Number(v) || 0) : [];
                    if (d.length >= 2 && d.some(v => v > 0)) { vals = d; break; }
                }
                if (!vals) vals = [3, 4.2, 3.6, 5.1, 4.4, 6.2, 5.6, 7.4, 6.6, 8.2];
                const W = 600, H = 80, pad = 8;
                const max = Math.max(...vals), min = Math.min(...vals), range = (max - min) || 1;
                const pts = vals.map((v, i) => [i / (vals.length - 1) * W, H - pad - (v - min) / range * (H - pad * 2)]);
                const d = smoothPath(pts);
                const gid = 'efsg-' + panel.id;
                svg.innerHTML = `<defs><linearGradient id="${gid}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="currentColor" stop-opacity=".38"/><stop offset="1" stop-color="currentColor" stop-opacity="0"/></linearGradient></defs>`
                    + `<line x1="0" y1="${H / 2}" x2="${W}" y2="${H / 2}" stroke="rgba(255,255,255,.12)" stroke-dasharray="4 6" vector-effect="non-scaling-stroke"/>`
                    + `<path d="${d} L${W},${H} L0,${H} Z" fill="url(#${gid})"/>`
                    + `<path d="${d}" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" vector-effect="non-scaling-stroke"/>`;
                playSpark(svg);
            };

            const fmtTime = (d) => d.toLocaleTimeString('en-IN', { hour: 'numeric', minute: '2-digit' });
            const afterRender = (tab) => {
                document.getElementById('efUpdated').textContent = fmtTime(new Date());
                drawSpark(tab);
                armReveals(document.getElementById('ef-' + panelOf(tab)));
            };

            // replay entrance animations + move the ink whenever the visible tab changes
            document.querySelectorAll('.ef-mtab, .ef-subtabs .ef-tab').forEach(btn => btn.addEventListener('click', () => {
                syncInks();
                const panel = document.querySelector('.ef-panel.active');
                armReveals(panel, true);
                playSpark(panel && panel.querySelector('.ef-spark'));
            }));

            // manual refresh (bypasses the 2-minute client cache for the open tab)
            const refreshBtn = document.getElementById('efRefresh');
            refreshBtn.addEventListener('click', async () => {
                if (refreshBtn.classList.contains('spin')) return;
                refreshBtn.classList.add('spin');
                try { await load(true); } finally { refreshBtn.classList.remove('spin'); }
            });

            // soft spotlight that follows the cursor on cards
            root.addEventListener('pointermove', (e) => {
                const card = e.target.closest && e.target.closest('.ef-card');
                if (!card) return;
                const r = card.getBoundingClientRect();
                card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
                card.style.setProperty('--my', (e.clientY - r.top) + 'px');
            }, { passive: true });

            armReveals(document.querySelector('.ef-panel.active'));
            load();
        })();
    </script>
</x-app-layout>
