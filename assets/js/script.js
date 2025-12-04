/**
 * Doctor Shorts Feed Scripts
 *
 * - Initializes Slick slider when there are more than 4 items
 * - Keeps grid layout when 4 or fewer items
 */

(function($) {
    'use strict';

    /**
     * Make all .dsf-short-title elements the same height within each container
     */
    function matchShortTitles() {
        $('.dsf-shorts-container').each(function() {
            var $container = $(this);
            var $titles = $container.find('.dsf-short-title');

            if (!$titles.length) {
                return;
            }

            // Reset height before measuring
            $titles.css('min-height', '');

            var maxHeight = 0;
            $titles.each(function() {
                var h = $(this).outerHeight();
                if (h > maxHeight) {
                    maxHeight = h;
                }
            });

            if (maxHeight > 0) {
                $titles.css('min-height', maxHeight + 'px');
            }
        });
    }

    function initShortsSlider() {
        var $container = $('.dsf-shorts-container');
        if (!$container.length) {
            return;
        }

        // Only enable slider if there are more than 4 items
        var itemCount = $container.find('.dsf-short-item').length;
        var shouldSlide = itemCount > 4;

        if (shouldSlide) {
            if (!$container.hasClass('slick-initialized')) {
                $container.slick({
                    slidesToShow: 4,
                    slidesToScroll: 1,
                    dots: true,
                    arrows: false,
                    infinite: false,
                    adaptiveHeight: true,
                    responsive: [
                        {
                            breakpoint: 1280,
                            settings: {
                                slidesToShow: 4,
                                slidesToScroll: 1,
                                dots: true,
                                arrows: false,
                                infinite: false,
                                adaptiveHeight: true
                            }
                        },
                        {
                            breakpoint: 1024,
                            settings: {
                                slidesToShow: 3,
                                slidesToScroll: 1,
                                dots: true,
                                arrows: false,
                                infinite: false,
                                adaptiveHeight: true
                            }
                        },
                        {
                            breakpoint: 768,
                            settings: {
                                slidesToShow: 2,
                                slidesToScroll: 1,
                                dots: true,
                                arrows: false,
                                infinite: false,
                                adaptiveHeight: true
                            }
                        },
                        {
                            breakpoint: 480,
                            settings: {
                                slidesToShow: 1,
                                slidesToScroll: 1,
                                dots: true,
                                arrows: false,
                                infinite: false,
                                adaptiveHeight: true
                            }
                        }
                    ]
                });

                // After Slick initializes, ensure titles are matched
                $container.on('setPosition', function() {
                    matchShortTitles();
                });
            }
        } else {
            if ($container.hasClass('slick-initialized')) {
                $container.slick('unslick');
            }
        }
    }

    $(document).ready(function() {
        initShortsSlider();
        matchShortTitles();

        // Re-initialize on resize / orientation change
        $(window).on('resize orientationchange', function() {
            initShortsSlider();
            matchShortTitles();
        });
    });

})(jQuery);

