(function ($, Drupal) {
  'use strict';
  Drupal.AjaxCommands.prototype.scrollTo = function (ajax, response, status) {
    if ($(response.selector).length > 0) {
      var $header_height = 0;
      if (response.header_selectors.length > 0) {
        for (var i = 0; i < response.header_selectors.length; i++) {
          var $header = $(response.header_selectors[i]);
          if ($header.length > 0 && $header.outerHeight() > 0) {
            $header_height = $header_height + $header.outerHeight();
          }
        }
      }
      var scrollPos = 0;
      if (response.offsetOrPosition === 'offset') {
        scrollPos = $(response.selector).offset().top - $header_height;
        if ($(window).scrollTop() > scrollPos) {
          $('html, body').animate({scrollTop: scrollPos});
        }
      }
      else {
        scrollPos = $(response.selector).position().top - $header_height;
        if ($(window).scrollTop() > scrollPos) {
          $('html, body').animate({scrollTop: scrollPos});
        }
      }
    }
  };
})(jQuery, Drupal);
