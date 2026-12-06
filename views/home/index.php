<?php
/**
 * Vista de la página principal (Home)
 * @var array<int, array<string, string>> $heroSlides
 * @var array<int, Product> $signatureCuts
 * @var array<int, Product> $craftedDrinks
 */
?>

<!-- BANNER SECTION (CARRUSEL DE PORTADA Y OFERTAS PÚBLICAS) -->
<section id="heroOffersCarousel" class="carousel slide position-relative" data-bs-ride="carousel" data-bs-interval="7000" data-bs-pause="false">
    <div class="carousel-inner">
        <?php foreach ($heroSlides as $index => $slide): ?>
            <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>">
                <div class="hero-banner" style="background-image: url('<?= BASE_URL . htmlspecialchars($slide['image'], ENT_QUOTES, 'UTF-8') ?>');">
                    <div class="overlay"></div>

                    <div class="banner-content">
                        <span class="subheading"><?= htmlspecialchars($slide['subheading'], ENT_QUOTES, 'UTF-8') ?></span>
                        <h1><?= htmlspecialchars($slide['title'], ENT_QUOTES, 'UTF-8') ?></h1>

                        <?php if ($slide['description'] !== ''): ?>
                            <p class="text-light mb-4" style="max-width: 560px;">
                                <?= htmlspecialchars($slide['description'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        <?php endif; ?>

                        <a href="<?= htmlspecialchars($slide['button_url'], ENT_QUOTES, 'UTF-8') ?>" class="cta-button">
                            <?= htmlspecialchars($slide['button_text'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if (count($heroSlides) > 1): ?>
        <div class="carousel-indicators carousel-indicators-custom">
            <?php foreach ($heroSlides as $index => $slide): ?>
                <button type="button"
                        data-bs-target="#heroOffersCarousel"
                        data-bs-slide-to="<?= $index ?>"
                        class="dot <?= $index === 0 ? 'active' : '' ?>"
                        <?= $index === 0 ? 'aria-current="true"' : '' ?>
                        aria-label="Slide <?= $index + 1 ?>">
                    <?= $index + 1 ?>
                </button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- OUR SIGNATURE CUTS SECTION -->
<section class="signature-section">
    <div class="container">

        <span class="section-subheading">DISCOVER</span>
        <h2 class="section-title">Our Signature Cuts</h2>

        <div class="hearth-divider"></div>

        <p class="section-text">
            From our <span class="text-underline">dry-aged heritage cuts</span> expertly sourced from local ranches, to
            our premium global selections, each dish tells a story of the land and the fire. Every plate reveals our
            unrivaled commitment to the mastery of meat and flame, honoring the rustic elegance of The Hearth.
        </p>

        <a href="index.php?controller=Product" class="btn-outline-black">VIEW THE FULL MENU</a>

    </div>
    <div class="cuts-carousel-container">

        <div class="cuts-track" id="cutsTrack">

            <?php if (!empty($signatureCuts)): ?>
                <?php foreach ($signatureCuts as $cut): ?>

                    <div class="cut-card">
                        <div class="img-wrapper">
                            <img src="<?= BASE_URL . 'public/' . htmlspecialchars((string) $cut->getImage(), ENT_QUOTES, 'UTF-8') ?>"
                                 alt="<?= htmlspecialchars((string) $cut->getName(), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <h3><?= htmlspecialchars((string) $cut->getName(), ENT_QUOTES, 'UTF-8') ?></h3>
                    </div>

                <?php endforeach; ?>
            <?php else: ?>
                <p>No signature cuts available at the moment.</p>
            <?php endif; ?>

        </div>

        <div class="carousel-nav-container">
            <div class="carousel-nav-pill">
                <!-- Pasar la función a archivo JS más adelante -->
                <button class="nav-arrow-btn" onclick="scrollCuts('left', 'cutsTrack')">
                    <svg width="12" height="20" viewBox="0 0 12 20" fill="none" stroke="black" stroke-width="2">
                        <path d="M10 2L2 10L10 18" />
                    </svg>
                </button>
                <!-- Pasar la función a archivo JS más adelante -->
                <button class="nav-arrow-btn" onclick="scrollCuts('right', 'cutsTrack')">
                    <svg width="12" height="20" viewBox="0 0 12 20" fill="none" stroke="black" stroke-width="2">
                        <path d="M2 2L10 10L2 18" />
                    </svg>
                </button>
            </div>
        </div>

    </div>
</section>

<!-- BOOK YOUR TABLE SECTION -->
<section class="experience-banner" style="background-image: url('<?= BASE_URL ?>public/img/booktable.webp');">

    <div class="overlay"></div>

    <div class="container position-relative" style="z-index: 2; height: 100%; display: flex; align-items: flex-end;">
        <div class="experience-content">
            <span class="subheading">EXPERIENCE</span>
            <h2>Crafting Moments, One Dish at a Time</h2>
            <a href="index.php?controller=Home" class="cta-button">BOOK YOUR TABLE</a>
        </div>
    </div>

</section>

<!-- OUR CRAFTED SPIRITS -->
<section class="signature-section">
    <div class="container">

        <span class="section-subheading">DISCOVER</span>
        <h2 class="section-title">Our Crafted Spirits & Wines</h2>

        <div class="hearth-divider"></div>

        <p class="section-text">
            From the robust character of our <span class="text-underline">single barrel whiskey</span>,
            aged in charred oak, to the elegant notes of our estate <span class="text-underline">reserve wines</span>,
            each bottle is a testament to our passion. Discover the spirit of The Hearth, meticulously distilled and
            aged to perfection. Explore our full collection and find your perfect complement.
        </p>

        <a href="index.php?controller=Product#section-Wines" class="btn-outline-black">EXPLORE OUR FULL SELECTION</a>

    </div>
    <div class="cuts-carousel-container">

        <div class="cuts-track" id="drinksTrack">

            <?php if (!empty($craftedDrinks)): ?>
                <?php foreach ($craftedDrinks as $drink): ?>

                    <div class="cut-card">
                        <div class="img-wrapper">
                            <img src="<?= BASE_URL . 'public/' . htmlspecialchars((string) $drink->getImage(), ENT_QUOTES, 'UTF-8') ?>"
                                 alt="<?= htmlspecialchars((string) $drink->getName(), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <h3><?= htmlspecialchars((string) $drink->getName(), ENT_QUOTES, 'UTF-8') ?></h3>
                    </div>

                <?php endforeach; ?>
            <?php else: ?>
                <p>No crafted spirits available at the moment.</p>
            <?php endif; ?>

        </div>

        <div class="carousel-nav-container">
            <div class="carousel-nav-pill">
                <!-- Pasar la función a archivo JS más adelante -->
                <button class="nav-arrow-btn" onclick="scrollCuts('left', 'drinksTrack')">
                    <svg width="12" height="20" viewBox="0 0 12 20" fill="none" stroke="black" stroke-width="2">
                        <path d="M10 2L2 10L10 18" />
                    </svg>
                </button>
                <!-- Pasar la función a archivo JS más adelante -->
                <button class="nav-arrow-btn" onclick="scrollCuts('right', 'drinksTrack')">
                    <svg width="12" height="20" viewBox="0 0 12 20" fill="none" stroke="black" stroke-width="2">
                        <path d="M2 2L10 10L2 18" />
                    </svg>
                </button>
            </div>
        </div>

    </div>
</section>