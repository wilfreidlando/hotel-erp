<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Configuration;

use App\Http\Controllers\Controller;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Base controller for the Configuration API module.
 * Provides shared middleware so individual resource controllers
 * remain thin and focused on routing only.
 */
abstract class ConfigurationController extends Controller
{
}
