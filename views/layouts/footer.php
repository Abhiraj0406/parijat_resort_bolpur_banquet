<?php
// views/layouts/footer.php
$phone_primary  = !empty($site_settings['phone_primary'])  ? $site_settings['phone_primary']  : (defined('PRIMARY_PHONE') ? PRIMARY_PHONE : '+91 98302 76364');
$email_address  = !empty($site_settings['email_address'])  ? $site_settings['email_address']  : (defined('RECEPTION_EMAIL') ? RECEPTION_EMAIL : 'reservations@parijatresortbolpur.com');
$address        = !empty($site_settings['address'])        ? $site_settings['address']        : (defined('RESORT_ADDRESS') ? RESORT_ADDRESS : 'Sriniketan Rd, Bolpur, West Bengal 731236, India');
$fb_link        = !empty($site_settings['facebook_link'])  ? $site_settings['facebook_link']  : (defined('FACEBOOK_URL') ? FACEBOOK_URL : 'https://facebook.com/parijatresortbolpur');
$tw_link        = !empty($site_settings['twitter_link'])   ? $site_settings['twitter_link']   : (defined('TWITTER_URL') ? TWITTER_URL : 'https://twitter.com/parijatresort');
$ig_link        = !empty($site_settings['instagram_link']) ? $site_settings['instagram_link'] : (defined('INSTAGRAM_URL') ? INSTAGRAM_URL : 'https://instagram.com/parijatresortbolpur');
$developer_name = !empty($site_settings['developer_name']) ? $site_settings['developer_name'] : 'AI Digital Innovation';
$developer_url  = !empty($site_settings['developer_url'])  ? $site_settings['developer_url']  : 'https://aidigitalinnovation.com/';
?>

        <!--================ start footer Area  =================-->    
        <footer class="footer-area section_gap" style="padding-top: 80px; padding-bottom: 30px;">
            <div class="container">
                <div class="row">
                    <div class="col-lg-4 col-md-6 col-sm-6 mb-4 mb-lg-0">
                        <div class="single-footer-widget">
                            <h6 class="footer_title" style="font-size: 1.25rem; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 25px;">About <?php echo htmlspecialchars($resort_name ?? 'Parijat Resort'); ?></h6>
                            <p style="color: rgba(255,255,255,0.8); line-height: 1.8; font-size: 15px;">Located in the serene surroundings of Bolpur, our resort offers the perfect blend of luxury, comfort, and nature. A perfect getaway for families, couples, and corporate retreats.</p>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6 col-sm-6 mb-4 mb-lg-0">
                        <div class="single-footer-widget">
                            <h6 class="footer_title" style="font-size: 1.25rem; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 25px;">Quick Links</h6>
                            <div class="row">
                                <div class="col-6">
                                    <ul class="list_style" style="list-style: none; padding: 0; margin: 0;">
                                        <li style="margin-bottom: 12px;"><a href="<?php echo base_url(); ?>/" style="color: rgba(255,255,255,0.8); text-decoration: none; transition: 0.3s;"><i class="fa fa-angle-right mr-2"></i>Home</a></li>
                                        <li style="margin-bottom: 12px;"><a href="<?php echo base_url('accommodation'); ?>" style="color: rgba(255,255,255,0.8); text-decoration: none; transition: 0.3s;"><i class="fa fa-angle-right mr-2"></i>Rooms</a></li>
                                        <li style="margin-bottom: 12px;"><a href="<?php echo base_url('dining'); ?>" style="color: rgba(255,255,255,0.8); text-decoration: none; transition: 0.3s;"><i class="fa fa-angle-right mr-2"></i>Dining</a></li>
                                        <li style="margin-bottom: 12px;"><a href="<?php echo base_url('banquet'); ?>" style="color: rgba(255,255,255,0.8); text-decoration: none; transition: 0.3s;"><i class="fa fa-angle-right mr-2"></i>Banquet &amp; Conference</a></li>
                                    </ul>
                                </div>
                                <div class="col-6">
                                    <ul class="list_style" style="list-style: none; padding: 0; margin: 0;">
                                        <li style="margin-bottom: 12px;"><a href="<?php echo base_url('rules'); ?>" style="color: rgba(255,255,255,0.8); text-decoration: none; transition: 0.3s;"><i class="fa fa-angle-right mr-2"></i>Rules &amp; Policies</a></li>
                                        <li style="margin-bottom: 12px;"><a href="<?php echo base_url('gallery'); ?>" style="color: rgba(255,255,255,0.8); text-decoration: none; transition: 0.3s;"><i class="fa fa-angle-right mr-2"></i>Gallery</a></li>
                                        <li style="margin-bottom: 12px;"><a href="<?php echo base_url('contact'); ?>" style="color: rgba(255,255,255,0.8); text-decoration: none; transition: 0.3s;"><i class="fa fa-angle-right mr-2"></i>Contact</a></li>
                                    </ul>
                                </div>                                      
                            </div>                          
                        </div>
                    </div>                          
                    <div class="col-lg-4 col-md-6 col-sm-12">
                        <div class="single-footer-widget">
                            <h6 class="footer_title" style="font-size: 1.25rem; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 25px;">Contact Info</h6>
                            <ul class="list_style" style="list-style: none; padding: 0; margin: 0;">
                                <li style="margin-bottom: 15px; display: flex; align-items: flex-start; color: rgba(255,255,255,0.8);">
                                    <i class="fa fa-map-marker mt-1 mr-3" style="color: #4ade80;"></i> 
                                    <span style="font-size: 15px; line-height: 1.6;"><?php echo htmlspecialchars($address); ?></span>
                                </li>
                                <li style="margin-bottom: 15px; display: flex; align-items: center; color: rgba(255,255,255,0.8);">
                                    <i class="fa fa-phone mr-3" style="color: #4ade80;"></i> 
                                    <span style="font-size: 15px;"><?php echo htmlspecialchars($phone_primary); ?></span>
                                </li>
                                <li style="display: flex; align-items: center; color: rgba(255,255,255,0.8);">
                                    <i class="fa fa-envelope mr-3" style="color: #4ade80;"></i> 
                                    <span style="font-size: 15px;"><?php echo htmlspecialchars($email_address); ?></span>
                                </li>
                            </ul>
                        </div>
                    </div>                      
                </div>
                <div class="border_line" style="border-top: 1px solid rgba(255,255,255,0.1); margin: 40px 0 25px;"></div>
                <div class="row footer-bottom d-flex justify-content-between align-items-center">
                    <p class="col-lg-8 col-sm-12 footer-text m-0" style="color: rgba(255,255,255,0.7); font-size: 14px; line-height: 1.6;">
                        Copyright &copy;<?php echo date('Y'); ?> All rights reserved | <span style="color: #fff; font-weight: 500;"><?php echo htmlspecialchars($resort_name ?? 'Parijat Resort Bolpur'); ?></span> &bull; Design &amp; Developed by <a href="<?php echo htmlspecialchars($developer_url); ?>" target="_blank" rel="noopener noreferrer" style="color: #4ade80; text-decoration: underline; font-weight: 500;"><?php echo htmlspecialchars($developer_name); ?></a>
                    </p>
                    <div class="col-lg-4 col-sm-12 footer-social text-lg-right text-center mt-3 mt-lg-0">
                        <?php if (!empty($fb_link) && $fb_link !== '#'): ?>
                            <a href="<?php echo htmlspecialchars($fb_link); ?>" target="_blank" style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; background: rgba(255,255,255,0.1); border-radius: 50%; color: #fff; transition: 0.3s; margin-left: 8px;"><i class="fa fa-facebook"></i></a>
                        <?php endif; ?>
                        <?php if (!empty($tw_link) && $tw_link !== '#'): ?>
                            <a href="<?php echo htmlspecialchars($tw_link); ?>" target="_blank" style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; background: rgba(255,255,255,0.1); border-radius: 50%; color: #fff; transition: 0.3s; margin-left: 8px;"><i class="fa fa-twitter"></i></a>
                        <?php endif; ?>
                        <?php if (!empty($ig_link) && $ig_link !== '#'): ?>
                            <a href="<?php echo htmlspecialchars($ig_link); ?>" target="_blank" style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; background: rgba(255,255,255,0.1); border-radius: 50%; color: #fff; transition: 0.3s; margin-left: 8px;"><i class="fa fa-instagram"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </footer>
        <!--================ End footer Area  =================-->
        
        <!-- Optional JavaScript -->
        <script src="js/jquery-3.2.1.min.js"></script>
        <script src="js/popper.js"></script>
        <script src="js/bootstrap.min.js"></script>
        <script src="vendors/owl-carousel/owl.carousel.min.js"></script>
        <script src="js/jquery.ajaxchimp.min.js"></script>
        <script src="js/mail-script.js"></script>
        <script src="vendors/bootstrap-datepicker/bootstrap-datetimepicker.min.js"></script>
        <!-- Flatpickr Modern Calendar JS -->
        <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
        <script src="vendors/nice-select/js/jquery.nice-select.js"></script>
        <script src="js/stellar.js"></script>
        <script src="vendors/lightbox/simpleLightbox.min.js"></script>
        <script src="js/custom.js"></script>
        <script src="assets/js/theme.js"></script>
        
        <!-- AOS Animation JS -->
        <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                AOS.init({
                    duration: 800, // values from 0 to 3000, with step 50ms
                    easing: 'ease-in-out', // default easing for AOS animations
                    once: true, // whether animation should happen only once - while scrolling down
                    offset: 100 // offset (in px) from the original trigger point
                });
            });
        </script>

        <!-- Universal Auto-Cycling Engine for All Carousels (Strict 3-Second Interval) -->
        <script>
            (function($) {
                if (!$) return;
                function runAutoCarousels() {
                    $('.carousel').each(function() {
                        var $c = $(this);
                        var slideCount = $c.find('.carousel-item').length;
                        if (slideCount <= 1) return;

                        var intervalMs = parseInt($c.attr('data-interval')) || 3000;
                        
                        // Initialize Bootstrap native carousel with interval and no hover pause
                        try {
                            $c.carousel({
                                interval: intervalMs,
                                pause: false,
                                wrap: true,
                                ride: 'carousel'
                            });
                            $c.carousel('cycle');
                        } catch (e) {}

                        // Watchdog timer: prevents Bootstrap 4.0 transition-end lock (_isSliding = true)
                        // and guarantees the carousel advances every 3 seconds even on mouse hover or tab switch
                        if (!$c.data('autoCycleWatcher')) {
                            var watcher = setInterval(function() {
                                if (!$c.length || !$c.is(':visible')) return;
                                var bs = $c.data('bs.carousel');
                                if (bs) {
                                    bs._isSliding = false; // Self-heal if transition didn't complete
                                    bs._isPaused = false;
                                }
                                try {
                                    $c.carousel('next');
                                } catch (err) {}
                            }, intervalMs);
                            $c.data('autoCycleWatcher', watcher);
                        }
                    });
                }

                $(document).ready(runAutoCarousels);
                $(window).on('load', runAutoCarousels);
            })(jQuery);
        </script>
    </body>
</html>
