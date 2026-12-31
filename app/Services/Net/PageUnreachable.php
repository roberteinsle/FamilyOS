<?php

namespace App\Services\Net;

use RuntimeException;

/** The page cannot or must not be fetched. The message never reaches the user. */
class PageUnreachable extends RuntimeException {}
