<?php
/**
 * メインレイアウトテンプレート
 * 既存サイトと同じヘッダー・フッターを使用
 *
 * 変数:
 * - $pageTitle: ページタイトル
 * - $pageEnTitle: 英語タイトル
 * - $content: メインコンテンツ（PHP includeで埋め込み）
 * - $bodyClass: body要素のクラス
 */

$siteUrl = '/a-n-design.co.jp';
$themeUrl = $siteUrl . '/wp-content/themes/a-n-design';
$reservationUrl = $siteUrl . '/reservation';

$pageTitle = $pageTitle ?? '予約システム';
$pageEnTitle = $pageEnTitle ?? 'Reservation';
$bodyClass = $bodyClass ?? 'reservation-page';
?>
<!DOCTYPE html>
<html lang="ja">
<head prefix="og: http://ogp.me/ns# fb: http://ogp.me/ns/fb# article: http://ogp.me/ns/article#">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,minimum-scale=1.0">
<meta name="format-detection" content="telephone=no">
<meta name="robots" content="noindex,nofollow">
<link rel="shortcut icon" type="image/vnd.microsoft.icon" href="<?= $siteUrl ?>/favicon.ico">
<link rel="apple-touch-icon-precomposed" href="<?= $siteUrl ?>/apple-touch-icon.png">
<title><?= htmlspecialchars($pageTitle) ?> | 株式会社Archi't Neo Design</title>

<!--fonts-->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:wght@400;700&display=swap" rel="stylesheet">

<!--css（既存サイトのCSS）-->
<link rel="stylesheet" href="<?= $themeUrl ?>/common/css/reset.css" media="all">
<link rel="stylesheet" href="<?= $themeUrl ?>/common/css/base.css" media="all">
<link rel="stylesheet" href="<?= $themeUrl ?>/common/css/style.css" media="all">

<!--予約システム専用CSS-->
<link rel="stylesheet" href="<?= $reservationUrl ?>/public/css/reservation.css" media="all">

<?php if (isset($extraCss)): ?>
<?= $extraCss ?>
<?php endif; ?>
</head>
<body class="page-template <?= htmlspecialchars($bodyClass) ?>">

    <header id="site-header" class="site-header">
        <div class="flex_box">
            <div class="h_logo">
                <a href="<?= $siteUrl ?>/">
                    <h1>
                        <figure>
                            <img src="<?= $themeUrl ?>/common/img/cmn/head-logo.svg" alt="株式会社アーキネオデザイン">
                        </figure>
                    </h1>
                </a>
            </div>
            <div class="h_btn_area flex_box">
                <div class="h_nav_btn_wrap_mail sp">
                    <a class="h_nav_contact sp" href="<?= $siteUrl ?>/contact/">
                        <img src="<?= $themeUrl ?>/common/img/cmn/head-contact.svg" alt="Contact">
                    </a>
                </div>
                <div class="h_nav_btn_wrap sp">
                    <a class="h_nav_btn sp">
                        <img src="<?= $themeUrl ?>/common/img/cmn/head-menu.svg" alt="Menu">
                    </a>
                </div>
                <nav class="h_nav_wrap">
                    <ul class="nav_list flex_box">
                        <li class="home"><a href="<?= $siteUrl ?>/"><span class="garamond">Home</span>トップページ</a></li>
                        <li class="floor"><a href="<?= $siteUrl ?>/business/"><span class="garamond">Business</span>事業内容</a></li>
                        <li class="event"><a href="<?= $siteUrl ?>/concept/"><span class="garamond">Concept</span>こだわり</a></li>
                        <li class="sale"><a href="<?= $siteUrl ?>/company/"><span class="garamond">Company</span>会社紹介</a></li>
                        <li class="reservation current"><a href="<?= $reservationUrl ?>/"><span class="garamond">Reservation</span>検査予約</a></li>
                        <li class="contact"><a href="<?= $siteUrl ?>/contact/"><span class="garamond">Contact</span>お問い合わせ</a></li>
                    </ul>
                    <div class="h_nav_btn-close sp">
                        <div class="h_nav_btn-close-box">
                            <img src="<?= $themeUrl ?>/common/img/cmn/head-close.svg" alt="Close">
                        </div>
                    </div>
                </nav>
            </div>
        </div>
    </header>

    <main class="site-content-contain">
        <div id="content" class="site-content">
            <div id="wrapper">
                <article id="main">

                    <!-- ページタイトル -->
                    <section class="pagetit-sec reservation">
                        <div class="sec-tit-box">
                            <p class="sec-tit-en garamond"><?= htmlspecialchars($pageEnTitle) ?></p>
                            <h2 class="mincho"><?= htmlspecialchars($pageTitle) ?></h2>
                        </div>
                    </section>

                    <!-- メインコンテンツ -->
                    <section class="rsv-content">
                        <div class="wrap">
                            <?php if (isset($user) && $user): ?>
                            <!-- ユーザーナビゲーション -->
                            <div class="rsv-user-nav">
                                <div class="rsv-user-info">
                                    <span class="rsv-user-name"><?= htmlspecialchars($user['name']) ?></span>
                                    <span class="rsv-user-role"><?= $user['role'] === 'admin' ? '管理者' : '工務店' ?></span>
                                </div>
                                <nav class="rsv-nav-links">
                                    <?php if ($user['role'] === 'admin'): ?>
                                    <a href="<?= $reservationUrl ?>/admin/dashboard" class="rsv-nav-link <?= strpos($bodyClass, 'admin-dashboard') !== false ? 'active' : '' ?>">
                                        <span class="en">Calendar</span>カレンダー
                                    </a>
                                    <a href="<?= $reservationUrl ?>/admin/users" class="rsv-nav-link <?= strpos($bodyClass, 'admin-users') !== false ? 'active' : '' ?>">
                                        <span class="en">Users</span>ユーザー管理
                                    </a>
                                    <a href="<?= $reservationUrl ?>/admin/companies" class="rsv-nav-link <?= strpos($bodyClass, 'admin-companies') !== false ? 'active' : '' ?>">
                                        <span class="en">Companies</span>会社管理
                                    </a>
                                    <?php else: ?>
                                    <a href="<?= $reservationUrl ?>/client/dashboard" class="rsv-nav-link <?= strpos($bodyClass, 'dashboard') !== false ? 'active' : '' ?>">
                                        <span class="en">Dashboard</span>ダッシュボード
                                    </a>
                                    <?php endif; ?>
                                    <a href="<?= $reservationUrl ?>/client/reservations/create" class="rsv-nav-link <?= strpos($bodyClass, 'create') !== false ? 'active' : '' ?>">
                                        <span class="en">New</span>新規予約
                                    </a>
                                    <a href="<?= $reservationUrl ?>/client/profile" class="rsv-nav-link <?= strpos($bodyClass, 'profile') !== false ? 'active' : '' ?>">
                                        <span class="en">Profile</span>プロフィール
                                    </a>
                                    <a href="<?= $reservationUrl ?>/logout" class="rsv-nav-link rsv-nav-logout">
                                        <span class="en">Logout</span>ログアウト
                                    </a>
                                </nav>
                            </div>

                            <?php if (isset($message) && $message): ?>
                            <div class="rsv-alert rsv-alert-success">
                                <?= htmlspecialchars($message) ?>
                            </div>
                            <?php endif; ?>
                            <?php endif; ?>

                            <?php if (isset($content)): ?>
                                <?= $content ?>
                            <?php endif; ?>
                        </div>
                    </section>

                </article>
            </div>
        </div>
    </main>

    <a class="page_top_btn scroll" href="#site-header">
        <img src="<?= $themeUrl ?>/common/img/cmn/btn-top.svg" alt="TOP">
    </a>

    <footer id="site-footer">
        <nav class="f_nav_wrap">
            <div class="inner">
                <div class="f_nav_area flex_box">
                    <div class="foot-left">
                        <div class="foot-logo-box">
                            <img src="<?= $themeUrl ?>/common/img/cmn/foot-logo.svg" alt="株式会社アーキネオデザイン">
                        </div>
                        <div class="logo-under-text">
                            <p>〒592-8341 <br class="br-tablet">大阪府堺市西区浜寺船尾町東 4丁64番地 103</p>
                            <p>TEL：<a href="tel:072-242-6603">072-242-6603</a>／<br class="br-tablet">FAX：072-242-6704</p>
                        </div>
                    </div>
                    <div class="foot-right">
                        <div class="foot-menu">
                            <ul class="nav_list flex_box">
                                <li class="home"><a href="<?= $siteUrl ?>/"><span class="garamond pc">Home</span>トップページ</a></li>
                                <li class="business"><a href="<?= $siteUrl ?>/business/"><span class="garamond pc">Business</span>事業内容</a></li>
                                <li class="concept"><a href="<?= $siteUrl ?>/concept/"><span class="garamond pc">Concept</span>こだわり</a></li>
                                <li class="company"><a href="<?= $siteUrl ?>/company/"><span class="garamond pc">Company</span>会社紹介</a></li>
                                <li class="reservation"><a href="<?= $reservationUrl ?>/"><span class="garamond pc">Reservation</span>検査予約</a></li>
                                <li><a href="<?= $siteUrl ?>/contact/"><span class="garamond pc">Contact</span>お問い合わせ</a></li>
                            </ul>
                        </div>
                        <div class="foot-sns flex_box">
                            <ul class="sns-list flex_box">
                                <li class="pc">
                                    <p class="sns-tit">Archi't Neo Design<br>Official SNS</p>
                                </li>
                                <li>
                                    <a href="https://www.instagram.com/a_n_design.co.jp/" target="_blank">
                                        <div class="flex_box">
                                            <div class="sns-icon-ig">
                                                <img src="<?= $themeUrl ?>/common/img/cmn/icon-instagram.svg" alt="Instagram">
                                            </div>
                                            <div class="sns-txt">
                                                <p class="sns-box-tit">Instagram</p>
                                                <p class="sns-box-account">@a_n_design.co.jp</p>
                                            </div>
                                        </div>
                                    </a>
                                </li>
                                <li>
                                    <a class="no-link">
                                        <div class="flex_box">
                                            <div class="sns-icon-tw">
                                                <img src="<?= $themeUrl ?>/common/img/cmn/icon-twitter.svg" alt="Twitter">
                                            </div>
                                            <div class="sns-txt">
                                                <p class="sns-box-tit">Twitter</p>
                                                <p class="sns-box-account">&nbsp;</p>
                                            </div>
                                        </div>
                                    </a>
                                </li>
                            </ul>
                            <div class="copyright pc">
                                <p class="copy">Copyright &copy; Archi't Neo Design Co.,Ltd. All Rights Reserved.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </nav>
        <div class="copyright sp">
            <p class="copy">Copyright &copy; Archi't Neo Design Co.,Ltd. All Rights Reserved.</p>
        </div>
    </footer>

    <!--js-->
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="<?= $themeUrl ?>/common/js/common.js"></script>
    <script src="<?= $reservationUrl ?>/public/js/reservation.js"></script>
    <?php if (isset($extraJs)): ?>
    <?= $extraJs ?>
    <?php endif; ?>
</body>
</html>
