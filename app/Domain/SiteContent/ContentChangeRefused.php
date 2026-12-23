<?php

namespace App\Domain\SiteContent;

use RuntimeException;

/** Nothing was changed; the message says why, in words for the owner. */
final class ContentChangeRefused extends RuntimeException {}
