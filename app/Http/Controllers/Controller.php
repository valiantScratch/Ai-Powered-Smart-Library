<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    // Gives every controller access to $this->authorize(...), used to
    // enforce Policies like App\Policies\ReviewPolicy.
    use AuthorizesRequests;
}
