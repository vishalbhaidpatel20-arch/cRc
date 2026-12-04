<!doctype html>
{{--
  Public landing page (GET / for visitors who are not signed in; signed-in users go straight to their dashboard).
  Modelled on the structure of the reference site the user recorded (sticky white navbar with a button, a problem
  statement, a how-it-works row, dark sections for managers and for the team, a numbered feature list, a stats strip),
  in the cRc colours. The only way in is "Log in": there is no public sign-up. Standalone, no layout, no JavaScript.
  Colours are the variables on :root, change them there.
--}}
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>cRc, Client Support Desk</title>
    <meta name="description" content="cRc keeps every client company, contact, ticket and conversation in one place, so your support team always knows who owns what.">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/crc-badge.svg') }}">
    <style>
        :root{
            --ink:#16143a;--text:#4a5568;--muted:#7b8794;--brand:#4b3fc7;--brand-2:#5B4BDB;--deep:#1F1A5C;--deeper:#120f3d;
            --tint:#ecebfb;--line:#e3e3f3;--bg:#f7f7fc;--white:#fff;--accent:#f0a23b;
            --serif:"Iowan Old Style","Palatino Linotype",Palatino,Georgia,"Times New Roman",serif;
            --sans:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;
        }
        *{box-sizing:border-box}
        html{scroll-behavior:smooth;scroll-padding-top:84px}
        body{margin:0;font-family:var(--sans);color:var(--text);background:var(--bg);line-height:1.6;-webkit-font-smoothing:antialiased}
        a{color:inherit;text-decoration:none}
        h1,h2,h3{font-family:var(--serif);color:var(--ink);font-weight:500;letter-spacing:-.015em;line-height:1.15;margin:0}
        .wrap{width:min(1120px,100% - 3rem);margin-inline:auto}

        /* Navbar */
        .nav{position:sticky;top:0;z-index:50;background:#ffffffee;backdrop-filter:blur(8px);border-bottom:1px solid var(--line)}
        .nav .wrap{display:flex;align-items:center;justify-content:space-between;gap:1rem;height:72px}
        .brand{display:flex;align-items:center;gap:.6rem;font-family:var(--serif);font-size:1.7rem;font-weight:600;color:var(--ink);letter-spacing:-.02em}
        .brand img{width:38px;height:38px;display:block}
        .brand i{color:var(--accent);font-style:normal}
        .links{display:flex;gap:2rem;font-size:.95rem;font-weight:500;color:#3b4252}
        .links a{padding:.3rem 0;border-bottom:2px solid transparent;transition:color .15s,border-color .15s}
        .links a:hover{color:var(--brand);border-color:var(--brand)}
        .btn{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;padding:.6rem 1.4rem;border-radius:999px;border:1.5px solid var(--brand);color:var(--brand);font-weight:600;font-size:.95rem;background:#fff;transition:background .15s,color .15s,transform .15s,box-shadow .15s}
        .btn:hover{background:var(--brand);color:#fff;transform:translateY(-1px);box-shadow:0 10px 22px -12px var(--brand)}
        .btn.solid{background:var(--brand);color:#fff}
        .btn.solid:hover{background:var(--deep);border-color:var(--deep)}
        .btn.big{padding:.85rem 1.9rem;font-size:1.02rem}
        .btn.light{background:#fff;color:var(--deep);border-color:#fff}
        .btn.light:hover{background:var(--tint);color:var(--deep)}

        /* Generic section pieces */
        section{padding:5.5rem 0}
        .eyebrow{display:inline-flex;align-items:center;gap:.5rem;padding:.35rem .9rem;border-radius:999px;background:var(--tint);color:var(--brand);font-size:.74rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase}
        .eyebrow::before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
        .center{text-align:center}
        .center h2{font-size:clamp(2rem,4.2vw,3rem);margin:1.1rem auto .9rem;max-width:28ch}
        .center .lead{max-width:44rem;margin:0 auto;font-size:1.12rem}
        .dark{background:radial-gradient(900px 400px at 15% 0,#34298f55,transparent 70%),linear-gradient(180deg,var(--deep),var(--deeper));color:#d3d1f3}
        .dark h2,.dark h3{color:#fff}
        .dark .eyebrow{background:#ffffff1a;color:#e5e3ff;border:1px solid #ffffff26}

        /* Hero */
        .hero{padding:5rem 0 4.5rem;background:radial-gradient(700px 380px at 85% 0,#5b4bdb22,transparent 70%),radial-gradient(600px 360px at 0 40%,#f0a23b14,transparent 70%)}
        .hero .grid{display:grid;grid-template-columns:minmax(0,1.05fr) minmax(0,1fr);gap:3.5rem;align-items:center}
        .hero h1{font-size:clamp(2.5rem,5.4vw,4.1rem);margin:1.2rem 0 1.2rem}
        .hero h1 em{font-style:italic;color:var(--brand)}
        .hero p.lead{font-size:1.2rem;max-width:34rem;margin:0 0 2rem}
        .cta{display:flex;gap:.8rem;flex-wrap:wrap;align-items:center}
        .cta small{color:var(--muted);flex-basis:100%;margin-top:.4rem}
        .mock{background:#fff;border:1px solid var(--line);border-radius:22px;box-shadow:0 40px 70px -40px #1f1a5c66;padding:1.1rem;transform:rotate(1.2deg)}
        .mock .bar{display:flex;gap:6px;margin-bottom:.9rem}
        .mock .bar i{width:10px;height:10px;border-radius:50%;background:#e3e3f3}
        .mock .row{display:grid;grid-template-columns:auto 1fr auto;gap:.8rem;align-items:center;padding:.7rem .6rem;border-radius:12px}
        .mock .row:nth-child(even){background:#f7f7fc}
        .mock .no{font:600 .75rem ui-monospace,Consolas,monospace;color:var(--muted)}
        .mock .t{font-weight:600;color:var(--ink);font-size:.93rem}
        .mock .t small{display:block;font-weight:400;color:var(--muted);font-size:.78rem}
        .pill{padding:.2rem .65rem;border-radius:999px;font-size:.72rem;font-weight:700}
        .pill.open{background:#e1efff;color:#1d6fc4}.pill.prog{background:#ece9ff;color:#5B4BDB}.pill.wait{background:#fff1d6;color:#b26b00}.pill.done{background:#e1f5ea;color:#0b7a4b}

        /* Problem */
        .problem .compare{display:grid;grid-template-columns:minmax(0,.7fr) auto minmax(0,2fr);gap:1.6rem;align-items:center;margin-top:3.2rem}
        .big-n{background:#fff;border:1px solid var(--line);border-radius:22px;padding:2.2rem 1.4rem;text-align:center;box-shadow:0 20px 40px -30px #1f1a5c44}
        .big-n b{display:block;font:500 4.2rem/1 var(--serif);color:var(--ink)}
        .big-n span{display:block;margin-top:.5rem}
        .arrow{font-size:1.6rem;color:var(--muted)}
        .cost{background:var(--brand);color:#e9e7ff;border-radius:22px;padding:2.2rem 2.4rem}
        .cost h3{color:#fff;font-size:1.5rem;margin-bottom:1.1rem}
        .cost h3 b{font:500 3.4rem/1 var(--serif);margin-right:.4rem;vertical-align:-.1em}
        .cost ul{margin:0;padding:0;list-style:none;display:grid;gap:.6rem}
        .cost li{display:flex;gap:.7rem}
        .cost li::before{content:"";flex:none;width:7px;height:7px;margin-top:.62rem;border-radius:50%;background:#ffffff80}
        .cost li.last{color:#fff;font-weight:700}

        /* Steps */
        .steps{display:grid;grid-template-columns:repeat(5,1fr);gap:1.2rem;margin-top:3.4rem;position:relative}
        .step{text-align:center;position:relative}
        .step:not(:last-child)::after{content:"";position:absolute;top:34px;left:calc(50% + 46px);right:calc(-50% + 46px);border-top:2px dotted #c9c6f0}
        .ico{width:68px;height:68px;border-radius:20px;background:var(--tint);color:var(--brand);display:grid;place-items:center;margin:0 auto 1.1rem}
        .ico svg{width:30px;height:30px}
        .step h3{font-size:1.2rem;margin-bottom:.4rem}
        .step p{margin:0;font-size:.93rem;color:var(--muted)}

        /* Managers */
        .cards3{display:grid;grid-template-columns:repeat(3,1fr);gap:1.2rem;margin-top:3.2rem}
        .card{border-radius:20px;padding:1.7rem;background:#ffffff0d;border:1px solid #ffffff1f}
        .card h3{font-size:1.35rem;margin-bottom:.5rem}
        .card p{margin:0;color:#c9c6ee}
        .card .tag{display:inline-block;margin-bottom:1rem;font-size:.72rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--accent)}

        /* Team on one screen */
        .split{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:4rem;align-items:center}
        .panel{background:linear-gradient(145deg,#fff,#efeefb);border:1px solid var(--line);border-radius:26px;padding:1.6rem;box-shadow:0 40px 70px -45px #1f1a5c77}
        .kpis{display:grid;grid-template-columns:repeat(3,1fr);gap:.7rem;margin-bottom:1rem}
        .kpi{background:#fff;border:1px solid var(--line);border-radius:14px;padding:.8rem .9rem;border-top:3px solid var(--c)}
        .kpi b{display:block;font:500 1.8rem/1.1 var(--serif);color:var(--c)}
        .kpi span{font-size:.76rem;color:var(--muted)}
        .load{display:grid;gap:.6rem}
        .load div{display:grid;grid-template-columns:7.5rem 1fr 2rem;gap:.7rem;align-items:center;font-size:.84rem;color:var(--ink);font-weight:600}
        .load i{height:8px;border-radius:4px;background:#e8e8f6;overflow:hidden;display:block}
        .load i u{display:block;height:100%;border-radius:4px;background:linear-gradient(90deg,var(--brand-2),#8b9cf4)}
        .split h2{font-size:clamp(1.9rem,3.6vw,2.7rem);margin-bottom:1rem}
        .checks{list-style:none;margin:1.5rem 0 0;padding:0;display:grid;gap:.7rem}
        .checks li{display:flex;gap:.7rem;align-items:flex-start}
        .checks li::before{content:"✓";color:var(--brand);font-weight:800}

        /* Feature list */
        .list{margin-top:3rem;background:#fff;border:1px solid var(--line);border-radius:22px;overflow:hidden;box-shadow:0 30px 60px -45px #1f1a5c55}
        .li{display:grid;grid-template-columns:3rem minmax(0,1.1fr) 9rem minmax(0,1.6fr);gap:1.2rem;align-items:center;padding:1.15rem 1.6rem;border-top:1px solid var(--line)}
        .li:first-child{border-top:0}
        .li .n{font:500 .78rem ui-monospace,Consolas,monospace;color:var(--muted)}
        .li h3{font-size:1.25rem}
        .li .who{font-size:.74rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#52606d}
        .soon{display:inline-block;margin-left:.45rem;padding:.12rem .55rem;border-radius:6px;background:var(--tint);color:var(--brand);font:700 .62rem var(--sans);letter-spacing:.08em;text-transform:uppercase;vertical-align:.2em}

        /* Team uses it */
        .cards2{display:grid;grid-template-columns:repeat(2,1fr);gap:1.2rem;margin-top:3rem;text-align:left}

        /* Stats */
        .stats{display:grid;grid-template-columns:repeat(6,1fr);margin-top:3rem;border:1px solid #ffffff26;border-radius:20px;overflow:hidden;background:#ffffff0d}
        .stat{padding:1.6rem 1.3rem;border-left:1px solid #ffffff1f}
        .stat:first-child{border-left:0}
        .stat b{display:block;font:500 2.4rem/1.1 var(--serif);color:#fff}
        .stat span{font-size:.72rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:#a9a6dc}

        /* Final call and footer */
        .final{text-align:center;background:linear-gradient(180deg,var(--tint),var(--bg))}
        .final h2{font-size:clamp(2rem,4vw,3rem);margin-bottom:1rem}
        footer{background:var(--deeper);color:#a9a6dc;padding:2.2rem 0;font-size:.9rem}
        footer .wrap{display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap}
        footer .brand{color:#fff;font-size:1.3rem}
        footer .brand img{width:30px;height:30px}
        footer a:hover{color:#fff}

        @media (max-width:980px){
            .links{display:none}
            .hero .grid,.split{grid-template-columns:1fr;gap:2.5rem}
            .mock{transform:none}
            .problem .compare{grid-template-columns:1fr}
            .arrow{text-align:center;transform:rotate(90deg)}
            .steps{grid-template-columns:1fr 1fr;row-gap:2rem}
            .step:not(:last-child)::after{display:none}
            .cards3,.cards2{grid-template-columns:1fr}
            .stats{grid-template-columns:repeat(2,1fr)}
            .stat:nth-child(odd){border-left:0}
            .stat:nth-child(n+3){border-top:1px solid #ffffff1f}
            .li{grid-template-columns:2.2rem 1fr;row-gap:.3rem}
            .li .who,.li p{grid-column:2}
        }
        @media (max-width:520px){
            section{padding:3.8rem 0}
            .steps{grid-template-columns:1fr}
            .brand{font-size:1.4rem}
            .btn{padding:.5rem 1.1rem}
            .kpis{grid-template-columns:1fr 1fr}
        }
        @media (prefers-reduced-motion:reduce){html{scroll-behavior:auto}.btn{transition:none}}
    </style>
</head>
<body>

<header class="nav">
    <div class="wrap">
        <a class="brand" href="{{ url('/') }}" aria-label="cRc home"><img src="{{ asset('images/crc-badge.svg') }}" alt="">cRc<i>.</i></a>
        <nav class="links" aria-label="Sections">
            <a href="#problem">The problem</a>
            <a href="#how">How it works</a>
            <a href="#managers">For managers</a>
            <a href="#features">Features</a>
            <a href="#security">Security</a>
        </nav>
        <a class="btn" href="{{ route('login') }}">Log in</a>
    </div>
</header>

<main>
    <section class="hero">
        <div class="wrap grid">
            <div>
                <span class="eyebrow">Client Support Desk</span>
                <h1>Every client conversation, <em>in one place.</em></h1>
                <p class="lead">cRc keeps your client companies, the people you talk to, their tickets and every call, mail and chat in one desk, so your team always knows who owns what.</p>
                <div class="cta">
                    <a class="btn solid big" href="{{ route('login') }}">Log in to the desk</a>
                    <a class="btn big" href="#how">See how it works</a>
                    <small>For the support team only. Clients never log in, and there is no public sign-up.</small>
                </div>
            </div>
            <div class="mock" aria-hidden="true">
                <div class="bar"><i></i><i></i><i></i></div>
                <div class="row"><span class="no">#1042</span><span class="t">Invoice not received<small>Meera Joshi · Shah Textiles</small></span><span class="pill open">Open</span></div>
                <div class="row"><span class="no">#1041</span><span class="t">Login fails on mobile<small>Karan Desai · Patel Logistics</small></span><span class="pill prog">In progress</span></div>
                <div class="row"><span class="no">#1038</span><span class="t">Need a data export<small>Anita Rao · Rao &amp; Sons</small></span><span class="pill wait">Waiting</span></div>
                <div class="row"><span class="no">#1035</span><span class="t">Update billing address<small>Vikram Shah · Shah Textiles</small></span><span class="pill done">Resolved</span></div>
            </div>
        </div>
    </section>

    <section class="problem" id="problem">
        <div class="wrap center">
            <span class="eyebrow">The problem</span>
            <h2>A 5-minute answer takes 20 minutes to find.</h2>
            <p class="lead">The reply is the easy part. Working out who the person is, what was said last time and who owns the issue is what eats the day. Your team does this again and again.</p>
            <div class="compare">
                <div class="big-n"><b>5</b><span>minutes</span><span style="color:var(--muted);font-size:.92rem">to write the actual reply</span></div>
                <div class="arrow" aria-hidden="true">→</div>
                <div class="cost" style="text-align:left">
                    <h3><b>20</b>minutes of hunting around first</h3>
                    <ul>
                        <li>Finding which company the person works for</li>
                        <li>Scrolling mail threads for the last conversation</li>
                        <li>Asking in chat who is handling the ticket</li>
                        <li>Typing the same reply you wrote last week</li>
                        <li class="last">...and still not being sure nothing was missed</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section id="how" style="background:#fff">
        <div class="wrap center">
            <span class="eyebrow">How it works</span>
            <h2>Nobody searches. Everything is already linked.</h2>
            <p class="lead">Open a contact and you see the company, every ticket and every conversation. Open a ticket and you see who holds it.</p>
            <div class="steps" style="text-align:left">
                <div class="step"><div class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="1"/><path d="M9 21v-4h6v4M8 7h.01M12 7h.01M16 7h.01M8 11h.01M12 11h.01M16 11h.01"/></svg></div><h3>Clients are tracked</h3><p>Each client company with its contacts, phone, email and best time to reach.</p></div>
                <div class="step"><div class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8a2 2 0 0 0 2-2h14a2 2 0 0 0 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 0-2 2H5a2 2 0 0 0-2-2v-2a2 2 0 0 0 0-4z"/><path d="M14 6v12" stroke-dasharray="2 2"/></svg></div><h3>Tickets are raised</h3><p>Every issue becomes a ticket linked to the contact and their company.</p></div>
                <div class="step"><div class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/></svg></div><h3>An admin assigns</h3><p>One person owns each ticket. The agent is told at once.</p></div>
                <div class="step"><div class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/></svg></div><h3>Talks are logged</h3><p>Calls, emails and chats are saved on the contact, ready from a template.</p></div>
                <div class="step"><div class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><path d="m8.3 12.3 2.6 2.6 4.8-5"/></svg></div><h3>Tickets get resolved</h3><p>Status only moves forward, so the history stays honest.</p></div>
            </div>
        </div>
    </section>

    <section class="dark" id="managers">
        <div class="wrap center">
            <span class="eyebrow">For managers</span>
            <h2>Know who needs help, and why.</h2>
            <p class="lead" style="color:#c9c6ee">Nobody has time to read every ticket. The dashboard shows you only what matters today.</p>
            <div class="cards3" style="text-align:left">
                <div class="card"><span class="tag">Queue</span><h3>Unassigned tickets</h3><p>New tickets wait in one list, most urgent first, with a one-click assign.</p></div>
                <div class="card"><span class="tag">Load</span><h3>Workload per agent</h3><p>See who is overloaded and who has room before you hand out the next ticket.</p></div>
                <div class="card"><span class="tag">Daily check</span><h3>Team progress</h3><p>Doing well, needs attention, not active: one card per agent, for a day or a week.</p></div>
            </div>
        </div>
    </section>

    <section>
        <div class="wrap split">
            <div class="panel" aria-hidden="true">
                <div class="kpis">
                    <div class="kpi" style="--c:#4b3fc7"><b>24</b><span>Open</span></div>
                    <div class="kpi" style="--c:#b26b00"><b>5</b><span>Unassigned</span></div>
                    <div class="kpi" style="--c:#c92a2a"><b>3</b><span>Overdue</span></div>
                </div>
                <div class="load">
                    <div>Agent A<i><u style="width:82%"></u></i>9</div>
                    <div>Agent B<i><u style="width:55%"></u></i>6</div>
                    <div>Agent C<i><u style="width:36%"></u></i>4</div>
                    <div>Agent D<i><u style="width:18%"></u></i>2</div>
                </div>
            </div>
            <div>
                <h2>Your whole team, on one screen.</h2>
                <p style="font-size:1.1rem;margin:0">Not a wall of numbers. A short list of what needs a decision, who holds it, and which conversation it came from, so you can act before the first meeting.</p>
                <ul class="checks">
                    <li>Only the things that need a decision from you</li>
                    <li>Every ticket links back to the conversation it came from</li>
                    <li>Agents see only the tickets assigned to them</li>
                </ul>
            </div>
        </div>
    </section>

    <section id="features" style="background:#fff">
        <div class="wrap">
            <div class="center">
                <span class="eyebrow">What is inside</span>
                <h2>Everything a support desk needs.</h2>
            </div>
            <div class="list">
                <div class="li"><span class="n">01</span><h3>Companies</h3><span class="who">Everyone</span><p style="margin:0">Client companies with city, industry and a logo, kept active or inactive, never deleted.</p></div>
                <div class="li"><span class="n">02</span><h3>Contacts</h3><span class="who">Everyone</span><p style="margin:0">The people you talk to, with call, email and WhatsApp one click away.</p></div>
                <div class="li"><span class="n">03</span><h3>Tickets</h3><span class="who">Admin assigns</span><p style="margin:0">Open, in progress, waiting, resolved, with a full assignment history.</p></div>
                <div class="li"><span class="n">04</span><h3>Conversation log</h3><span class="who">Always on</span><p style="margin:0">Every call, mail and chat is saved and can never be edited or deleted.</p></div>
                <div class="li"><span class="n">05</span><h3>Message templates</h3><span class="who">Admin manages</span><p style="margin:0">Ready replies that fill in the name, company and ticket number for you.</p></div>
                <div class="li"><span class="n">06</span><h3>Calendar and reminders</h3><span class="who">Everyone</span><p style="margin:0">Tickets by due date plus your own private plans, with reminders.</p></div>
                <div class="li"><span class="n">07</span><h3>Team progress</h3><span class="who">Admin only</span><p style="margin:0">A simple daily answer to "which agent is doing well?"</p></div>
                <div class="li"><span class="n">08</span><h3>CRM Desk <span class="soon">Coming soon</span></h3><span class="who">Sales team</span><p style="margin:0">Leads, deals, tasks and campaigns, kept separate from the support desk.</p></div>
            </div>
        </div>
    </section>

    <section class="dark" id="security">
        <div class="wrap center">
            <span class="eyebrow">Security</span>
            <h2>Built so people only see their own work.</h2>
            <p class="lead" style="color:#c9c6ee">Access follows the tickets an admin hands out. Anything else simply is not there for an agent.</p>
            <div class="cards2">
                <div class="card"><h3>No public sign-up</h3><p>Only admins create agent accounts. Clients never log in.</p></div>
                <div class="card"><h3>Agents see their own work</h3><p>Tickets, their companies and contacts. Reassign a ticket and the access moves with it.</p></div>
                <div class="card"><h3>History you can trust</h3><p>The conversation log is append-only, and agents are deactivated rather than erased.</p></div>
                <div class="card"><h3>Changes need approval</h3><p>An agent's profile changes wait for an admin to approve them.</p></div>
            </div>
            <div class="stats" style="text-align:left">
                <div class="stat"><b>2</b><span>Roles</span></div>
                <div class="stat"><b>4</b><span>Ticket states</span></div>
                <div class="stat"><b>0</b><span>Public sign-ups</span></div>
                <div class="stat"><b>1</b><span>Place for history</span></div>
                <div class="stat"><b>8</b><span>Desk tools</span></div>
                <div class="stat"><b>24/7</b><span>Reminders</span></div>
            </div>
        </div>
    </section>

    <section class="final">
        <div class="wrap">
            <h2>Ready to pick up where the last call left off?</h2>
            <p style="font-size:1.1rem;margin:0 0 1.8rem">Log in with the account your admin created for you.</p>
            <a class="btn solid big" href="{{ route('login') }}">Log in</a>
        </div>
    </section>
</main>

<footer>
    <div class="wrap">
        <a class="brand" href="{{ url('/') }}"><img src="{{ asset('images/crc-badge.svg') }}" alt="">cRc<i>.</i></a>
        <span>Internal client support desk. Not open to the public.</span>
        <a href="{{ route('login') }}">Log in</a>
    </div>
</footer>

</body>
</html>
