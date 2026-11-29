<?php

session_start();

require_once "config/database.php";

// Fetch upcoming events only
$sql = "SELECT id, title, description, event_date
        FROM events
        WHERE event_date >= CURDATE()
        ORDER BY event_date ASC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    error_log("Index events query failed: " . mysqli_error($conn));
    http_response_code(500);
    die("Unable to load events. Please try again later.");
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evently | Experiences Worth Remembering</title>
    <link rel="stylesheet" href="assets/style.css">

    <style>
        @import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap');

        :root {
            --ink: #19172d;
            --muted: #77758c;
            --purple: #7655f6;
            --pink: #f05b9b;
            --orange: #ffad68;
            --cyan: #52d1d0;
            --line: rgba(34, 29, 68, .09);
            --white: #ffffff;
        }

        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }

        body {
            margin: 0;
            padding: 0;
            color: var(--ink);
            background: #fbfaff;
            font-family: 'DM Sans', 'Segoe UI', sans-serif;
        }

        a { text-decoration: none; }

        .ambient {
            position: fixed;
            inset: 0;
            z-index: -1;
            overflow: hidden;
            pointer-events: none;
            background:
                radial-gradient(ellipse at 5% 12%, rgba(240,91,155,.10), transparent 31%),
                radial-gradient(ellipse at 95% 30%, rgba(82,209,208,.12), transparent 30%),
                radial-gradient(ellipse at 50% 95%, rgba(118,85,246,.07), transparent 34%);
        }

        .site-shell {
            width: min(1240px, calc(100% - 56px));
            margin: 0 auto;
        }

        .navbar {
            position: relative;
            z-index: 5;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 24px;
            margin: 22px auto 0;
            padding: 13px 16px 13px 20px;
            background: rgba(255,255,255,.82);
            border: 1px solid rgba(255,255,255,.95);
            border-radius: 20px;
            box-shadow: 0 12px 40px rgba(39,31,83,.08);
            backdrop-filter: blur(18px);
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 13px;
            color: var(--ink);
            font-family: 'Manrope', sans-serif;
            font-size: 22px;
            font-weight: 850;
            letter-spacing: -.9px;
        }

        .brand-logo {
            width: 58px;
            height: 58px;
            flex: 0 0 58px;
            object-fit:contain;
            border-radius: 13px;
            filter: drop-shadow( 0 5px 10px rgba(88,65,170,.12));
        }

        .brand small {
            display: block;
            margin-top: 1px;
            color: #7655d9;
            font-family: 'DM Sans', sans-serif;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 1.25px;
            line-height: 1.45;
            text-transform: uppercase;
        }

        .nav-links {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 7px;
        }

        .nav-links a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 42px;
            padding: 10px 15px;
            color: #646179;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 750;
            transition: .22s ease;
        }

        .nav-links a:hover {
            color: var(--purple);
            background: #f3f0ff;
        }

        .nav-links .nav-cta {
            padding-inline: 19px;
            color: white;
            background: linear-gradient(110deg, #7354f4, #a35de9 62%, #e75d9c);
            box-shadow: 0 8px 18px rgba(118,85,246,.22);
        }

        .nav-links .nav-cta:hover {
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 12px 23px rgba(118,85,246,.29);
        }

        .welcome-user {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 13px;
            color: #5141a2;
            background: #f1edff;
            border: 1px solid #e7e0ff;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 800;
        }

        .welcome-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #42c79c;
            box-shadow: 0 0 0 4px rgba(66,199,156,.13);
        }

        .hero {
            position: relative;
            display: grid;
            grid-template-columns: 1.05fr .95fr;
            align-items: center;
            gap: 34px;
            min-height: 570px;
            margin: 24px 0 82px;
            padding: 70px 7%;
            overflow: hidden;
            color: white;
            border-radius: 34px;
            isolation: isolate;
            background:
                radial-gradient(circle at 82% 20%, rgba(255,255,255,.19), transparent 19%),
                radial-gradient(circle at 75% 90%, rgba(255,172,104,.25), transparent 25%),
                linear-gradient(116deg, #27204f 0%, #49347e 40%, #7651c7 70%, #bd5b9f 100%);
            box-shadow: 0 28px 70px rgba(71,49,130,.24);
        }

        .hero::before {
            content: "";
            position: absolute;
            z-index: -1;
            width: 620px;
            height: 620px;
            top: -320px;
            right: -100px;
            border: 1px solid rgba(255,255,255,.15);
            border-radius: 50%;
            box-shadow: 0 0 0 45px rgba(255,255,255,.025), 0 0 0 90px rgba(255,255,255,.02);
        }

        .hero::after {
            content: "";
            position: absolute;
            z-index: -1;
            width: 340px;
            height: 340px;
            bottom: -245px;
            left: 30%;
            border: 1px solid rgba(255,255,255,.14);
            border-radius: 50%;
        }

        .hero-copy { position: relative; z-index: 2; }

        /* Interactive text: hover on desktop, tap on touch screens */
        .hero-copy [data-touch-motion] {
            cursor: pointer;
            transition: transform .32s cubic-bezier(.2,.8,.2,1),
                        text-shadow .32s ease, color .32s ease,
                        letter-spacing .32s ease, filter .32s ease;
            transform-origin: left center;
        }

        .hero-copy [data-touch-motion]:hover,
        .hero-copy [data-touch-motion].text-touched {
            transform: translateX(7px) scale(1.015);
            text-shadow: 0 7px 24px rgba(255, 213, 140, .28);
            filter: brightness(1.12);
        }

        .hero h1 .gradient-word {
            display: inline-block;
            transition: transform .35s ease, filter .35s ease;
        }

        .hero h1:hover .gradient-word,
        .hero h1.text-touched .gradient-word {
            transform: translateY(-5px) rotate(-2deg);
            filter: drop-shadow(0 8px 15px rgba(255, 181, 201, .35));
        }

        .hero-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 24px;
            padding: 10px 14px;
            color: #fff2d9;
            background: rgba(255,255,255,.10);
            border: 1px solid rgba(255,255,255,.19);
            border-radius: 40px;
            font-size: 10px;
            font-weight: 850;
            letter-spacing: 1.8px;
            text-transform: uppercase;
            backdrop-filter: blur(8px);
        }

        .eyebrow-star { color: #ffd77c; font-size: 14px; }

        .hero h1 {
            max-width: 650px;
            margin: 0;
            color: white;
            font-family: 'Manrope', sans-serif;
            font-size: clamp(42px, 5.6vw, 70px);
            font-weight: 800;
            line-height: 1.04;
            letter-spacing: -3.5px;
        }

        .hero h1 .gradient-word {
            color: #ffd58c;
            background: linear-gradient(90deg, #ffe6a5, #ffb0c9);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero-copy > p {
            max-width: 510px;
            margin: 23px 0 0;
            color: rgba(255,255,255,.77);
            font-size: 15px;
            line-height: 1.9;
        }

        .hero-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 32px;
        }

        .hero-button {
            display: inline-flex;
            align-items: center;
            gap: 13px;
            padding: 15px 21px;
            color: #34265f;
            background: #fff;
            border-radius: 13px;
            font-size: 13px;
            font-weight: 850;
            box-shadow: 0 12px 26px rgba(24,15,58,.20);
            transition: .22s ease;
        }

        .hero-button:hover { transform: translateY(-3px); box-shadow: 0 17px 30px rgba(24,15,58,.27); }

        .hero-note {
            color: rgba(255,255,255,.70);
            font-size: 11px;
            font-weight: 650;
        }

        .hero-art {
            position: relative;
            display: grid;
            place-items: center;
            min-height: 350px;
        }

        .orbit {
            position: absolute;
            width: 340px;
            height: 340px;
            border: 1px solid rgba(255,255,255,.19);
            border-radius: 50%;
            transform: rotate(-18deg) scaleY(.72);
        }

        .orbit-two {
            width: 430px;
            height: 430px;
            border-color: rgba(255,255,255,.10);
            transform: rotate(30deg) scaleY(.72);
        }

        .hero-visual {
            position: relative;
            display: grid;
            place-items: center;
            width: 265px;
            height: 310px;
            border: 1px solid rgba(255,255,255,.40);
            border-radius: 46% 46% 34% 34%;
            background: linear-gradient(145deg, rgba(255,255,255,.26), rgba(255,255,255,.07));
            box-shadow: inset 0 1px 1px rgba(255,255,255,.35), 0 30px 60px rgba(26,16,65,.25);
            backdrop-filter: blur(15px);
            transform: rotate(5deg);
        }

        .visual-inner {
            position: relative;
            display: grid;
            place-items: center;
            width: 205px;
            height: 245px;
            overflow: hidden;
            border-radius: 42% 42% 30% 30%;
            background: linear-gradient(145deg, #ffc57e, #f47eaa 55%, #8d6cf2);
            box-shadow: 0 18px 35px rgba(31,19,72,.20);
            font-size: 100px;
            animation: visual-float 3.4s ease-in-out infinite;
        }

        .party-icon {
            display: inline-block;
            transform-origin: 50% 65%;
            animation: party-pop 1.8s ease-in-out infinite;
            filter: drop-shadow(0 10px 12px rgba(55,28,105,.18));
        }

        .visual-inner::before,
        .visual-inner::after {
            content: "✦  ·  ✧";
            position: absolute;
            z-index: 0;
            color: rgba(255,255,255,.88);
            font-size: 22px;
            letter-spacing: 9px;
            pointer-events: none;
            animation: confetti-drift 2.6s ease-in-out infinite;
        }

        .visual-inner::before { top: 17%; left: 8%; }
        .visual-inner::after {
            right: 2%;
            bottom: 18%;
            font-size: 17px;
            animation-delay: -1.3s;
        }

        @keyframes visual-float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-9px) rotate(1.5deg); }
        }

        @keyframes party-pop {
            0%, 100% { transform: translateY(0) rotate(-5deg) scale(1); }
            35% { transform: translateY(-8px) rotate(7deg) scale(1.09); }
            65% { transform: translateY(1px) rotate(-3deg) scale(.98); }
        }

        @keyframes confetti-drift {
            0%, 100% { opacity: .35; transform: translateY(5px) rotate(-12deg) scale(.85); }
            50% { opacity: 1; transform: translateY(-8px) rotate(12deg) scale(1.12); }
        }

        .floating-card {
            position: absolute;
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 12px 15px;
            color: #27213f;
            background: rgba(255,255,255,.94);
            border: 1px solid rgba(255,255,255,.8);
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(24,15,58,.20);
            font-size: 11px;
            font-weight: 850;
            transform: rotate(-5deg);
        }

        .floating-card span:first-child {
            display: grid;
            place-items: center;
            width: 34px;
            height: 34px;
            border-radius: 11px;
            background: #fff0dc;
            font-size: 18px;
        }

        .float-top { top: 35px; right: -8px; }
        .float-bottom { bottom: 35px; left: -12px; transform: rotate(5deg); }
        .float-bottom span:first-child { background: #e7e2ff; }

        .trust-strip {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 18px 38px;
            margin: -38px 0 75px;
            padding: 21px 25px;
            color: #51466f;
            background: rgba(255,255,255,.82);
            border: 1px solid rgba(118,85,246,.12);
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(39,31,83,.055);
            font-size: 13px;
            font-weight: 850;
            letter-spacing: .45px;
            text-transform: uppercase;
        }

        .trust-item { display: inline-flex; align-items: center; gap: 10px; }
        .trust-item b { color: #7655f6; font-size: 19px; }
        .trust-item:nth-child(2) b { color: #e45b9a; }
        .trust-item:nth-child(3) b { color: #3989c9; }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: end;
            gap: 20px;
            margin-bottom: 27px;
        }

        .section-kicker {
            margin: 0 0 10px;
            color: #7655d9;
            font-size: 12px;
            font-weight: 900;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .section-heading h2 {
            margin: 0;
            color: var(--ink);
            font-family: 'Manrope', sans-serif;
            font-size: clamp(30px, 4vw, 42px);
            font-weight: 800;
            letter-spacing: -1.8px;
        }

        .section-heading p {
            margin: 12px 0 0;
            color: #625d7c;
            font-size: 16px;
            font-weight: 500;
            line-height: 1.8;
        }

        .section-side-note {
            padding-bottom: 5px;
            color: #7655d9;
            font-size: 13px;
            font-weight: 800;
            letter-spacing: .1px;
        }

        .events-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 22px;
            padding-bottom: 78px;
        }

        .event-card {
            position: relative;
            padding: 13px;
            overflow: hidden;
            background: rgba(255,255,255,.92);
            border: 1px solid rgba(42,35,79,.08);
            border-radius: 22px;
            box-shadow: 0 12px 32px rgba(39,31,83,.055);
            transition: transform .28s ease, box-shadow .28s ease, border-color .28s ease;
        }

        .event-card:hover {
            transform: translateY(-8px);
            border-color: rgba(118,85,246,.25);
            box-shadow: 0 22px 45px rgba(39,31,83,.12);
        }

        .event-art {
            position: relative;
            display: grid;
            place-items: center;
            height: 158px;
            margin-bottom: 17px;
            overflow: hidden;
            border-radius: 15px;
            isolation: isolate;
        }

        .event-art::before, .event-art::after {
            content: "";
            position: absolute;
            z-index: -1;
            border: 1px solid rgba(255,255,255,.50);
            border-radius: 50%;
        }

        .event-art::before { width: 145px; height: 145px; }
        .event-art::after { width: 210px; height: 210px; }

        .event-art span {
            font-size: 60px;
            filter: drop-shadow(0 12px 10px rgba(45,27,90,.17));
            transition: transform .3s ease;
        }

        .event-card:hover .event-art span { transform: scale(1.12) rotate(-5deg); }

        .event-card:nth-child(4n+1) .event-art { background: linear-gradient(135deg, #ffdba2, #ff91aa); }
        .event-card:nth-child(4n+2) .event-art { background: linear-gradient(135deg, #9ce9df, #72b5f3); }
        .event-card:nth-child(4n+3) .event-art { background: linear-gradient(135deg, #d4b5ff, #f29acb); }
        .event-card:nth-child(4n+4) .event-art { background: linear-gradient(135deg, #b8e9a7, #f6d77e); }

        .event-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        .event-label {
            display: inline-flex;
            padding: 7px 10px;
            color: #7154dc;
            background: #f1edff;
            border-radius: 30px;
            font-size: 9px;
            font-weight: 900;
            letter-spacing: 1px;
        }

        .event-spark { color: #ffac62; font-size: 14px; }

        .event-card h3 {
            margin: 14px 2px 8px;
            color: #24213d;
            font-family: 'Manrope', sans-serif;
            font-size: 18px;
            font-weight: 800;
            line-height: 1.4;
        }

        .event-card p {
            display: -webkit-box;
            min-height: 45px;
            margin: 0 2px;
            overflow: hidden;
            color: #77758b;
            font-size: 12px;
            line-height: 1.8;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }

        .event-bottom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 9px;
            margin-top: 17px;
            padding: 14px 2px 2px;
            border-top: 1px solid #f0eef6;
        }

        .event-date {
            color: #77758b;
            font-size: 11px;
            font-weight: 800;
        }

        .details-button {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 10px 13px;
            color: white;
            background: linear-gradient(110deg, #7253f4, #a05fe9);
            border-radius: 10px;
            font-size: 11px;
            font-weight: 850;
            box-shadow: 0 6px 14px rgba(118,85,246,.18);
            transition: .2s ease;
        }

        .details-button:hover {
            transform: translateX(2px);
            box-shadow: 0 9px 18px rgba(118,85,246,.25);
        }

        .empty-message {
            grid-column: 1 / -1;
            padding: 48px 20px;
            color: var(--muted);
            background: white;
            border: 1px dashed #d9d3f0;
            border-radius: 20px;
            text-align: center;
        }

        .bottom-cta {
            position: relative;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 22px;
            margin: 0 0 65px;
            padding: 30px 35px;
            overflow: hidden;
            color: white;
            border-radius: 23px;
            background: linear-gradient(105deg, #29214f, #59418f 60%, #a34f9a);
            box-shadow: 0 17px 38px rgba(48,34,101,.16);
        }

        .bottom-cta h3 {
            margin: 0;
            color: white;
            font-family: 'Manrope', sans-serif;
            font-size: 22px;
            letter-spacing: -.6px;
        }

        .bottom-cta p {
            margin: 8px 0 0;
            color: rgba(255,255,255,.72);
            font-size: 12px;
            line-height: 1.7;
        }

        .bottom-cta a {
            flex-shrink: 0;
            padding: 13px 17px;
            color: #3a2b69;
            background: #fff;
            border-radius: 11px;
            font-size: 12px;
            font-weight: 850;
            transition: .2s ease;
        }

        .bottom-cta a:hover { transform: translateY(-2px); }

        .footer {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 22px 2px 28px;
            color: #62547f;
            border-top: 1px solid var(--line);
            font-size: 13px;
            font-weight: 650;
            line-height: 1.7;
        }

        .footer span:first-child { color: #62547f; }
        .footer span:last-child {
            color: #7655d9;
            font-weight: 750;
            letter-spacing: .1px;
        }
        .footer strong {
            color: #d94f98;
            font-weight: 900;
        }

        @media (max-width: 850px) {
            .hero { grid-template-columns: 1fr; padding: 55px 7% 35px; }
            .hero-art { min-height: 310px; }
            .hero-visual { width: 225px; height: 265px; }
            .visual-inner { width: 175px; height: 210px; font-size: 83px; }
            .orbit { width: 290px; height: 290px; }
            .orbit-two { width: 360px; height: 360px; }
            .float-top { right: 5%; }
            .float-bottom { left: 5%; }
        }

        @media (max-width: 620px) {
            .site-shell { width: min(100% - 28px, 1240px); }
            .navbar { align-items: flex-start; flex-direction: column; gap: 12px; margin-top: 14px; padding: 13px; }
            .brand { gap: 10px;font-size: 20px}
            .brand-logo { width: 52px;height: 52px;flex-basis: 52px;}
            .brand small {font-size: 8px; letter-spacing: 1px}
            .nav-links { justify-content: flex-start; width: 100%; gap: 4px; }
            .nav-links a { min-height: 38px; padding: 8px 10px; font-size: 11px; }
            .welcome-user { padding: 8px 9px; font-size: 10px; }
            .hero { min-height: auto; margin: 16px 0 65px; padding: 39px 23px 22px; border-radius: 25px; }
            .hero h1 { font-size: clamp(39px, 11vw, 54px); letter-spacing: -2.3px; }
            .hero-copy > p { font-size: 13px; }
            .hero-art { min-height: 270px; }
            .hero-visual { width: 190px; height: 225px; }
            .visual-inner { width: 148px; height: 177px; font-size: 70px; }
            .orbit { width: 245px; height: 245px; }
            .orbit-two { width: 310px; height: 310px; }
            .floating-card { padding: 9px 11px; font-size: 9px; }
            .floating-card span:first-child { width: 29px; height: 29px; font-size: 15px; }
            .float-top { top: 22px; right: -2px; }
            .float-bottom { bottom: 18px; left: -3px; }
            .trust-strip { justify-content: flex-start; gap: 14px 20px; margin: -30px 0 55px; padding: 17px; font-size: 11px; }
            .trust-item { gap: 8px; }
            .trust-item b { font-size: 17px; }
            .section-kicker { font-size: 11px; letter-spacing: 1.7px; }
            .section-heading p { font-size: 15px; }
            .section-side-note { font-size: 12px; }
            .section-heading { align-items: flex-start; flex-direction: column; }
            .section-side-note { display: none; }
            .events-container { grid-template-columns: 1fr; gap: 16px; padding-bottom: 55px; }
            .event-art { height: 150px; }
            .bottom-cta { align-items: flex-start; flex-direction: column; padding: 25px; }
            .footer { flex-direction: column; gap: 8px; font-size: 12px; }
            .footer span:last-child { font-size: 12px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; }
        }
    </style>
</head>

<body>
    <div class="ambient"></div>

    <main class="site-shell">
        <nav class="navbar">
            <a class="brand" href="index.php" aria-label="Evently Home">
    <img
        class="brand-logo"
        src="assets/evently_logo.png"
        alt="Event Management System logo"
    >

    <span>
        Evently
        <small>EVENT MANAGEMENT SYSTEM</small>
    </span>
</a>

            <div class="nav-links">
                <a href="index.php">Home</a>

                <?php if (isset($_SESSION['user_id'])) { ?>
                    <span class="welcome-user">
                        <span class="welcome-dot"></span>
                        Welcome,
                        <?php
                        echo htmlspecialchars(
                            $_SESSION['user_name'] ?? 'User',
                            ENT_QUOTES,
                            'UTF-8'
                        );
                        ?>
                    </span>

                    <?php if (($_SESSION['user_role'] ?? '') === 'admin') { ?>
                        <a href="admin/dashboard.php">Dashboard</a>
                    <?php } elseif (($_SESSION['user_role'] ?? '') === 'user') { ?>
                        <a href="user/dashboard.php">Dashboard</a>
                    <?php } ?>

                    <a href="logout.php" class="nav-cta">Logout ↗</a>
                <?php } else { ?>
                    <a href="login.php">Login</a>
                    <a href="register.php" class="nav-cta">Get Started ↗</a>
                <?php } ?>
            </div>
        </nav>

        <section class="hero">
            <div class="hero-copy">
                <div class="hero-eyebrow" data-touch-motion><span class="eyebrow-star">✦</span> YOUR NEXT GREAT EXPERIENCE STARTS HERE</div>
                <h1 data-touch-motion>Make room for <span class="gradient-word">moments</span> that matter.</h1>
                <p data-touch-motion>From inspiring meetups to unforgettable celebrations, discover experiences that bring people together. Find your next favourite event with Evently.</p>
                <div class="hero-actions">
                    <a href="#upcoming-events" class="hero-button">Explore Events <span>→</span></a>
                    <span class="hero-note" data-touch-motion>Discover. Connect. Celebrate.</span>
                </div>
            </div>

            <div class="hero-art" aria-hidden="true">
                <div class="orbit"></div>
                <div class="orbit orbit-two"></div>
                <div class="hero-visual">
                    <div class="visual-inner"><span class="party-icon">🎉</span></div>
                </div>
                <div class="floating-card float-top">
                    <span>🎟️</span>
                    <span>Find your next event</span>
                </div>
                <div class="floating-card float-bottom">
                    <span>✨</span>
                    <span>Make it memorable</span>
                </div>
            </div>
        </section>

        <div class="trust-strip">
            <span class="trust-item"><b>✦</b> Discover experiences</span>
            <span class="trust-item"><b>♡</b> Create memories</span>
            <span class="trust-item"><b>↗</b> Connect with people</span>
        </div>

        <section id="upcoming-events">
            <div class="section-heading">
                <div>
                    <p class="section-kicker">THE GOOD TIMES ARE AHEAD</p>
                    <h2>Explore upcoming events</h2>
                    <p>Find something exciting on the calendar and make it part of your story.</p>
                </div>
                <span class="section-side-note">A little something for everyone ✦</span>
            </div>

            <div class="events-container">
                <?php if (mysqli_num_rows($result) > 0) { ?>
                    <?php while ($event = mysqli_fetch_assoc($result)) { ?>
                        <article class="event-card">
                            <div class="event-art" aria-hidden="true">
                                <span>🎊</span>
                            </div>

                            <div class="event-meta">
                                <span class="event-label">UPCOMING EVENT</span>
                                <span class="event-spark">✦ ✦ ✦</span>
                            </div>

                            <h3>
                                <?php
                                echo htmlspecialchars(
                                    $event['title'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>
                            </h3>

                            <p>
                                <?php
                                echo htmlspecialchars(
                                    $event['description'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>
                            </p>

                            <div class="event-bottom">
                                <span class="event-date">
                                    ◷
                                    <?php
                                    echo htmlspecialchars(
                                        $event['event_date'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    );
                                    ?>
                                </span>

                                <a
                                    class="details-button"
                                    href="event_details.php?id=<?php echo (int)$event['id']; ?>"
                                >
                                    View Details →
                                </a>
                            </div>
                        </article>
                    <?php } ?>
                <?php } else { ?>
                    <div class="empty-message">
                        No upcoming events available right now. Please check back soon!
                    </div>
                <?php } ?>
            </div>
        </section>

        <section class="bottom-cta">
            <div>
                <h3>Your next memorable moment is waiting.</h3>
                <p>Take a look at what's coming up and find an event worth showing up for.</p>
            </div>
            <a href="#upcoming-events">Find an Event ↗</a>
        </section>

        <footer class="footer">
            <span>© <?php echo date('Y'); ?> <strong>Evently</strong>. All moments welcome.</span>
            <span>Made for experiences worth remembering ✦</span>
        </footer>
    </main>

    <script>
        // Tap a hero text on touch devices to replay its highlight effect.
        document.querySelectorAll('[data-touch-motion]').forEach(function (item) {
            item.addEventListener('click', function () {
                item.classList.remove('text-touched');
                void item.offsetWidth;
                item.classList.add('text-touched');

                window.setTimeout(function () {
                    item.classList.remove('text-touched');
                }, 750);
            });
        });
    </script>
</body>
</html>

<?php
mysqli_free_result($result);
?>
