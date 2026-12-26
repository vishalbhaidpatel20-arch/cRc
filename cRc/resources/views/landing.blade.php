<!doctype html>
{{--
  Public preview of both desks. All examples are fictional. The workflow selector and motion use CSS only.
--}}
@php
    $workflows = [
        'tickets' => [
            ['Open', 'An agent records the issue against a client contact.', '#1d6fc4'],
            ['In progress', 'The assigned agent investigates and logs each reply.', '#5b4bdb'],
            ['Waiting', 'The agent needs an answer from the client or a colleague.', '#955900'],
            ['Resolved', 'The agent closes the ticket. The conversation stays on file.', '#0b7a4b'],
        ],
        'deals' => [
            ['Qualified', 'The sales team opens a deal for a promising opportunity.', '#1d6fc4'],
            ['Proposal', 'The owner shares an offer and schedules a call.', '#b92a5e'],
            ['Negotiation', 'The team discusses price, timing and terms with the client.', '#955900'],
            ['Won or lost', 'The owner records the outcome and a reason for any loss.', '#0b7a4b'],
        ],
    ];

    $day = [
        ['09:10', 'Support', '“Could you resend my invoice?”', 'Meera calls from Shah Textiles. The agent finds her contact, logs the call and opens a ticket.'],
        ['09:30', 'CRM', '“What would a year cost?”', 'Karan at Patel Logistics is considering an upgrade. The deal owner sends an annual proposal and schedules a call.'],
        ['10:15', 'Support', '“It’s on its way, Meera.”', 'The agent sends a fresh copy and links the reply to Meera’s ticket.'],
        ['11:00', 'CRM', '“Can we pay in two parts?”', 'Karan asks about payment terms. The owner moves the deal to negotiation and books a meeting.'],
        ['11:20', 'Support', '“Got it. Thank you!”', 'Meera confirms the invoice arrived. The agent marks the ticket resolved.'],
    ];
@endphp
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>cRc | Support Desk &amp; CRM Desk</title>
    <meta name="description" content="Manage client tickets and conversations in cRc Support Desk. Track leads, schedule follow-ups and manage deals in CRM Desk.">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/crc-badge.svg') }}">
    <style>
        :root{
            --ink:#16143a;--text:#4a5568;--muted:#5e687b;--brand:#4b3fc7;
            --tint:#ecebfb;--line:#e3e3f3;--paper:#faf9f6;--accent:#f0a23b;
            --pink:#b32559;--blush:#fce6ee;
            --serif:"Iowan Old Style","Palatino Linotype",Palatino,Georgia,"Times New Roman",serif;
            --sans:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;
        }
        *{box-sizing:border-box}
        html{scroll-behavior:smooth;font-size:clamp(100%,1.045vw,125%)}
        body{margin:0;font-family:var(--sans);color:var(--text);background:var(--paper);line-height:1.6;-webkit-font-smoothing:antialiased}
        main{overflow-x:clip}
        a{color:inherit;text-decoration:none}
        a:focus-visible,.path input:focus-visible+label{outline:3px solid var(--accent);outline-offset:5px}
        .icon{width:1.2em;height:1.2em;flex:none;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
        h1,h2,h3{font-family:var(--serif);color:var(--ink);font-weight:500;letter-spacing:-.015em;line-height:1.15;margin:0}
        .wrap{width:min(67.5rem,100% - 4rem);margin-inline:auto}
        section{padding:5rem 0}
        h2{font-size:clamp(1.9rem,4vw,2.8rem);margin-bottom:.8rem}
        .intro{max-width:36rem;margin:0 0 2.6rem}
        .btn{display:inline-flex;align-items:center;justify-content:center;gap:.65rem;padding:.6rem 1.25rem;border:2px solid var(--ink);border-radius:10px;background:#fff;color:var(--ink);font-weight:700;font-size:1rem;box-shadow:4px 4px 0 var(--ink);transition:transform .12s,box-shadow .12s}
        .btn:hover,.btn:focus-visible{transform:translate(2px,2px);box-shadow:2px 2px 0 var(--ink)}
        .btn.solid{background:var(--brand);color:#fff}

        /* Top bar and hero */
        .top{position:relative;display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:1rem 0}
        .top::after{content:"";position:absolute;inset:auto -50vw 0;border-bottom:1px solid #b7b3ab}
        .top .btn{font-size:.95rem;padding-block:.5rem;min-height:44px}
        .brand{display:flex;align-items:center;gap:.6rem;font-family:var(--serif);font-size:1.6rem;font-weight:600;color:var(--ink)}
        .brand img,.brand .logo{width:2.375rem;height:2.375rem}
        .top nav{display:flex;gap:2rem;color:var(--ink);font-size:.95rem;font-weight:600}
        .top nav a:hover{text-decoration:underline;text-decoration-color:var(--accent);text-underline-offset:.35em}
        .hero{
            overflow:clip;display:grid;grid-template-columns:minmax(0,1fr);
            background:#fffbf3 radial-gradient(#4b3fc724 1.5px,transparent 1.5px) 0 0/22px 22px;
            grid-template-rows:auto 1fr;min-height:min(100svh,50rem);
        }
        .hero .grid{
            display:grid;grid-template-columns:minmax(0,56fr) minmax(0,44fr);
            align-items:center;gap:2rem;padding:2.5rem 0 3.75rem;
        }
        .hero .grid>div:first-child{container-type:inline-size}
        .hero h1{font-size:9.4cqw;font-weight:700;line-height:1.09;letter-spacing:-.044em}
        .hero h1 span{display:block;font-size:1.2em}
        .hero h1 em{font-size:1.1em;color:#d52e72;font-style:italic}
        .hero p{color:#50506a;font-size:1.24rem;margin:1.55rem 0 1.9rem;text-wrap:balance}
        .cta{display:flex;gap:1.1rem;flex-wrap:wrap}
        .support{--desk:var(--brand);--soft:var(--tint)}
        .crm{--desk:var(--pink);--soft:var(--blush)}

        /* One em on the stage is one percent of its width, including the limbs and jumps. */
        .dance-stage{container-type:inline-size}
        .dance-floor{
            position:relative;display:grid;grid-template-columns:repeat(3,1fr);
            align-items:end;min-height:70em;font-size:1cqw;color:var(--ink);padding-inline:2em;
        }
        .dancer{position:relative;display:grid;justify-items:center;--delay:0s;--tilt:-5deg}
        .dancer-support{--height:24em;--paint:#7756ee;--base:#5a3bda}
        .dancer-customers{--height:35em;--paint:#ff91b8;--base:#fa6093;--delay:.48s;--tilt:5deg}
        .dancer-sales{--height:46em;--paint:#ffd452;--base:#ffb527;--delay:.96s;--tilt:-3.5deg}
        .dancer-name{margin-top:1rem;font:600 clamp(.75rem,2.8cqw,.98rem)/1.4 var(--sans)}
        .figure{position:relative;width:20em;height:calc(var(--height) + 8em);transform-origin:center bottom}
        .bar{
            position:relative;display:grid;justify-items:center;height:var(--height);
            border-radius:4.5em;background:linear-gradient(145deg,var(--paint) 20%,var(--base));
            box-shadow:inset 0 .45em .7em #ffffff30,inset 0 -.7em .6em #30174f0c;
        }
        .shadow{
            position:absolute;top:calc(var(--height) + 6.8em);width:22em;height:3.6em;border-radius:50%;
            background:radial-gradient(ellipse,#36205238,transparent 72%);filter:blur(.45em);
        }
        .arm,.leg{position:absolute;transform-origin:0 0}
        .arm{left:calc(100% - 1em);top:48%;width:8em;height:6em;font-size:.9em;--reach:5deg;transform:rotate(var(--reach))}
        .arm.left{left:1em;scale:-1 1}
        .arm::before{
            content:"";position:absolute;bottom:calc(100% - .6em);width:100%;height:100%;
            border:1.15em solid;border-width:0 1.15em 1.15em 0;border-bottom-right-radius:100%;box-sizing:border-box;
        }
        .arm::after{
            content:"";position:absolute;top:-7.6em;left:5.95em;width:3em;height:3.6em;
            background:currentColor;border-radius:55% 55% 45% 45%;rotate:16deg;
            box-shadow:-1.3em .65em 0 -.85em currentColor;
        }
        .dancer-support .arm.left,.dancer-sales .arm.right{--reach:0deg}
        .dancer-support .arm.right{scale:1 -1;--reach:-10deg}
        .dancer-customers .arm{top:40%}
        .dancer-customers .arm.left{--reach:-4deg}
        .dancer-sales .arm.left{scale:-1 -1;top:67%;--reach:-12deg}
        .dancer-sales .arm.right{top:40%}
        .leg{
            left:62%;bottom:.6em;width:1.25em;height:9em;border-radius:1em;
            background:currentColor;--kick:-8deg;--step:-34deg;transform:rotate(var(--kick));
        }
        .leg.left{left:38%;scale:-1 1;--kick:-5deg;--step:-3deg}
        .leg::after{
            content:"";position:absolute;bottom:-.7em;left:-.45em;width:4.5em;height:2.3em;
            background:currentColor;border-radius:55% 90% 32% 38%;rotate:8deg;
        }

        /* The eyes, smile and chart symbols are drawn entirely in CSS. */
        .face{position:absolute;top:4.3em;width:8em;height:6em}
        .face::before{
            content:"";position:absolute;left:.65em;width:1.4em;height:2.4em;
            background:currentColor;border-radius:50%;box-shadow:5.3em 0 currentColor;
        }
        .face::after{
            content:"";position:absolute;bottom:0;left:22%;width:56%;height:2.3em;
            border:.76em solid;border-top:0;border-radius:0 0 5em 5em;box-sizing:border-box;
        }
        .dancer-customers .face{font-size:1.35em;top:8em}
        .dancer-customers .face::after{left:14%;width:72%;height:2.8em}
        .dancer-customers .symbol{
            position:absolute;top:15.3em;left:2em;width:2.65em;height:1.75em;
            border-radius:50%;background:#ed467a;box-shadow:13.35em 0 #ed467a;
        }
        .dancer-support .symbol{
            position:absolute;bottom:6.5em;width:8.1em;height:4.5em;
            border:1.65em solid #fff;border-width:0 0 1.65em 1.65em;border-radius:.45em;rotate:-45deg;
        }
        .dancer-sales .face{top:7em}
        .dancer-sales .symbol{
            position:absolute;bottom:12em;width:11.5em;height:10em;background:currentColor;
            clip-path:polygon(0 82%,35% 41%,53% 60%,78% 27%,60% 27%,60% 10%,100% 10%,100% 56%,86% 56%,86% 42%,54% 83%,36% 64%,10% 95%);
        }
        .spark{
            position:absolute;width:4.2em;aspect-ratio:1.1/1.4;background:#ffb928;
            clip-path:polygon(50% 0,61% 31%,69% 41%,100% 50%,69% 59%,61% 69%,50% 100%,39% 69%,31% 59%,0 50%,31% 41%,39% 31%);
        }
        .spark.one{top:23%;left:8%}
        .spark.two{top:7%;left:32%;background:#eb5d95;--delay:-1.4s;width:3em}
        .spark.three{top:8%;left:61%;background:#8465ef;--delay:-.8s;width:3.5em}
        .spark.four{top:10%;right:0;--delay:-.4s;width:3em}

        /* Stagger the same beat for the body, limbs and shadow of each dancer. */
        @media (prefers-reduced-motion:no-preference){
            .figure,.shadow,.arm,.leg,.face::before,.spark{
                animation:var(--move) var(--beat,3.2s) ease-in-out var(--delay,0s) infinite;
            }
            .figure{--move:bounce}
            .shadow{--move:ground}
            .arm{--move:swing}
            .leg{--move:step}
            .face::before{--move:blink}
            .spark{--move:twinkle;--beat:2.1s}
        }
        @keyframes bounce{
            0%,32%,64%,100%{transform:none}
            6%{transform:scale(1.06,.9)}
            11%{transform:translateY(-5em) rotate(var(--tilt)) scale(.95,1.08)}
            16%{transform:translateY(-8em) rotate(var(--tilt))}
            23%{transform:scale(1.07,.91)}
            27%{transform:scale(.98,1.035)}
            47%,81%{transform:rotate(calc(var(--tilt) * -.5)) scale(1.02,.97)}
        }
        @keyframes ground{
            0%,32%,100%{transform:none}
            6%,23%{transform:scaleX(1.12)}
            16%{transform:scale(.58,.68);opacity:.45}
        }
        @keyframes swing{
            0%,33%,100%{transform:rotate(var(--reach))}
            6%{transform:rotate(calc(var(--reach) + 18deg))}
            15%{transform:rotate(calc(var(--reach) - 15deg))}
            26%{transform:rotate(calc(var(--reach) + 11deg))}
            48%,82%{transform:rotate(calc(var(--reach) - 12deg))}
            65%{transform:rotate(calc(var(--reach) + 10deg))}
        }
        @keyframes step{
            0%,6%,25%,38%,64%,100%{transform:rotate(var(--kick))}
            15%{transform:rotate(-35deg)}
            19%{transform:rotate(-23deg)}
            50%{transform:rotate(var(--step))}
        }
        @keyframes blink{0%,53%,59%,100%{scale:1}56%{scale:1 .08}}
        @keyframes twinkle{0%,100%{scale:.72;opacity:.5}50%{scale:1;rotate:18deg;opacity:1}}

        /* Ticket and deal workflows */
        .path{position:relative;background-color:var(--blush);padding:3.8rem 0;--connector:#e6adc3}
        .path:has(#show-tickets:checked){background-color:var(--tint);--connector:#c0bce5}
        .path .wrap{position:relative}
        .path::before{
            content:"";position:absolute;inset:-9px 0 auto;height:10px;
            background-color:inherit;mask:radial-gradient(circle at 50% 0,transparent 7px,#000 7.7px) 50% 0/24px 100%;
        }
        .path .wrap{display:grid;grid-template-columns:1fr auto auto;align-items:center;row-gap:2.5rem}
        .path h2{margin:0}
        .path h3{font-size:1.4rem}
        .path input{position:absolute;width:1px;height:1px;clip-path:inset(50%)}
        .path label{display:flex;gap:.55rem;align-items:center;justify-content:center;min-height:46px;padding:.6rem 1.1rem;border:1px solid var(--connector);background:#fff;font-weight:650;font-size:.9rem;cursor:pointer}
        .desk-messenger{
            position:absolute;z-index:5;width:44px;height:52px;opacity:0;pointer-events:none;
            transform:translate(-50%,calc(-100% - 3px));filter:drop-shadow(0 3px 2px #16143a26);
        }
        .desk-messenger svg{display:block;width:100%;height:100%;overflow:visible}
        .desk-messenger.is-active{opacity:1}
        .desk-messenger.is-traveling{transition:left .68s cubic-bezier(.45,.05,.25,1),top .68s cubic-bezier(.45,.05,.25,1)}
        .desk-messenger.is-traveling .messenger-run{transform-origin:22px 48px;animation:messenger-run .14s ease-in-out infinite alternate}
        .desk-messenger.is-traveling .messenger-leg-left{transform-origin:18px 38px;animation:messenger-leg-left .28s ease-in-out infinite alternate}
        .desk-messenger.is-traveling .messenger-leg-right{transform-origin:26px 38px;animation:messenger-leg-right .28s ease-in-out infinite alternate}
        .desk-messenger.is-traveling .messenger-arm{transform-origin:22px 25px;animation:messenger-arm .28s ease-in-out infinite alternate}
        .desk-messenger.is-pressing .messenger-arm{transform-origin:22px 25px;animation:messenger-tap .18s ease-in-out 2 alternate}
        .path label:first-of-type{border-radius:10px 0 0 10px}
        .path label:last-of-type{border-radius:0 10px 10px 0}
        .path label:hover{color:var(--desk);border-color:var(--desk)}
        .path label.is-pressed{transform:translateY(2px) scale(.97);box-shadow:0 2px 0 var(--desk)}
        .path input:checked+label{background:var(--desk);color:#fff;border-color:var(--desk)}
        .path ol{display:grid;grid-area:2/1/3/-1;visibility:hidden;opacity:0;list-style:none;margin:0;padding:0;grid-template-columns:repeat(4,minmax(0,1fr));gap:1.6rem;counter-reset:step}
        #show-tickets:checked~#tickets,#show-deals:checked~#deals{visibility:visible;opacity:1;transform:none}
        .path li{position:relative;padding-top:2.8rem;counter-increment:step}
        .path li::before{content:counter(step);position:absolute;top:0;left:0;width:1.9rem;height:1.9rem;border-radius:50%;background:var(--c);color:#fff;display:grid;place-items:center;font-size:.85rem;font-weight:700;box-shadow:0 0 0 4px #ffffffa0}
        .path li:not(:last-child)::after{content:"";position:absolute;top:.9rem;left:2.8rem;right:-.7rem;border-top:2px dashed var(--connector)}
        .path p{margin:.4rem 0 0;font-size:.93rem}

        /* The two desks, laid out as letters with a stamp in the corner. */
        .desks{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:2rem}
        .letter{
            padding:clamp(1.4rem,3vw,2.4rem);border:1px solid var(--line);border-radius:6px;
            scroll-margin-top:2rem;background:linear-gradient(155deg,var(--soft),#fff 55%);
            box-shadow:0 4px #fff,0 5px var(--line),0 9px #fff,0 10px var(--line);
        }
        .letter:target{border-color:var(--desk)}
        .letter header{display:flex;gap:1rem;justify-content:space-between;align-items:center}
        .letter h2{font-size:clamp(2rem,3vw,2.55rem);margin:0}
        .stamp{
            display:grid;place-items:center;width:4rem;aspect-ratio:1;rotate:9deg;
            background:var(--desk);color:#fff;flex:none;
            mask:linear-gradient(#000 0 0) center/calc(100% - 8px) calc(100% - 8px) no-repeat,
                 radial-gradient(circle at center,transparent 2.5px,#000 3px) -4px -4px/8px 8px;
        }
        .stamp .icon{width:1.85rem;height:1.85rem}
        .letter p{margin:.6rem 0 1.5rem}
        .letter dl{margin:0}
        .letter dt{padding-top:.85rem;border-top:1px dashed #16143a33;font-weight:700;color:var(--desk)}
        .letter dd{margin:.15rem 0 1rem;font-size:.95rem}
        .letter dd:last-child{margin:0}

        /* One day */
        .day{background:#fff;border-block:1px solid var(--line)}
        .day .grid{display:grid;grid-template-columns:minmax(0,.8fr) minmax(0,1.2fr);gap:3rem;align-items:start}
        .day .lead{position:sticky;top:2rem}
        .day ol{list-style:none;margin:0;padding:0}
        .day li{display:grid;grid-template-columns:5rem minmax(0,1fr);gap:1.4rem}
        .day time{display:block;font:700 .9rem ui-monospace,Consolas,monospace;padding-top:.2rem}
        .day li span{font-size:.8rem;font-weight:700;color:var(--desk)}
        .day li div{border-left:2px solid var(--line);padding:0 0 2rem 1.4rem;position:relative}
        .day li div::before{content:"";position:absolute;left:-7px;top:.4rem;width:12px;height:12px;border-radius:50%;background:var(--desk);box-shadow:0 0 0 5px var(--soft)}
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
        .final em{color:var(--brand)}
        .final p{margin:0 0 1.8rem}
        footer{padding:2rem 0;font-size:.9rem;color:var(--muted)}
        footer .wrap{display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap}

        /* Motion. All of it is off for visitors who ask for reduced motion. */
        @media (prefers-reduced-motion:no-preference){
            .hero{animation:drift 24s linear infinite}
            .top{animation:drop .6s both}
            .logo-dance .ld{transform-box:fill-box;transform-origin:50% 100%;animation:hop 6s ease-in-out infinite}
            .logo-dance .ld-2{animation-delay:.12s}
            .logo-dance .ld-3{animation-delay:.24s}
            .logo-dance .ld-4{animation-delay:.36s}
            .brand:hover .ld{animation-duration:1.5s}
            .path{transition:background-color .65s ease}
            .path ol{transform:translateX(min(4vw,48px));transition:opacity .25s,transform .45s ease,visibility .45s}
            .path #deals{transform:translateX(max(-4vw,-48px))}
            .path input:checked+label{transition:background-color .35s}
            #show-tickets:checked~#tickets,#show-deals:checked~#deals{transition-delay:.25s,.25s,0s}
            .path li:not(:last-child)::after{border:0;height:2px;background:linear-gradient(90deg,var(--connector) 40%,var(--accent) 50%,var(--connector) 60%) 100% 0/300% 100%;animation:run 4s linear infinite}
            .path li:nth-child(2)::after{animation-delay:.8s}
            .path li:nth-child(3)::after{animation-delay:1.6s}

            /* Hover */
            .letter,.stamp,.role{transition:transform .3s,box-shadow .2s}
            .letter{--beat:0s}
            .letter.crm{--beat:-4s}
            .letter:hover{transform:translateY(-5px)}
            .stamp{animation:stamp-bounce 8s ease-in-out var(--beat) infinite}
            .letter:hover .stamp{transform:rotate(-14deg) translateY(-4px)}
            .letter dt{position:relative;--row:0s}
            .letter dt:nth-of-type(2){--row:1.1s}
            .letter dt:nth-of-type(3){--row:2.2s}
            .letter dt::before{
                content:"";position:absolute;top:-2px;left:0;width:22%;height:3px;border-radius:2px;
                background:linear-gradient(90deg,transparent,var(--desk));opacity:0;
                animation:trace-line 8s ease-in-out calc(var(--beat) + var(--row)) infinite;
            }
            .role:hover{transform:translate(-3px,-3px);box-shadow:12px 12px 0 var(--tint)}

            /* As the page scrolls. Browsers without scroll timelines simply show everything. */
            @supports (animation-timeline:view()){
                .letter,.day li,.final h2,.final p,.final .btn{animation:rise linear both;animation-timeline:view();animation-range:entry 0% entry 55%}
                .letter:target{animation:none}
                .role{animation:from-left linear both;animation-timeline:view();animation-range:entry 0% entry 55%}
                .role+.role{animation-name:from-right}
                .progress{position:fixed;inset:0 0 auto;height:4px;z-index:9;background:var(--accent);transform-origin:0 50%;animation:grow linear both;animation-timeline:scroll(root)}
            }
        }
        @keyframes stamp-bounce{
            0%,13%,100%{translate:0 0;rotate:9deg}
            5%{translate:0 -9px;rotate:-6deg}
            9%{translate:0 1px;rotate:13deg}
        }
        @keyframes trace-line{
            0%{transform:translateX(0);opacity:0}
            4%,12%{opacity:.65}
            17%,100%{transform:translateX(354%);opacity:0}
        }
        @keyframes rise{from{opacity:0;translate:0 34px}}
        @keyframes drift{to{background-position:220px 220px}}
        @keyframes drop{from{opacity:0;translate:0 -20px}}
        @keyframes hop{5%{transform:translateY(-20px) rotate(-10deg)}10%{transform:scale(1.05,.95)}15%,100%{transform:none}}
        @keyframes run{to{background-position:0 0}}
        @keyframes from-left{from{opacity:0;translate:-60px 0}}
        @keyframes from-right{from{opacity:0;translate:60px 0}}
        @keyframes grow{from{scale:0 1}}
        @keyframes messenger-run{from{transform:translateY(0) rotate(-2deg)}to{transform:translateY(-3px) rotate(2deg)}}
        @keyframes messenger-leg-left{from{transform:rotate(18deg)}to{transform:rotate(-18deg)}}
        @keyframes messenger-leg-right{from{transform:rotate(-18deg)}to{transform:rotate(18deg)}}
        @keyframes messenger-arm{from{transform:rotate(-12deg)}to{transform:rotate(12deg)}}
        @keyframes messenger-tap{from{transform:rotate(-8deg)}to{transform:rotate(42deg)}}

        @media (max-width:1000px){
            .hero .grid{gap:1.5rem}
            .cta .btn{padding:.7rem .9rem;font-size:.9rem}
        }
        @media (max-width:860px){
            .wrap{width:calc(100% - 2rem)}
            .hero .grid,.day .grid,.roles,.desks{grid-template-columns:minmax(0,1fr)}
            .hero .grid{align-content:center;padding:1.75rem 0 3rem;gap:2.5rem;justify-items:center}
            .hero .grid>div:first-child{width:min(100%,37rem);text-align:center}
            .hero p{font-size:1.1rem}
            .cta{justify-content:center}
            .dance-stage{width:min(82%,25rem)}
            .path .wrap{grid-template-columns:repeat(2,auto);justify-content:center;row-gap:1.5rem}
            .path h2{grid-column:1/-1;text-align:center}
            .path label{width:10rem;max-width:100%}
            .path label:first-of-type{justify-self:end}
            .path ol{grid-row:3;grid-template-columns:repeat(2,minmax(0,1fr));margin-top:.75rem}
            .path li::after{display:none}
            .day .lead{position:static}
            .desks{gap:2rem}
        }
        @media (max-width:640px){
            .top{gap:.6rem}
            .top nav{gap:1rem;font-size:.875rem}
            .top nav a{display:flex;align-items:center;min-height:44px}
            .btn,.top .btn{padding:.65rem 1rem;font-size:.9rem}
        }
        @media (max-width:520px){
            section{padding:3.5rem 0}
            .hero p{margin-block:1rem 1.25rem;font-size:1rem}
            .letter{padding:1.1rem}
            .letter h2{font-size:1.75rem}
            .stamp{width:3rem}
            .stamp .icon{width:1.5rem;height:1.5rem}
            .path .wrap{grid-template-columns:repeat(2,minmax(0,1fr))}
            .path label{padding:.5rem;gap:.4rem;font-size:.85rem}
            .path ol{grid-template-columns:minmax(0,1fr)}
            .path li{padding:0 0 0 3rem}
            .day li{grid-template-columns:4rem minmax(0,1fr);gap:.8rem}
            .day li div{padding-left:1rem}
            .role{padding:1.4rem}
        }
        @media (max-width:390px){
            .top .brand span{display:none}
            .cta .btn{width:100%}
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
        <a class="brand" href="{{ url('/') }}" aria-label="cRc home">
            @include('partials.logo', ['decorative' => true])
            <span>cRc</span>
        </a>
        <nav aria-label="On this page">
            <a href="#about-us">About Us</a>
            <a href="#features">Services</a>
        </nav>
        <a class="btn" href="{{ route('login') }}">Log in <span aria-hidden="true">&rarr;</span></a>
    </div>

    <div class="wrap grid">
        <div>
            <h1><span>Let your business</span> <em>dance</em> to its own rhythm.</h1>
            <p>Happier customers. Smarter sales. Less chaos.</p>
            <div class="cta">
                <a class="btn solid" href="{{ route('login') }}">Log in to cRc <span aria-hidden="true">&rarr;</span></a>
                <a class="btn" href="#workflows">Explore both desks <span aria-hidden="true">&darr;</span></a>
            </div>
        </div>
        <div class="dance-stage">
            <div class="dance-floor" role="img" aria-label="Support, Customers and Sales dancing as a rising bar chart">
                @foreach (['Support', 'Customers', 'Sales'] as $character)
                    <div class="dancer dancer-{{ strtolower($character) }}">
                        <span class="shadow"></span>
                        <div class="figure">
                            <span class="arm left"></span>
                            <span class="arm right"></span>
                            <span class="leg left"></span>
                            <span class="leg right"></span>
                            <div class="bar">
                                <span class="face"></span>
                                <span class="symbol"></span>
                            </div>
                        </div>
                        <span class="dancer-name">{{ $character }}</span>
                    </div>
                @endforeach
                <span class="spark one"></span>
                <span class="spark two"></span>
                <span class="spark three"></span>
                <span class="spark four"></span>
            </div>
        </div>
    </div>
</header>

<main>
    <section class="path" id="workflows" aria-labelledby="flow-title">
        <div class="wrap">
            <h2 id="flow-title">Where does a message go?</h2>
            <input type="radio" name="workflow" id="show-deals" aria-controls="deals" checked>
            <label class="crm" for="show-deals" id="deals-label">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 17 6-6 4 4 8-8M15 7h6v6"/></svg>
                CRM Desk
            </label>
            <input type="radio" name="workflow" id="show-tickets" aria-controls="tickets">
            <label class="support" for="show-tickets" id="tickets-label">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18v5a2 2 0 0 0 0 4v5H3v-5a2 2 0 0 0 0-4zM14 5v2m0 4v2m0 4v2"/></svg>
                Support Desk
            </label>
            <span class="desk-messenger" aria-hidden="true">
                <svg viewBox="0 0 44 52">
                    <g class="messenger-run">
                        <circle cx="22" cy="12" r="8" fill="#fff9ed" stroke="#16143a" stroke-width="2"/>
                        <circle cx="19" cy="11" r="1" fill="#16143a"/>
                        <circle cx="25" cy="11" r="1" fill="#16143a"/>
                        <path d="M19 15c2 2 4 2 6 0" fill="none" stroke="#16143a" stroke-width="1.5" stroke-linecap="round"/>
                        <path d="M16 22c0-3 12-3 12 0v16H16z" fill="#f0a23b" stroke="#16143a" stroke-width="2"/>
                        <path d="M18 24c2 2 6 2 8 0" fill="#fff" opacity=".7"/>
                        <g class="messenger-arm">
                            <path d="M16 25c-5 2-6 8-3 10" fill="none" stroke="#16143a" stroke-width="3" stroke-linecap="round"/>
                            <circle cx="12.5" cy="35" r="2" fill="#fff9ed" stroke="#16143a" stroke-width="1.5"/>
                        </g>
                        <g class="messenger-arm">
                            <path d="M28 25c5 2 6 8 3 10" fill="none" stroke="#16143a" stroke-width="3" stroke-linecap="round"/>
                            <circle cx="31.5" cy="35" r="2" fill="#fff9ed" stroke="#16143a" stroke-width="1.5"/>
                        </g>
                        <g class="messenger-leg-left">
                            <path d="M18 38v9" stroke="#16143a" stroke-width="3.5" stroke-linecap="round"/>
                            <path d="M18 47h-5" stroke="#16143a" stroke-width="3.5" stroke-linecap="round"/>
                        </g>
                        <g class="messenger-leg-right">
                            <path d="M26 38v9" stroke="#16143a" stroke-width="3.5" stroke-linecap="round"/>
                            <path d="M26 47h5" stroke="#16143a" stroke-width="3.5" stroke-linecap="round"/>
                        </g>
                    </g>
                </svg>
            </span>
            @foreach ($workflows as $workflow => $steps)
                <ol id="{{ $workflow }}" aria-labelledby="{{ $workflow }}-label">
                    @foreach ($steps as [$name, $text, $colour])
                        <li style="--c:{{ $colour }}"><h3>{{ $name }}</h3><p>{{ $text }}</p></li>
                    @endforeach
                </ol>
            @endforeach
        </div>
    </section>

    <script>
        (() => {
            const section = document.getElementById('workflows');
            const motion = matchMedia('(prefers-reduced-motion: no-preference)');
            const wrap = section.querySelector('.wrap');
            const messenger = section.querySelector('.desk-messenger');
            const deals = document.getElementById('show-deals');
            const tickets = document.getElementById('show-tickets');
            const dealsLabel = document.getElementById('deals-label');
            const ticketsLabel = document.getElementById('tickets-label');
            let activeLabel = deals.checked ? dealsLabel : ticketsLabel;
            let autoPressing = false;
            let visible = false;
            let timer;

            function placeMessenger(label) {
                if (!wrap || !messenger) return;
                const wrapRect = wrap.getBoundingClientRect();
                const labelRect = label.getBoundingClientRect();
                messenger.style.left = `${labelRect.left - wrapRect.left + labelRect.width / 2}px`;
                messenger.style.top = `${labelRect.top - wrapRect.top - 2}px`;
            }

            function travelTo(label, onArrival) {
                if (!motion.matches || !messenger) {
                    activeLabel = label;
                    placeMessenger(label);
                    if (onArrival) onArrival();
                    return;
                }

                const from = activeLabel;
                activeLabel = label;
                messenger.classList.remove('is-traveling');
                messenger.classList.add('is-active');
                placeMessenger(from);

                requestAnimationFrame(() => {
                    requestAnimationFrame(() => {
                        messenger.classList.add('is-traveling');
                        placeMessenger(label);
                        setTimeout(() => {
                            messenger.classList.remove('is-traveling');
                            if (onArrival) {
                                messenger.classList.add('is-pressing');
                                label.classList.add('is-pressed');
                                setTimeout(() => {
                                    onArrival();
                                    messenger.classList.remove('is-pressing');
                                    label.classList.remove('is-pressed');
                                    setTimeout(() => messenger.classList.remove('is-active'), 900);
                                }, 180);
                            } else {
                                setTimeout(() => messenger.classList.remove('is-active'), 900);
                            }
                        }, 700);
                    });
                });
            }

            deals.addEventListener('change', () => {
                if (deals.checked && !autoPressing) travelTo(dealsLabel);
            });
            tickets.addEventListener('change', () => {
                if (tickets.checked && !autoPressing) travelTo(ticketsLabel);
            });

            function schedule() {
                clearInterval(timer);
                if (!visible || !motion.matches || document.hidden || section.matches(':focus-within')) return;

                timer = setInterval(() => {
                    const nextInput = deals.checked ? tickets : deals;
                    const nextLabel = nextInput === deals ? dealsLabel : ticketsLabel;
                    travelTo(nextLabel, () => {
                        autoPressing = true;
                        nextInput.checked = true;
                        nextInput.dispatchEvent(new Event('change', { bubbles: true }));
                        autoPressing = false;
                    });
                }, 1500);
            }

            new IntersectionObserver(([entry]) => {
                visible = entry.intersectionRatio >= 0.3;
                schedule();
            }, { threshold: 0.3 }).observe(section);
            section.addEventListener('focusin', schedule);
            section.addEventListener('focusout', schedule);
            motion.addEventListener('change', schedule);
            document.addEventListener('visibilitychange', schedule);
        })();
    </script>

    <section class="wrap desks" id="features" aria-label="Services">
        <article class="letter support" id="support">
            <header>
                <h2>Support Desk</h2>
                <span class="stamp" aria-hidden="true">
                    <svg class="icon" viewBox="0 0 24 24"><path d="M3 14v-2a9 9 0 0 1 18 0v2M21 15a2 2 0 0 1-2 2h-1v-6h1a2 2 0 0 1 2 2zM3 15a2 2 0 0 0 2 2h1v-6H5a2 2 0 0 0-2 2zM18 17v1a3 3 0 0 1-3 3h-3"/></svg>
                </span>
            </header>
            <p>When a client calls back, open their company and contact to see where the last conversation ended.</p>
            <dl>
                <dt>Conversation log</dt><dd>Keep calls, emails and chats with the contact and link them to a ticket.</dd>
                <dt>Message templates</dt><dd>Fill in names, companies and ticket numbers automatically.</dd>
                <dt>Ticket queue</dt><dd>Admins can compare workloads and assign a ticket. The new owner gets an alert.</dd>
            </dl>
        </article>
        <article class="letter crm" id="crm">
            <header>
                <h2>CRM Desk</h2>
                <span class="stamp" aria-hidden="true">
                    <svg class="icon" viewBox="0 0 24 24"><path d="m3 17 6-6 4 4 8-8M15 7h6v6"/></svg>
                </span>
            </header>
            <p>Convert a qualified lead into a CRM account and contact. Open a deal when the client is ready to talk terms.</p>
            <dl>
                <dt>Lead tracking</dt><dd>Filter leads by status and review past activity before your next call.</dd>
                <dt>CRM calendar</dt><dd>Schedule tasks, meetings and calls. Get reminders when they’re due.</dd>
                <dt>Deal pipeline</dt><dd>See deals by stage on the board. Open a deal to review its value, owner and history.</dd>
            </dl>
        </article>
    </section>

    <section class="day" id="day">
        <div class="wrap grid">
            <div class="lead">
                <h2>A morning at cRc.</h2>
                <p>Every client conversation has a story. Here are two from a sample morning at cRc.</p>
            </div>
            <ol>
                @foreach ($day as [$time, $desk, $title, $text])
                    <li class="{{ strtolower($desk) }}">
                        <span><time>{{ $time }}</time>{{ $desk }}</span>
                        <div><h3>{{ $title }}</h3><p>{{ $text }}</p></div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section id="about-us" aria-labelledby="about-title">
        <div class="wrap">
            <h2 id="about-title">About Us</h2>
            <p class="intro">We use cRc to support clients and manage sales. Our admins coordinate assignments, and our agents handle tickets, calls and deals.</p>
            <div class="roles">
                <div class="role">
                    <h3>Admins</h3>
                    <ul>
                        <li>Create agent accounts</li>
                        <li>Assign and reassign tickets</li>
                        <li>Choose owners for leads, accounts and deals</li>
                        <li>Review team workload and progress</li>
                    </ul>
                </div>
                <div class="role">
                    <h3>Agents</h3>
                    <ul>
                        <li>Work on assigned tickets</li>
                        <li>Log conversations with client contacts</li>
                        <li>Qualify leads and update deal stages</li>
                        <li>Plan tasks, calls and meetings</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section class="final">
        <div class="wrap">
            <h2 lang="hi-Latn">Kal ki baat yaad rahe,<br><em>toh aaj ki baat ban jaaye.</em></h2>
            <p>Log in with the team account your admin created for you.</p>
            <a class="btn solid" href="{{ route('login') }}">Log in</a>
        </div>
    </section>
</main>

<footer>
    <div class="wrap">
        <a class="brand" href="{{ url('/') }}"><img src="{{ asset('images/crc-badge.svg') }}" alt="">cRc</a>
        <span>Support Desk &amp; CRM Desk · Team access only</span>
    </div>
</footer>

</body>
</html>
