        <!-- Offcanvas Area Start -->
        <div class="fix-area">
            <div class="offcanvas__info">
                <div class="offcanvas__wrapper">
                    <div class="offcanvas__content">
                        <div class="offcanvas__top mb-5 d-flex justify-content-between align-items-center">
                            <div class="offcanvas__logo">
                                <a href="/">
                                    <img src="<?php echo $site_logo_black; ?>" alt="logo-img">
                                </a>
                            </div>
                            <div class="offcanvas__close">
                                <button>
                                <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                        <div class="mobile-menu fix mb-3"></div>
                        <div class="offcanvas-mobile-cta">
                            <a href="contact" class="offcanvas-cta-primary" data-open-quick-enquiry>Enquire Now <i class="fa-solid fa-arrow-right"></i></a>
                            <a href="track-application" class="offcanvas-cta-secondary"><i class="fa-solid fa-magnifying-glass-location"></i> Track Application</a>
                            <?php if (!empty($customerLoggedIn)): ?>
                            <a href="customer-dashboard.php" class="offcanvas-cta-secondary"><i class="fa-solid fa-circle-user"></i> My Account</a>
                            <?php else: ?>
                            <a href="customer-login" class="offcanvas-cta-secondary"><i class="fa-solid fa-right-to-bracket"></i> Login / Sign Up</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="offcanvas__overlay"></div>
