<!DOCTYPE html>
<html <?php language_attributes(); ?> class="is-loading">
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://stream.mux.com" crossorigin>
    <link rel="preconnect" href="https://cdn.mux.com" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Noto+Sans:ital,wdth,wght@0,62.5..100,100..900;1,62.5..100,100..900&amp;family=Noto+Sans+Display:ital,wdth,wght@0,62.5..100,100..900;1,62.5..100,100..900&amp;family=Parisienne&amp;display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Sans:ital,wdth,wght@0,62.5..100,100..900;1,62.5..100,100..900&amp;family=Noto+Sans+Display:ital,wdth,wght@0,62.5..100,100..900;1,62.5..100,100..900&amp;family=Parisienne&amp;display=swap"></noscript>
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<div class="site-loader" id="site-loader">
    <style>
        html.is-loading,
        html.menu-open {
            overflow: hidden;
        }
        .site-loader {
            position: fixed;
            inset: 0;
            z-index: 99999;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.45s cubic-bezier(0.25, 0, 0.15, 1);
        }
        .site-loader.is-hidden {
            transform: translateY(-100%);
            pointer-events: none;
        }
        .loader-logo {
            position: relative;
            width: 104px;
            height: 93px;
            overflow: hidden;
        }
        .loader-logo svg {
            width: 100%;
            height: 100%;
        }
        .loader-logo::after {
            content: '';
            position: absolute;
            top: 0;
            left: -50%;
            width: 35%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.85), transparent);
            animation: logo-shine 1.2s ease-in-out infinite;
        }
        @keyframes logo-shine {
            0% { left: -50%; }
            100% { left: 120%; }
        }
    </style>
    <div class="loader-logo">
        <svg width="104" height="93" viewBox="0 0 104 93" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M73.5457 32.9211C74.2142 31.1602 74.1816 29.9863 75.5349 29.4483C79.5131 27.8667 85.5784 25.6004 89.4099 24.0352C91.0241 23.383 92.4263 23.2689 92.8991 25.4211C93.2741 27.1819 92.7034 27.9156 91.1708 28.5189C88.8393 29.432 86.198 30.2472 83.8175 31.1602C82.399 31.7146 80.7849 32.1874 79.399 32.8396L75.1109 44.0081C75.1436 44.2038 75.274 44.1386 75.4044 44.0896C75.9099 43.8777 76.4805 43.4538 77.0349 43.2255C81.2903 41.432 87.0621 40.7798 91.3502 42.7527C97.4643 45.5733 98.573 51.4429 96.1763 57.3941C91.9697 67.8778 77.3446 76.3561 66.7957 78.9648C56.2467 81.5735 47.0347 78.492 50.7847 65.7908C52.4315 60.2147 55.3337 54.818 57.5022 49.4212C57.2739 49.3723 57.1924 49.4701 57.0456 49.5842C56.3771 50.0734 55.4967 51.1332 54.7793 51.7527C48.1923 57.443 36.714 65.2691 27.9259 60.1169C17.6541 54.1006 24.4694 36.9972 28.6596 28.9265C34.0238 18.6221 45.0456 3.60572 56.7685 0.5731C65.4913 -1.67691 73.3827 2.7742 70.2685 12.5895C69.437 15.1819 66.1924 19.7797 63.7957 21.1004C62.4913 21.8178 61.0402 21.1982 61.6598 19.6493C62.1978 18.296 63.7631 16.4699 64.4967 15.0025C66.3392 11.334 68.1163 5.07312 62.0837 4.73073C56.0511 4.38834 50.1489 9.11662 46.2358 12.9156C38.2792 20.6439 27.9585 36.8342 27.3389 48.0842C26.8335 57.3778 33.8281 58.4701 41.0999 55.6006C48.3717 52.731 56.0348 45.9157 60.6326 39.5081C61.0239 38.9537 62.7522 36.5081 62.6217 35.97C62.5728 35.8396 62.4587 35.7255 62.3283 35.6929C61.4804 35.432 59.1326 36.5407 58.2848 36.932C54.5184 38.6603 51.1597 41.0896 47.6054 43.1603C47.051 43.4864 45.6977 44.3668 45.176 44.4646C43.301 44.8559 42.339 43.1277 43.464 41.6277C44.9477 39.6548 49.3499 36.6548 51.5347 35.2852C54.3554 33.5081 60.1924 30.1657 63.5022 30.3287C70.5783 30.6874 66.2576 40.4701 64.8065 44.1222C61.9207 51.3451 58.0402 58.5191 55.6108 65.905C54.0619 70.6007 53.7684 75.0355 60.0783 75.117C68.5403 75.2148 81.9099 67.9756 87.6164 61.8289C90.7958 58.4049 95.6056 50.8886 89.9154 47.4973C85.448 44.8233 78.8773 47.1712 74.7196 49.5027C73.6435 50.106 71.4587 51.8342 70.5294 52.1277C69.0783 52.5843 67.937 51.6875 68.0185 50.1712C68.1163 48.1494 70.3337 42.0679 71.1816 39.9157L73.562 32.9374L73.5457 32.9211Z" fill="black"/>
            <path d="M21.1868 75.4877L21.3719 65.3258H22.1119L21.9554 72.5985C21.9459 72.978 21.9317 73.3149 21.9127 73.609C21.9032 73.8936 21.8937 74.1403 21.8842 74.3491H21.9127C22.0171 74.036 22.1309 73.7229 22.2543 73.4097C22.3776 73.0871 22.4915 72.7883 22.5958 72.5131L25.4139 65.3258H26.1255L25.8835 72.2854C25.874 72.5511 25.8646 72.8025 25.8551 73.0397C25.8456 73.2769 25.8361 73.5046 25.8266 73.7229C25.8171 73.9411 25.8029 74.1641 25.7839 74.3918H25.8124C25.8978 74.1546 25.9784 73.9269 26.0543 73.7086C26.1397 73.4809 26.2251 73.2532 26.3105 73.0255C26.4054 72.7883 26.505 72.5368 26.6094 72.2712L29.342 65.3258H30.139L26.0685 75.4877H25.1292L25.3854 68.2719C25.3949 68.12 25.3996 67.9682 25.3996 67.8164C25.4091 67.6646 25.4186 67.5128 25.4281 67.361C25.4376 67.1997 25.4471 67.0384 25.4566 66.8771H25.4281C25.3617 67.0858 25.2905 67.3041 25.2146 67.5318C25.1387 67.75 25.058 67.9587 24.9727 68.158L22.1262 75.4877H21.1868ZM31.409 75.63C30.9726 75.63 30.6025 75.5304 30.2989 75.3311C30.0048 75.1224 29.7818 74.8045 29.63 74.3775C29.4782 73.9411 29.4023 73.3955 29.4023 72.7408C29.4023 72.2664 29.4355 71.754 29.5019 71.2037C29.5778 70.6439 29.6869 70.0841 29.8292 69.5243C29.9716 68.955 30.1518 68.4142 30.3701 67.9018C30.5883 67.38 30.8445 66.915 31.1386 66.507C31.4327 66.099 31.7648 65.7764 32.1349 65.5392C32.5144 65.302 32.9271 65.1834 33.3731 65.1834C34.0278 65.1834 34.5212 65.4017 34.8533 65.8381C35.1854 66.2746 35.3514 66.9672 35.3514 67.916C35.3514 68.3525 35.3182 68.8459 35.2518 69.3962C35.1948 69.937 35.1 70.4968 34.9671 71.0756C34.8343 71.6544 34.6635 72.2142 34.4548 72.7551C34.246 73.2959 33.9946 73.7845 33.7004 74.221C33.4063 74.648 33.0695 74.9895 32.6899 75.2457C32.3104 75.5019 31.8834 75.63 31.409 75.63ZM31.4802 74.9326C31.8313 74.9326 32.1491 74.8187 32.4338 74.591C32.7279 74.3538 32.9888 74.0407 33.2165 73.6517C33.4537 73.2532 33.6577 72.8072 33.8285 72.3138C33.9993 71.8205 34.1369 71.3128 34.2413 70.791C34.3551 70.2596 34.4405 69.7473 34.4975 69.2539C34.5544 68.7605 34.5828 68.3146 34.5828 67.916C34.5828 67.2044 34.4785 66.6873 34.2697 66.3647C34.061 66.0326 33.7431 65.8666 33.3162 65.8666C32.9461 65.8666 32.6093 65.9899 32.3057 66.2366C32.0115 66.4738 31.7506 66.7917 31.5229 67.1902C31.2952 67.5888 31.0959 68.0394 30.9251 68.5423C30.7543 69.0357 30.6168 69.5385 30.5124 70.0509C30.408 70.5633 30.3274 71.0567 30.2704 71.5311C30.2135 71.996 30.185 72.3992 30.185 72.7408C30.185 73.2532 30.2325 73.6707 30.3274 73.9933C30.4317 74.3159 30.5788 74.5531 30.7686 74.7049C30.9583 74.8567 31.1955 74.9326 31.4802 74.9326ZM36.4894 75.4877L36.6745 65.3258H37.4145L37.258 72.5985C37.2485 72.978 37.2343 73.3149 37.2153 73.609C37.2058 73.8936 37.1963 74.1403 37.1868 74.3491H37.2153C37.3197 74.036 37.4335 73.7229 37.5569 73.4097C37.6802 73.0871 37.7941 72.7883 37.8984 72.5131L40.7164 65.3258H41.4281L41.1861 72.2854C41.1766 72.5511 41.1671 72.8025 41.1577 73.0397C41.1482 73.2769 41.1387 73.5046 41.1292 73.7229C41.1197 73.9411 41.1055 74.1641 41.0865 74.3918H41.115C41.2003 74.1546 41.281 73.9269 41.3569 73.7086C41.4423 73.4809 41.5277 73.2532 41.6131 73.0255C41.708 72.7883 41.8076 72.5368 41.912 72.2712L44.6446 65.3258H45.4416L41.3711 75.4877H40.4318L40.688 68.2719C40.6975 68.12 40.7022 67.9682 40.7022 67.8164C40.7117 67.6646 40.7212 67.5128 40.7307 67.361C40.7402 67.1997 40.7497 67.0384 40.7591 66.8771H40.7307C40.6643 67.0858 40.5931 67.3041 40.5172 67.5318C40.4413 67.75 40.3606 67.9587 40.2752 68.158L37.4288 75.4877H36.4894Z" fill="black"/>
            <path d="M28.4791 87.348L30.6424 77.186H34.0724L33.9301 77.8692H31.2402L30.4431 81.6835H32.948L32.7915 82.3666H30.2866L29.3757 86.6648H32.0656L31.9233 87.348H28.4791ZM34.3651 87.348L34.2939 79.7906H35.0197V84.473C35.0197 84.6343 35.015 84.8193 35.0055 85.0281C35.0055 85.2368 35.0008 85.4456 34.9913 85.6543C34.9913 85.8536 34.9865 86.0386 34.977 86.2094H35.0197C35.0862 86.0291 35.1478 85.8583 35.2048 85.697C35.2712 85.5357 35.3376 85.3744 35.404 85.2131C35.4704 85.0423 35.5369 84.881 35.6033 84.7292L37.7381 79.7906H38.4924L35.1763 87.348H34.3651ZM39.9404 87.4903C39.5608 87.4903 39.2335 87.4096 38.9583 87.2483C38.6927 87.0775 38.4887 86.8261 38.3463 86.494C38.2135 86.1524 38.1471 85.735 38.1471 85.2416C38.1471 84.4825 38.2277 83.7661 38.389 83.0925C38.5503 82.4188 38.7686 81.8258 39.0437 81.3134C39.3284 80.7916 39.6557 80.3836 40.0258 80.0894C40.4053 79.7953 40.8085 79.6482 41.2355 79.6482C41.6435 79.6482 41.9661 79.7621 42.2033 79.9898C42.45 80.2175 42.5734 80.5781 42.5734 81.0715C42.5734 81.451 42.4975 81.8068 42.3456 82.1389C42.2033 82.471 41.9898 82.7651 41.7052 83.0213C41.4205 83.2775 41.06 83.4815 40.6235 83.6333C40.1871 83.7756 39.6747 83.8468 39.0864 83.8468H39.001C38.9631 84.046 38.9299 84.2548 38.9014 84.473C38.8824 84.6913 38.8729 84.9142 38.8729 85.1419C38.8729 85.7397 38.9726 86.1762 39.1718 86.4513C39.3806 86.717 39.6937 86.8498 40.1112 86.8498C40.3484 86.8498 40.5713 86.8166 40.7801 86.7502C40.9888 86.6743 41.2071 86.5747 41.4348 86.4513V87.1202C41.2355 87.2341 41.0125 87.3242 40.7658 87.3907C40.5192 87.4571 40.244 87.4903 39.9404 87.4903ZM39.1576 83.249C39.8123 83.249 40.3341 83.1494 40.7231 82.9502C41.1217 82.7414 41.411 82.4757 41.5913 82.1531C41.7716 81.8305 41.8617 81.4795 41.8617 81.0999C41.8617 80.8438 41.8048 80.6445 41.691 80.5022C41.5771 80.3599 41.3968 80.2887 41.1501 80.2887C40.8655 80.2887 40.5903 80.4168 40.3246 80.673C40.059 80.9292 39.817 81.2802 39.5988 81.7262C39.39 82.1721 39.224 82.6797 39.1007 83.249H39.1576ZM42.8511 87.348L44.4451 79.7906H45.0429L44.8721 80.858H44.9006C45.0334 80.6018 45.1805 80.3836 45.3418 80.2033C45.5126 80.023 45.7023 79.8854 45.9111 79.7906C46.1293 79.6957 46.357 79.6482 46.5942 79.6482C46.8409 79.6482 47.0592 79.6957 47.2489 79.7906C47.4387 79.8854 47.5858 80.0278 47.6901 80.2175C47.804 80.4073 47.8609 80.6493 47.8609 80.9434C47.8609 81.1521 47.8324 81.4083 47.7755 81.7119C47.7281 82.0061 47.6759 82.2907 47.619 82.5659L46.5942 87.348H45.8684L46.8789 82.5659C46.9263 82.3097 46.9738 82.0488 47.0212 81.7831C47.0781 81.5174 47.1066 81.2802 47.1066 81.0715C47.1066 80.8248 47.0402 80.6398 46.9073 80.5164C46.784 80.3931 46.6085 80.3314 46.3807 80.3314C46.0581 80.3314 45.7782 80.4405 45.541 80.6587C45.3038 80.877 45.0951 81.2043 44.9148 81.6408C44.744 82.0677 44.5875 82.6086 44.4451 83.2633L43.577 87.348H42.8511ZM49.5089 87.4903C49.1863 87.4903 48.9443 87.3954 48.783 87.2056C48.6217 87.0159 48.5411 86.7502 48.5411 86.4086C48.5411 86.2663 48.5553 86.1003 48.5838 85.9105C48.6122 85.7112 48.6502 85.5072 48.6976 85.2985L49.7366 80.431H49.0677L49.1673 79.9614L49.8931 79.7906L50.434 78.0115H50.9748L50.6048 79.7906H51.601L51.4587 80.431H50.4624L49.4235 85.3412C49.3855 85.5404 49.3523 85.7207 49.3238 85.882C49.2954 86.0433 49.2811 86.1809 49.2811 86.2948C49.2811 86.4656 49.3144 86.5984 49.3808 86.6933C49.4567 86.7787 49.58 86.8214 49.7508 86.8214C49.8457 86.8214 49.9406 86.8119 50.0355 86.7929C50.1398 86.7739 50.2347 86.7502 50.3201 86.7217V87.3337C50.2063 87.3812 50.0782 87.4191 49.9358 87.4476C49.7935 87.4761 49.6512 87.4903 49.5089 87.4903Z" fill="black"/>
        </svg>
    </div>
</div>

<?php
    $header_logo = get_field('header_logo', 'option') ?: get_template_directory_uri() . '/assets/images/logo.svg';
    $header_nav_items = get_field('header_nav_items', 'option');
    $header_phone = get_field('header_phone', 'option') ?: '+48571286783';
    $header_email = get_field('header_email', 'option') ?: 'event@golden5here.com';
    $header_instagram = get_field('header_instagram', 'option') ?: '#';
    $header_facebook = get_field('header_facebook', 'option') ?: '#';
?>

<style>
    .wow-lang-switcher {
        display: flex;
        gap: 10px;
        align-items: center;
        justify-content: flex-end;
        list-style: none;
        margin: 0;
        padding: 0;
    }
    .wow-lang-switcher li { line-height: 1; }
    .wow-lang-switcher a {
        text-transform: uppercase;
        text-decoration: none;
        font-size: 14px;
        letter-spacing: 0.05em;
        color: inherit;
        opacity: 0.6;
        transition: opacity 0.2s ease, color 0.2s ease;
    }
    .wow-lang-switcher a:hover { opacity: 1; }
    .wow-lang-switcher .current-lang a { opacity: 1; font-weight: 600; }
    /* When the fullscreen menu is open the background is dark — make the
       switcher white and bright like the CLOSE button / logo. */
    html.menu-open .wow-lang-switcher a { color: #fff; opacity: 0.7; }
    html.menu-open .wow-lang-switcher a:hover,
    html.menu-open .wow-lang-switcher .current-lang a { color: #fff; opacity: 1; }
</style>

<header class="site-header">
    <div class="header-container">
        <button class="menu-toggle" id="menu-toggle">
            <div class="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
            <span class="menu-text"><span class="menu-text-default"><?php pll_e('MENU'); ?></span></span>
        </button>

        <div class="site-logo">
            <a href="<?php echo home_url(); ?>">
                <img src="<?php echo esc_url($header_logo); ?>" alt="<?php bloginfo('name'); ?>" width="104" height="93">
            </a>
        </div>

        <div class="header-spacer">
            <?php if (function_exists('wow_language_switcher')) wow_language_switcher(); ?>
        </div>
    </div>
</header>

<nav class="main-nav" id="main-nav">
    <div class="nav-content">
        <?php if (!empty($header_nav_items)) : ?>
            <?php
            $columns = array_chunk($header_nav_items, 2);
            foreach ($columns as $column) : ?>
            <div class="nav-column">
                <?php foreach ($column as $item) : ?>
                <div class="nav-item">
                    <?php if (!empty($item['link'])) : ?>
                    <a href="<?php echo esc_url($item['link']); ?>">
                        <h3 class="nav-title"><?php echo esc_html(pll__($item['title'])); ?></h3>
                    </a>
                    <?php else : ?>
                    <h3 class="nav-title"><?php echo esc_html(pll__($item['title'])); ?></h3>
                    <?php endif; ?>
                    <?php if (!empty($item['description'])) : ?>
                    <p class="nav-desc"><?php echo esc_html(pll__($item['description'])); ?></p>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
        <?php else : ?>
        <div class="nav-column">
            <div class="nav-item">
                <h3 class="nav-title">WHAT WE SPECIALISE IN</h3>
                <p class="nav-desc">We create weddings, proposals, engagements, and gender reveal parties — heartfelt celebrations that reflect your love and your story.</p>
            </div>
            <div class="nav-item">
                <h3 class="nav-title">WHO WE ARE</h3>
                <p class="nav-desc">Anniversaries, birthdays, Bar and Bat Mitzvahs, and other meaningful family events — planned with care, respect for tradition, and attention to detail.</p>
            </div>
        </div>
        <div class="nav-column">
            <div class="nav-item">
                <h3 class="nav-title">MAKE IT HAPPEN</h3>
                <p class="nav-desc">Intimate celebrations for friends and loved ones — warm, stylish, and tailored to your occasion.</p>
            </div>
            <div class="nav-item">
                <h3 class="nav-title">FOLLOW US ON INSTAGRAM</h3>
                <p class="nav-desc">Corporate parties, team buildings, presentations, conference after-parties, and client receptions — professionally organized with the right atmosphere and flow.</p>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="nav-footer">
        <div class="nav-contacts">
            <div class="contact-item">
                <span class="contact-label"><?php pll_e('Contacts'); ?></span>
                <a href="tel:<?php echo esc_attr($header_phone); ?>" class="contact-value"><?php echo esc_html($header_phone); ?></a>
            </div>
            <div class="contact-item">
                <span class="contact-label"><?php pll_e('E-mail'); ?></span>
                <a href="mailto:<?php echo esc_attr($header_email); ?>" class="contact-value"><?php echo esc_html($header_email); ?></a>
            </div>
            <div class="contact-item">
                <a href="<?php echo esc_url(home_url('/faq-weddings/')); ?>" class="contact-label"><?php pll_e('FAQ'); ?></a>
            </div>
        </div>
        <div class="nav-social">
            <a href="<?php echo esc_url($header_instagram); ?>" class="social-link" aria-label="Instagram">
                <svg width="78" height="78" viewBox="0 0 78 78" fill="none" xmlns="http://www.w3.org/2000/svg">
<g id="inst" opacity="0.801386">
<path id="Shape" fill-rule="evenodd" clip-rule="evenodd" d="M24.375 0H53.625C67.0849 0 78 10.9151 78 24.375V53.625C78 67.0849 67.0849 78 53.625 78H24.375C10.9151 78 0 67.0849 0 53.625V24.375C0 10.9151 10.9151 0 24.375 0ZM53.625 70.6875C63.0337 70.6875 70.6875 63.0337 70.6875 53.625V24.375C70.6875 14.9662 63.0337 7.3125 53.625 7.3125H24.375C14.9662 7.3125 7.3125 14.9662 7.3125 24.375V53.625C7.3125 63.0337 14.9662 70.6875 24.375 70.6875H53.625Z" fill="white"/>
<path id="Shape_2" fill-rule="evenodd" clip-rule="evenodd" d="M19.5 39C19.5 28.2311 28.2311 19.5 39 19.5C49.7689 19.5 58.5 28.2311 58.5 39C58.5 49.7689 49.7689 58.5 39 58.5C28.2311 58.5 19.5 49.7689 19.5 39ZM26.8125 39C26.8125 45.7178 32.2822 51.1875 39 51.1875C45.7178 51.1875 51.1875 45.7178 51.1875 39C51.1875 32.2774 45.7178 26.8125 39 26.8125C32.2822 26.8125 26.8125 32.2774 26.8125 39Z" fill="white"/>
<path id="Oval" d="M59.9617 20.6362C61.3967 20.6362 62.56 19.4729 62.56 18.0378C62.56 16.6028 61.3967 15.4395 59.9617 15.4395C58.5266 15.4395 57.3633 16.6028 57.3633 18.0378C57.3633 19.4729 58.5266 20.6362 59.9617 20.6362Z" fill="white"/>
</g>
</svg>

            </a>
            <a href="<?php echo esc_url($header_facebook); ?>" class="social-link" aria-label="Facebook">
                <svg width="78" height="78" viewBox="0 0 78 78" fill="none" xmlns="http://www.w3.org/2000/svg">
<g id="face" opacity="0.801386">
<path id="Shape" fill-rule="evenodd" clip-rule="evenodd" d="M0 39C0 17.46 17.46 0 39 0C60.54 0 78 17.46 78 39C78 60.54 60.54 78 39 78C17.46 78 0 60.54 0 39ZM6.09375 39C6.09375 57.1742 20.8258 71.9062 39 71.9062C57.1742 71.9062 71.9062 57.1742 71.9062 39C71.9062 20.8258 57.1742 6.09375 39 6.09375C20.8258 6.09375 6.09375 20.8258 6.09375 39Z" fill="white"/>
<path id="Path" d="M48.252 33.03H41.4679V28.0788C41.4679 26.5601 43.0389 26.2078 43.7721 26.2078C44.5005 26.2078 48.1546 26.2078 48.1546 26.2078V19.5262L43.1318 19.5C36.279 19.5 34.7148 24.4821 34.7148 27.6766V33.0301H29.7422V39.9141H34.7148C34.7148 48.7524 34.7148 58.5 34.7148 58.5H41.4679C41.4679 58.5 41.4679 48.6523 41.4679 39.9141H47.2046L48.252 33.03Z" fill="white"/>
</g>
</svg>

            </a>
        </div>
    </div>
</nav>
