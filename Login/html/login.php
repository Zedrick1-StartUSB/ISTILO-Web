<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . ".." . DIRECTORY_SEPARATOR . ".." . DIRECTORY_SEPARATOR . "auth.php";

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#1E3A5F">
    <title>Login | ISTILO @ Nasugbu Enterprises</title>
    <link rel="stylesheet" href="../../bootstrap_template/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/login.css?v=2">
    <link rel="stylesheet" href="../../shared_theme.css?v=11">
</head>
<body>
    <main class="login-page">
        <div class="container">
            <div class="row login-card g-0">
                <section class="col-lg-6 welcome-panel" aria-labelledby="welcome-title">
                    <div class="welcome-copy">
                        <p class="eyebrow">YOUR NEW FAVOURITE CORNER</p>
                        <div class="welcome-headline-row">
                            <h1 id="welcome-title">Good clothes.<br><span>Good moods.</span></h1>
                            <aside class="fashion-note-card" aria-label="Fashion note">
                                <small>YOUR STYLE</small>
                                <strong>Wear what feels like you.</strong>
                            </aside>
                        </div>
                        <p class="welcome-description">A little bit of everything you love to wear. Come on in!</p>
                    </div>

                    <div class="outfit-art" aria-hidden="true">
                        <div class="product-card product-card-back">
                            <span class="product-name">weekend cap</span>
                        </div>
                        <div class="product-card product-card-front">
                            <span class="product-name">the everyday tee</span>
                        </div>
                    </div>
                </section>

                <section class="col-lg-6 form-panel" aria-labelledby="login-title">
                    <div class="form-content">
                        <img class="system-logo login-logo" src="../../istilo-logo.jpg" alt="ISTILO @ Nasugbu Enterprises">
                        <p class="form-kicker">HEY, WELCOME BACK!</p>
                        <h2 id="login-title">Log in</h2>
                        <p class="form-intro">Pick up right where your style left off.</p>

                        <form method="POST">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" name="username" placeholder="you@example.com">
                            </div>

                            <div class="mb-2">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" >
                            </div><br>
                            <button class="btn login-button w-100" type="submit" name="login">Log in</button>
                        </form>

                    </div>
                </section>
            </div>
        </div>
    </main>
</body>
</html>
