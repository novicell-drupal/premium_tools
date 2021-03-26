<?php

namespace Drupal\premium_tools\Ajax;

use Drupal\Core\Ajax\CommandInterface;

/**
 * Defines an AjaxCommand to be used in forms for scrolling on submit.
 *
 * The parameters for the command are as follows:
 * selector: string
 * - The selector to scroll to.
 * header_selector: array
 * - If the site has a fixed header, give the header class(es) to offset it.
 * offsetOrPosition: string
 * - If the scroll should be relative to the document or to the selector.
 * -- 'offset' is relative to the document
 * -- '' will default to using jQuery position, relative to the selector.
 *
 * @package Drupal\altibox\Ajax
 */
class ScrollToCommand implements CommandInterface {

  protected $command;

  public function __construct($command) {
    $this->command = $command;
  }

  /**
   * @inheritDoc
   */
  public function render() {
    return [
      'command' => 'scrollTo',
      'selector' => (!empty($this->command['selector']) ? $this->command['selector'] : ''),
      'header_selectors' => (!empty($this->command['header_selectors']) ? $this->command['header_selectors'] : []),
      'offsetOrPosition' => (!empty($this->command['offsetOrPosition']) ? $this->command['offsetOrPosition'] : ''),
    ];
  }

}
