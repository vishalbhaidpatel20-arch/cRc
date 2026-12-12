<!doctype html>
{{--
  Public landing page (GET / for visitors who are not signed in; signed-in users go straight to their dashboard).
  cRc's own design (the user asked that it not copy another site): a split hero with a stack of ticket cards, the four
  ticket states as a path, a mixed-size feature grid, one issue followed through a day, the two roles side by side and
  a closing call to log in. The only way in is "Log in": there is no public sign-up.
  Standalone, no layout, no JavaScript: the animations are CSS only. Colours are the variables on :root.
--}}
@php
    $states = [
        ['Open', 'Raised on the contact, waiting for an owner.', '#1d6fc4'],
        ['In progress', 'An agent holds it and is working on it.', '#5B4BDB'],
        ['Waiting', 'Paused until the client or a colleague replies.', '#b26b00'],
        ['Resolved', 'Done for good. The history stays.', '#0b7a4b'],
    ];

    $day = [
        ['09:10', 'A client calls', 'Meera from Shah Textiles has not received an invoice. The agent opens a contact page and logs the call.'],
        ['09:14', 'It becomes a ticket', 'The company comes from the contact, so nothing is typed twice.'],
        ['09:20', 'Someone owns it', 'An admin assigns it, and the agent gets an alert.'],
        ['11:45', 'The reply goes out', 'A message template fills in the name, company and ticket number.'],
        ['12:05', 'Closed', 'The agent marks it resolved and the admin is told.'],
    ];
@endphp
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>cRc, Client Support Desk</title>
    <meta name="description" content="cRc keeps every client company, contact, ticket and conversation in one place, so your support team always knows who owns what.">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/crc-badge.svg') }}">
    <style>
        :root{
            --ink:#16143a;--text:#4a5568;--muted:#737d8c;--brand:#4b3fc7;--deep:#1F1A5C;--deeper:#120f3d;
            --tint:#ecebfb;--line:#e3e3f3;--paper:#faf9f6;--accent:#f0a23b;
            --serif:"Iowan Old Style","Palatino Linotype",Palatino,Georgia,"Times New Roman",serif;
            --sans:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;
        }
        *{box-sizing:border-box}
        html{scroll-behavior:smooth}
        body{margin:0;font-family:var(--sans);color:var(--text);background:var(--paper);line-height:1.6;-webkit-font-smoothing:antialiased}
        main{overflow-x:clip}
        a{color:inherit;text-decoration:none}
        h1,h2,h3{font-family:var(--serif);color:var(--ink);font-weight:500;letter-spacing:-.015em;line-height:1.15;margin:0}
        .wrap{width:min(1120px,100% - 2rem);margin-inline:auto}
        section{padding:5rem 0}
        h2{font-size:clamp(1.9rem,4vw,2.8rem);margin-bottom:.8rem}
        .intro{max-width:36rem;margin:0 0 2.6rem}
        .btn{display:inline-flex;align-items:center;justify-content:center;padding:.75rem 1.5rem;border:2px solid var(--ink);border-radius:10px;background:#fff;color:var(--ink);font-weight:700;font-size:.95rem;box-shadow:4px 4px 0 var(--ink);transition:transform .12s,box-shadow .12s}
        .btn:hover,.btn:focus-visible{transform:translate(2px,2px);box-shadow:2px 2px 0 var(--ink)}
        .btn.solid{background:var(--brand);color:#fff}

        /* Top bar and hero */
        .top{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:1.1rem 0}
        .brand{display:flex;align-items:center;gap:.6rem;font-family:var(--serif);font-size:1.6rem;font-weight:600;color:var(--ink)}
        .brand img{width:36px;height:36px}
        .hero{background-image:radial-gradient(#4b3fc724 1.5px,transparent 1.5px);background-size:22px 22px}
        .hero .grid{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,.9fr);gap:3rem;align-items:center;padding:3.5rem 0 5rem}
        .hero h1{font-size:clamp(2.5rem,5.6vw,4.3rem);margin-bottom:1.2rem}
        .hero h1 mark{background:linear-gradient(transparent 62%,#f0a23b80 62%);color:inherit}
        .hero p{font-size:1.15rem;max-width:32rem;margin:0 0 2rem}
        .cta{display:flex;gap:1rem;flex-wrap:wrap}
        .stack{display:grid;gap:1rem}
        .ticket{display:grid;grid-template-columns:8px minmax(0,1fr) auto;gap:1rem;align-items:center;padding:1rem 1.1rem 1rem 0;background:#fff;border:2px solid var(--ink);border-radius:14px;overflow:hidden}
        .ticket i{align-self:stretch;margin:-1rem 0;background:var(--c)}
        .ticket b{display:block;color:var(--ink)}
        .ticket small{color:var(--muted)}
        .ticket em{font-style:normal;font-size:.75rem;font-weight:700;color:var(--c);white-space:nowrap}
        .ticket:nth-child(even){margin-left:1.6rem}

        /* The four states */
        .path{background:var(--deeper);color:#c9c6ee}
        .path h2,.path h3{color:#fff}
        .path ol{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1.4rem;counter-reset:s}
        .path li{position:relative;padding-top:2.4rem;counter-increment:s}
        .path li::before{content:counter(s);position:absolute;top:0;left:0;width:1.7rem;height:1.7rem;border-radius:50%;background:var(--c);color:#fff;display:grid;place-items:center;font-size:.8rem;font-weight:700;box-shadow:0 0 0 4px #ffffff1f}
        .path li:not(:last-child)::after{content:"";position:absolute;top:.8rem;left:2.4rem;right:-.8rem;border-top:2px dashed #ffffff40}
        .path p{margin:.4rem 0 0;font-size:.93rem}

        /* Feature grid */
        .bento{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:1rem}
        .cell{grid-column:span 2;padding:1.6rem;border:1px solid var(--line);border-radius:18px;background:#fff}
        .cell h3{font-size:1.35rem;margin-bottom:.4rem}
        .cell p{margin:0;font-size:.95rem}
        .cell.wide{grid-column:span 4;background:var(--tint);border-color:transparent}
        .cell.dark{background:var(--brand);border-color:transparent;color:#e5e3ff}
        .cell.dark h3{color:#fff}
        .cell.warm{background:#fdf0dc;border-color:transparent}

        /* One day */
        .day{background:#fff;border-block:1px solid var(--line)}
        .day .grid{display:grid;grid-template-columns:minmax(0,.8fr) minmax(0,1.2fr);gap:3rem;align-items:start}
        .day .lead{position:sticky;top:2rem}
        .day ol{list-style:none;margin:0;padding:0}
        .day li{display:grid;grid-template-columns:4rem minmax(0,1fr);gap:1.4rem}
        .day time{font:700 .85rem ui-monospace,Consolas,monospace;color:var(--brand);padding-top:.2rem}
        .day li div{border-left:2px solid var(--line);padding:0 0 2rem 1.4rem;position:relative}
        .day li div::before{content:"";position:absolute;left:-7px;top:.4rem;width:12px;height:12px;border-radius:50%;background:var(--accent)}
        .day li:last-child div{padding-bottom:0}
        .day h3{font-size:1.25rem}
        .day p{margin:.3rem 0 0}

        /* Roles */
        .roles{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1.4rem}
        .role{padding:2rem;border:2px solid var(--ink);border-radius:18px;background:#fff;box-shadow:8px 8px 0 var(--tint)}
        .role h3{font-size:1.6rem;margin-bottom:1rem}
        .role ul{list-style:none;margin:0;padding:0;display:grid;gap:.6rem}
        .role li{display:flex;gap:.7rem}
        .role li::before{content:"✓";color:var(--brand);font-weight:800}

        /* Close */
        .final{text-align:center;background:var(--tint)}
        .final p{margin:0 0 1.8rem}
        footer{padding:2rem 0;font-size:.9rem;color:var(--muted)}
        footer .wrap{display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap}

        /* Motion. All of it is off for visitors who ask for reduced motion. */
        @media (prefers-reduced-motion:no-preference){
            /* On load: the hero comes in line by line, the highlight is drawn and the tickets arrive, then float */
            .top{animation:drop .6s both}
            .hero .grid>div:first-child>*{animation:rise .7s both}
            .hero .grid>div:first-child>p{animation-delay:.15s}
            .hero .grid>div:first-child>.cta{animation-delay:.3s}
            .hero h1 mark{background-repeat:no-repeat;animation:sweep .8s .7s ease-out both}
            .hero{animation:drift 24s linear infinite}
            .ticket{animation:arrive .7s var(--d,0s) both,bob 3.5s calc(var(--d,0s) + .7s) ease-in-out infinite alternate}
            .ticket:nth-child(2){--d:.18s}
            .ticket:nth-child(3){--d:.36s}
            .ticket:nth-child(4){--d:.54s}
            .ticket em::before{content:"";display:inline-block;width:7px;height:7px;margin-right:.4rem;border-radius:50%;background:var(--c);animation:pulse 1.8s ease-out infinite}

            /* A light runs along the ticket path */
            .path li:not(:last-child)::after{border:0;height:2px;background:linear-gradient(90deg,#ffffff40 40%,var(--accent) 50%,#ffffff40 60%) 100% 0/300% 100%;animation:run 3s linear infinite}

            /* Hover */
            .cell,.role{transition:transform .2s,box-shadow .2s}
            .cell:hover{transform:translateY(-6px);box-shadow:0 22px 34px -24px #1f1a5c88}
            .role:hover{transform:translate(-3px,-3px);box-shadow:12px 12px 0 var(--tint)}

            /* As the page scrolls. Browsers without scroll timelines simply show everything. */
            @supports (animation-timeline:view()){
                main h2,.intro,.path li,.cell,.day li,.final p,.final .btn{animation:rise linear both;animation-timeline:view();animation-range:entry 0% entry 90%}
                .path li:nth-child(2),.cell:nth-child(3n+2){animation-range:entry 15% entry 105%}
                .path li:nth-child(3),.cell:nth-child(3n){animation-range:entry 30% entry 120%}
                .path li:nth-child(4){animation-range:entry 45% entry 135%}
                .day .lead h2{animation:none}
                .role{animation:from-left linear both;animation-timeline:view();animation-range:entry 0% entry 70%}
                .role+.role{animation-name:from-right}
                .progress{position:fixed;inset:0 0 auto;height:4px;z-index:9;background:var(--accent);transform-origin:0 50%;animation:grow linear both;animation-timeline:scroll(root)}
            }
        }
        @keyframes rise{from{opacity:0;translate:0 34px}}
        @keyframes drop{from{opacity:0;translate:0 -20px}}
        @keyframes arrive{from{opacity:0;transform:translateX(40px)}}
        @keyframes bob{to{translate:0 -7px}}
        @keyframes sweep{from{background-size:0 100%}to{background-size:100% 100%}}
        @keyframes drift{to{background-position:220px 220px}}
        @keyframes pulse{from{box-shadow:0 0 0 0 var(--c)}to{box-shadow:0 0 0 8px transparent}}
        @keyframes run{to{background-position:0 0}}
        @keyframes from-left{from{opacity:0;translate:-60px 0}}
        @keyframes from-right{from{opacity:0;translate:60px 0}}
        @keyframes grow{from{scale:0 1}}

        @media (max-width:860px){
            .hero .grid,.day .grid,.roles{grid-template-columns:minmax(0,1fr)}
            .day .lead{position:static}
            .path ol{grid-template-columns:repeat(2,minmax(0,1fr))}
            .path li::after{display:none}
            .cell,.cell.wide{grid-column:span 6}
        }
        @media (max-width:520px){
            section{padding:3.5rem 0}
            .hero .grid{padding:2rem 0 3.5rem}
            .path ol{grid-template-columns:minmax(0,1fr)}
            .ticket:nth-child(even){margin-left:0}
            .day li{grid-template-columns:minmax(0,1fr);gap:.2rem}
            .role{padding:1.4rem}
        }
        @media (prefers-reduced-motion:reduce){
            html{scroll-behavior:auto}
            .btn{transition:none}
        }
    </style>
</head>
<body>

<div class="progress" aria-hidden="true"></div>

<header class="hero">
    <div class="wrap top">
        <a class="brand" href="{{ url('/') }}" aria-label="cRc home"><img src="{{ asset('images/crc-badge.svg') }}" alt="">cRc</a>
        <a class="btn" href="{{ route('login') }}">Log in</a>
    </div>

    <div class="wrap grid">
        <div>
            <h1>Every client conversation, <mark>with an owner.</mark></h1>
            <p>cRc is the support desk for your team: client companies, the people you talk to, their tickets and every call, mail and chat in one place.</p>
            <div class="cta">
                <a class="btn solid" href="{{ route('login') }}">Log in to the desk</a>
                <a class="btn" href="#day">Follow one ticket</a>
            </div>
        </div>
        <div class="stack" aria-hidden="true">
            <div class="ticket" style="--c:#1d6fc4"><i></i><span><b>Invoice not received</b><small>Meera Joshi · Shah Textiles</small></span><em>Open</em></div>
            <div class="ticket" style="--c:#5B4BDB"><i></i><span><b>Login fails on mobile</b><small>Karan Desai · Patel Logistics</small></span><em>In progress</em></div>
            <div class="ticket" style="--c:#b26b00"><i></i><span><b>Need a data export</b><small>Anita Rao · Rao &amp; Sons</small></span><em>Waiting</em></div>
            <div class="ticket" style="--c:#0b7a4b"><i></i><span><b>Update billing address</b><small>Vikram Shah · Shah Textiles</small></span><em>Resolved</em></div>
        </div>
    </div>
</header>

<main>
    <section class="path">
        <div class="wrap">
            <h2>Four states, one direction.</h2>
            <p class="intro">A ticket only moves forward, so what you see is what really happened.</p>
            <ol>
                @foreach ($states as [$name, $text, $colour])
                    <li style="--c:{{ $colour }}"><h3>{{ $name }}</h3><p>{{ $text }}</p></li>
                @endforeach
            </ol>
        </div>
    </section>

    <section id="features">
        <div class="wrap">
            <h2>What your team works with.</h2>
            <p class="intro">Everything is linked, so nobody has to search mail or ask around.</p>
            <div class="bento">
                <div class="cell wide"><h3>Companies and contacts</h3><p>Every client company and the people in it, with phone, email, best time to reach and the last time you spoke.</p></div>
                <div class="cell dark"><h3>Tickets</h3><p>One owner for each issue, with the full assignment history.</p></div>
                <div class="cell"><h3>Conversation log</h3><p>Saved once, never edited or deleted.</p></div>
                <div class="cell warm"><h3>Message templates</h3><p>Ready replies that fill in the details for you.</p></div>
                <div class="cell"><h3>Calendar</h3><p>Due dates and your private plans, with reminders.</p></div>
                <div class="cell wide"><h3>Dashboards</h3><p>Unassigned tickets, workload per agent and who needs help today, without reading every ticket.</p></div>
                <div class="cell"><h3>Search</h3><p>Find a company, contact or ticket from any page.</p></div>
            </div>
        </div>
    </section>

    <section class="day" id="day">
        <div class="wrap grid">
            <div class="lead">
                <h2>One issue, start to finish.</h2>
                <p>A sample morning on the desk. Names are made up.</p>
            </div>
            <ol>
                @foreach ($day as [$time, $title, $text])
                    <li><time>{{ $time }}</time><div><h3>{{ $title }}</h3><p>{{ $text }}</p></div></li>
                @endforeach
            </ol>
        </div>
    </section>

    <section>
        <div class="wrap">
            <h2>Two roles, clear limits.</h2>
            <p class="intro">People see the work that is theirs. Clients never log in.</p>
            <div class="roles">
                <div class="role">
                    <h3>Admins</h3>
                    <ul>
                        <li>Create agent accounts</li>
                        <li>Assign and reassign tickets</li>
                        <li>Watch workload and team progress</li>
                        <li>Manage message templates</li>
                    </ul>
                </div>
                <div class="role">
                    <h3>Agents</h3>
                    <ul>
                        <li>See the tickets assigned to them</li>
                        <li>See the companies and contacts behind those tickets</li>
                        <li>Log calls, mails and chats</li>
                        <li>Keep their own calendar plans</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section class="final">
        <div class="wrap">
            <h2>Pick up where the last call left off.</h2>
            <p>Log in with the account your admin created for you. There is no public sign-up.</p>
            <a class="btn solid" href="{{ route('login') }}">Log in</a>
        </div>
    </section>
</main>

<footer>
    <div class="wrap">
        <a class="brand" href="{{ url('/') }}"><img src="{{ asset('images/crc-badge.svg') }}" alt="">cRc</a>
        <span>Internal client support desk. Not open to the public.</span>
    </div>
</footer>

</body>
</html>
