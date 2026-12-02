<?php

defined( 'ABSPATH' ) || exit;

use Membership\Utils\Helper;

echo Helper::kses( $message ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
